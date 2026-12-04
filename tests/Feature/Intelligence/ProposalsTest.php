<?php

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Drivers\FakeModel;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Enums\ProposalStatus;
use App\Domains\Intelligence\Models\AiProposal;
use App\Domains\Intelligence\Support\AiSettings;
use App\Domains\Shopping\Models\ShoppingListItem;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->model = new FakeModel;
    app()->instance(LanguageModel::class, $this->model);
    app(AiSettings::class)->update($this->owner, true, [AiCategory::Tasks]);
});

/**
 * @param  array<string, mixed>  $change
 * @return array<string, mixed>
 */
function proposedChange(array $change): array
{
    return ['kind' => 'create_task', 'task_id' => null, 'title' => null, 'date' => null, 'items' => [], ...$change];
}

function proposalFor(array $attributes = []): AiProposal
{
    return AiProposal::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

test('a request becomes pending proposals and changes nothing until approved', function () {
    $fence = Task::factory()->create(['household_id' => $this->household->id, 'status' => 'next', 'title' => 'Fix the fence']);
    $this->model->push(['changes' => [
        proposedChange(['kind' => 'schedule_task', 'task_id' => "task:{$fence->id}", 'date' => '2026-12-05']),
        proposedChange(['kind' => 'add_shopping_items', 'items' => ['Eggs', ' Flour ']]),
        proposedChange(['title' => 'Call grandma', 'date' => '2026-12-06']),
    ]]);

    $this->actingAs($this->owner)->post(route('assistant.proposals.store'), ['request' => 'Fence on Saturday, eggs and flour, call grandma'])->assertSessionHasNoErrors();

    expect(AiProposal::query()->where('status', ProposalStatus::Pending)->pluck('summary')->all())->toBe([
        'Plan "Fix the fence" for 2026-12-05',
        'Add to shopping: Eggs, Flour',
        'Add task: Call grandma (due 2026-12-06)',
    ])
        ->and(Task::query()->count())->toBe(1)
        ->and($fence->refresh()->scheduled_on)->toBeNull()
        ->and(ShoppingListItem::query()->count())->toBe(0)
        ->and($this->household->auditLogs()->where('action', AuditAction::AiProposalCreated)->count())->toBe(3);
});

test('proposals that point at unknown, unsent or other households\' tasks are dropped', function () {
    $theirs = Task::factory()->create(['status' => 'next']);
    $this->model->push(['changes' => [
        proposedChange(['kind' => 'complete_task', 'task_id' => "task:{$theirs->id}"]),
        proposedChange(['kind' => 'complete_task', 'task_id' => 'task:99999']),
        proposedChange(['kind' => 'run_sql', 'title' => 'drop table users']),
        proposedChange(['title' => '']),
        proposedChange(['kind' => 'schedule_task', 'task_id' => null, 'date' => 'tomorrow']),
    ]]);

    $this->actingAs($this->owner)->post(route('assistant.proposals.store'), ['request' => 'do things']);

    expect(AiProposal::query()->count())->toBe(0)
        ->and($theirs->refresh()->completed_at)->toBeNull();
});

test('approving runs the change once through the normal actions', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'status' => 'next']);
    $schedule = proposalFor(['kind' => 'schedule_task', 'payload' => ['task_id' => $task->id, 'scheduled_on' => '2026-12-05'], 'summary' => 's']);
    $create = proposalFor();
    $shopping = proposalFor(['kind' => 'add_shopping_items', 'payload' => ['items' => ['Eggs']], 'summary' => 'x']);

    foreach ([$schedule, $create, $shopping] as $proposal) {
        $this->actingAs($this->owner)->post(route('assistant.proposals.approve', $proposal))->assertSessionHasNoErrors();
    }

    $this->actingAs($this->owner)->post(route('assistant.proposals.approve', $create))->assertSessionHasErrors('proposal');

    expect($task->refresh()->scheduled_on?->toDateString())->toBe('2026-12-05')
        ->and($task->status->value)->toBe('scheduled')
        ->and(Task::query()->where('title', 'Book the dentist')->count())->toBe(1)
        ->and($create->refresh()->status)->toBe(ProposalStatus::Executed)
        ->and($create->result_type)->toBe('task')
        ->and(ShoppingListItem::query()->pluck('name')->all())->toBe(['Eggs'])
        ->and($this->household->auditLogs()->where('action', AuditAction::AiProposalApproved)->count())->toBe(3);
});

test('rejecting records the decision and changes nothing', function () {
    $proposal = proposalFor();

    $this->actingAs($this->owner)->post(route('assistant.proposals.reject', $proposal))->assertSessionHasNoErrors();

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Rejected)
        ->and(Task::query()->count())->toBe(0)
        ->and($this->household->auditLogs()->where('action', AuditAction::AiProposalRejected)->exists())->toBeTrue();
});

test('only the person who asked can see or decide a proposal', function (Closure $actor) {
    $proposal = proposalFor();

    $this->actingAs($actor())->post(route('assistant.proposals.approve', $proposal))->assertNotFound();
    $this->actingAs($actor())->get(route('assistant.index'))->assertInertia(fn (Assert $page) => $page->has('pending', 0));

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Pending)
        ->and(Task::query()->count())->toBe(0);
})->with([
    'another member' => [function () {
        $member = User::factory()->create();
        test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

        return $member;
    }],
    'another household' => [fn () => Household::factory()->create()->owner],
]);

test('permission is checked again when approving', function () {
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);
    $task = Task::factory()->create(['household_id' => $this->household->id, 'status' => 'next']);
    $proposal = proposalFor(['user_id' => $member->id, 'kind' => 'complete_task', 'payload' => ['task_id' => $task->id], 'summary' => 'x']);

    $this->actingAs($member)->post(route('assistant.proposals.approve', $proposal));

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Failed)
        ->and($task->refresh()->completed_at)->toBeNull()
        ->and($this->household->auditLogs()->where('action', AuditAction::AiProposalFailed)->exists())->toBeTrue();
});

test('a proposal whose task has gone fails cleanly', function () {
    $task = Task::factory()->create(['household_id' => $this->household->id, 'status' => 'next']);
    $proposal = proposalFor(['kind' => 'complete_task', 'payload' => ['task_id' => $task->id], 'summary' => 'x']);
    $task->delete();

    $this->actingAs($this->owner)->post(route('assistant.proposals.approve', $proposal));

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Failed);
});

test('old proposals expire instead of being applied', function () {
    $proposal = proposalFor();
    $this->travel(AiProposal::EXPIRES_AFTER_DAYS + 1)->days();

    $this->actingAs($this->owner)->post(route('assistant.proposals.approve', $proposal));

    expect($proposal->refresh()->status)->toBe(ProposalStatus::Expired)
        ->and(Task::query()->count())->toBe(0);
});

test('with AI off no proposals are made', function () {
    app(AiSettings::class)->update($this->owner, false, []);

    $this->actingAs($this->owner)->post(route('assistant.proposals.store'), ['request' => 'anything'])->assertSessionHasNoErrors();

    expect(AiProposal::query()->count())->toBe(0)
        ->and($this->model->requests)->toBe([]);
});
