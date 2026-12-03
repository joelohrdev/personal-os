<?php

use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Goals\Models\Goal;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Projects\Models\Project;
use App\Domains\Projects\Models\ProjectMilestone;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function projectFor(array $attributes = []): Project
{
    return Project::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

function projectTask(Project $project, array $attributes = []): Task
{
    return Task::factory()->create(['household_id' => test()->household->id, 'project_id' => $project->id, ...$attributes]);
}

test('ideas wait in the parking lot until promoted, and every status change is logged', function () {
    $this->actingAs($this->owner)
        ->from(route('projects.index'))
        ->post(route('projects.store'), ['title' => 'Build a treehouse', 'status' => 'idea'])
        ->assertRedirect(route('projects.index'));

    $project = Project::query()->sole();
    expect($project->status)->toBe(ProjectStatus::Idea);

    $this->actingAs($this->owner)->patch(route('projects.status', $project), ['status' => 'active']);
    $this->actingAs($this->owner)->patch(route('projects.status', $project), ['status' => 'completed']);

    expect($project->refresh()->completed_at)->not->toBeNull()
        ->and($project->activities()->orderBy('id')->pluck('description')->all())->toBe([
            'Added to the parking lot',
            'Status changed from idea to active',
            'Status changed from active to completed',
        ]);

    $this->actingAs($this->owner)->patch(route('projects.status', $project), ['status' => 'active']);
    expect($project->refresh()->completed_at)->toBeNull();
});

test('milestone progress and task completion are reported separately, with the next action', function () {
    $project = projectFor(['status' => ProjectStatus::Active]);
    $project->milestones()->createMany([['title' => 'Design'], ['title' => 'Build'], ['title' => 'Paint'], ['title' => 'Move in']]);
    $project->milestones()->first()->forceFill(['completed_at' => now()])->save();
    projectTask($project, ['status' => TaskStatus::Completed]);
    projectTask($project, ['status' => TaskStatus::Completed]);
    projectTask($project, ['status' => TaskStatus::Cancelled]);
    projectTask($project, ['title' => 'Later', 'status' => TaskStatus::Next, 'due_on' => '2026-12-20']);
    $next = projectTask($project, ['title' => 'Buy lumber', 'status' => TaskStatus::Next, 'scheduled_on' => '2026-12-05']);

    $this->actingAs($this->owner)
        ->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->where('project.milestones', ['done' => 1, 'total' => 4, 'percent' => 25])
            ->where('project.tasks', ['done' => 2, 'total' => 4, 'percent' => 50])
            ->where('project.next_action.id', $next->id));
});

