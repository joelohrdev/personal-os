<?php

namespace App\Domains\Tasks\Http\Controllers;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Projects\Models\Project;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Models\Reminder;
use App\Domains\Tasks\Actions\CreateTask;
use App\Domains\Tasks\Actions\SyncTaskTags;
use App\Domains\Tasks\Enums\TaskPriority;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Enums\TaskView;
use App\Domains\Tasks\Http\Requests\TaskRequest;
use App\Domains\Tasks\Models\Task;
use App\Domains\Tasks\Queries\TaskList;
use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request, TaskList $taskList): Response
    {
        $household = $this->household($request);
        $view = TaskView::tryFrom($request->string('view')->toString()) ?? TaskView::Today;
        $today = $request->user()->localDate();

        return Inertia::render('tasks/index', [
            'view' => $view->value,
            'views' => array_column(TaskView::cases(), 'value'),
            'today' => $today,
            'tasks' => $taskList->query($household, $view, $today)
                ->with('assignee:id,name,color', 'tags:id,name')
                ->paginate(50)
                ->withQueryString(),
            'canManage' => $request->user()->can('create', Task::class),
        ]);
    }

    public function store(TaskRequest $request, CreateTask $createTask): RedirectResponse
    {
        Gate::authorize('create', Task::class);

        $createTask->handle($request->household(), $request->user(), $request->taskAttributes(), $request->tagNames());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task added.')]);

        return back();
    }

    public function show(Request $request, Task $task): Response
    {
        Gate::authorize('view', $task);

        $household = $this->household($request);

        return Inertia::render('tasks/show', [
            'task' => $task->load('tags:id,name', 'parent:id,title', 'subtasks:id,parent_id,title,status'),
            'completions' => $task->completions()->latest('completed_at')->limit(20)->get(),
            'recurrence' => $task->recurrence()->first()?->only('recurrence_rule', 'mode'),
            'dependencies' => $task->dependencies()->orderBy('tasks.id')->get(['tasks.id', 'tasks.title', 'tasks.status']),
            'dependents' => $task->dependents()->orderBy('tasks.id')->get(['tasks.id', 'tasks.title', 'tasks.status']),
            'dependencyChoices' => Task::query()->forHousehold($household)->open()
                ->whereKeyNot($task->id)
                ->orderBy('title')
                ->limit(200)
                ->get(['id', 'title']),
            'events' => CalendarEvent::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query
                    ->where('local_end_date', '>=', $request->user()->localDate())
                    ->orWhere('id', $task->getAttribute('event_id')))
                ->orderBy('local_start_date')
                ->limit(100)
                ->get(['id', 'title', 'local_start_date']),
            'calendars' => Calendar::query()->forHousehold($household)->writable()->orderBy('name')->get(['id', 'name']),
            'members' => FamilyMember::query()->forHousehold($household)->orderBy('name')->get(['id', 'name']),
            'lifeAreas' => LifeArea::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $task->getAttribute('life_area_id')))
                ->orderBy('position')->orderBy('name')->get(['id', 'name']),
            'goals' => Goal::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereIn('status', ['not_started', 'active', 'on_hold'])->orWhere('id', $task->getAttribute('goal_id')))
                ->orderBy('title')->get(['id', 'title']),
            'projects' => Project::query()->forHousehold($household)
                ->where(fn (Builder $query) => $query->whereNotIn('status', [ProjectStatus::Completed, ProjectStatus::Archived])->orWhere('id', $task->getAttribute('project_id')))
                ->orderBy('title')->get(['id', 'title']),
            'statuses' => array_column($task->status === TaskStatus::Completed ? [TaskStatus::Completed] : TaskStatus::selectable(), 'value'),
            'priorities' => array_column(TaskPriority::cases(), 'value'),
            'reminders' => Reminder::query()->for($request->user())->whereMorphedTo('subject', $task)
                ->whereIn('status', [ReminderStatus::Pending, ReminderStatus::Queued, ReminderStatus::Sent])
                ->orderBy('scheduled_at')->limit(20)->get()
                ->map(fn (Reminder $reminder): array => $reminder->present($request->user()->displayTimezone())),
            'canManage' => $request->user()->can('update', $task),
        ]);
    }

    public function update(TaskRequest $request, Task $task, SyncTaskTags $syncTaskTags): RedirectResponse
    {
        Gate::authorize('update', $task);

        DB::transaction(function () use ($request, $task, $syncTaskTags): void {
            $task->update($request->taskAttributes());

            if ($request->has('tags')) {
                $syncTaskTags->handle($task, $request->tagNames());
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Task saved.')]);

        return back();
    }
}