test('a project with nothing to count reports no progress and no next action', function () {
    $project = projectFor(['status' => ProjectStatus::Active]);

    $this->actingAs($this->owner)
        ->get(route('projects.index', ['view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('view', 'board')
            ->where('projects.0.id', $project->id)
            ->where('projects.0.milestones.percent', null)
            ->where('projects.0.tasks.percent', null)
            ->where('projects.0.next_action', null));
});

test('archived projects are hidden unless asked for', function () {
    projectFor(['status' => ProjectStatus::Archived]);
    $active = projectFor(['status' => ProjectStatus::Active]);

    $this->actingAs($this->owner)->get(route('projects.index'))
        ->assertInertia(fn (Assert $page) => $page->has('projects', 1)->where('projects.0.id', $active->id));

    $this->actingAs($this->owner)->get(route('projects.index', ['archived' => 1]))
        ->assertInertia(fn (Assert $page) => $page->has('projects', 2));
});

test('tasks added to a project count toward the project\'s goal', function () {
    $goal = Goal::factory()->create(['household_id' => $this->household->id, 'progress_mode' => ProgressMode::Tasks]);
    $project = projectFor(['goal_id' => $goal->id]);

    $this->actingAs($this->owner)->post(route('tasks.store'), ['title' => 'Pour footings', 'project_id' => $project->id])->assertSessionHasNoErrors();
    projectTask($project, ['status' => TaskStatus::Completed]);
    Task::factory()->create(['household_id' => $this->household->id, 'goal_id' => $goal->id, 'status' => TaskStatus::Completed]);
    $this->actingAs($this->owner)->post(route('tasks.store'), ['title' => 'Theirs', 'project_id' => Project::factory()->create()->id])->assertSessionHasErrors('project_id');

    expect(Task::query()->where('title', 'Pour footings')->sole()->project_id)->toBe($project->id);

    $this->actingAs($this->owner)->get(route('goals.show', $goal))
        ->assertInertia(fn (Assert $page) => $page->where('goal.percent', 67)->where('projects.0.id', $project->id));
});

test('history shows logged changes and completed tasks, newest first', function () {
    $project = projectFor();
    $task = projectTask($project, ['title' => 'Get permit']);

    $this->actingAs($this->owner)->post(route('projects.milestones.store', $project), ['title' => 'Permits'])->assertSessionHasNoErrors();
    $milestone = ProjectMilestone::query()->sole();
    $this->travel(1)->minutes();
    $this->actingAs($this->owner)->patch(route('projects.milestones.update', $milestone), ['completed' => true]);
    $this->actingAs($this->owner)->patch(route('projects.milestones.update', $milestone), ['completed' => true]);
    $this->travel(1)->minutes();
    $this->actingAs($this->owner)->post(route('tasks.complete', $task), ['occurrence' => null]);

    $this->actingAs($this->owner)->get(route('projects.show', $project))
        ->assertInertia(fn (Assert $page) => $page
            ->has('history', 3)
            ->where('history.0.description', 'Completed task “Get permit”')
            ->where('history.1.description', 'Milestone reached: Permits')
            ->where('history.2.description', 'Milestone added: Permits'));
});

test('resources must be web links', function (string $url, bool $valid) {
    $response = $this->actingAs($this->owner)->post(route('projects.resources.store', projectFor()), ['title' => 'Plans', 'url' => $url]);

    $valid ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('url');
})->with([
    'https' => ['https://example.com/plans.pdf', true],
    'script' => ['javascript:alert(1)', false],
]);

test('the weekly review lists active projects and flags ones without a next action', function () {
    $stalled = projectFor(['title' => 'Stalled', 'status' => ProjectStatus::Active]);
    $moving = projectFor(['title' => 'Moving', 'status' => ProjectStatus::Active]);
    projectTask($moving, ['title' => 'Call contractor', 'status' => TaskStatus::Next]);
    projectFor(['status' => ProjectStatus::Idea]);

    $this->actingAs($this->owner)->get(route('reviews.weekly.edit', '2026-11-30'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('summary.projects', 2)
            ->where('summary.projects.0.id', $moving->id)
            ->where('summary.projects.0.next_action', 'Call contractor')
            ->where('summary.projects.1.id', $stalled->id)
            ->where('summary.projects.1.next_action', null));
});

test('another household\'s projects are not found', function (string $method, Closure $route) {
    $this->actingAs(Household::factory()->create()->owner)
        ->{$method}($route(), ['title' => 'x', 'status' => 'active', 'completed' => true])
        ->assertNotFound();
})->with([
    ['get', fn () => route('projects.show', projectFor())],
    ['put', fn () => route('projects.update', projectFor())],
    ['patch', fn () => route('projects.status', projectFor())],
    ['delete', fn () => route('projects.destroy', projectFor())],
    ['post', fn () => route('projects.milestones.store', projectFor())],
    ['patch', fn () => route('projects.milestones.update', projectFor()->milestones()->create(['title' => 'x']))],
    ['post', fn () => route('projects.resources.store', projectFor())],
]);

test('household members can view projects but only the owner can change them', function () {
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $project = projectFor();

    $this->actingAs($reader)->get(route('projects.show', $project))->assertOk();
    $this->actingAs($reader)->post(route('projects.store'), ['title' => 'x'])->assertForbidden();
    $this->actingAs($reader)->patch(route('projects.status', $project), ['status' => 'active'])->assertForbidden();
});
