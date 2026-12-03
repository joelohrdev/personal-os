<?php

namespace App\Domains\Tasks\Queries;

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Enums\TaskView;
use App\Domains\Tasks\Models\Task;
use Illuminate\Database\Eloquent\Builder;

class TaskList
{
    /**
     * @param  string  $today  the viewer's local date
     * @return Builder<Task>
     */
    public function query(Household $household, TaskView $view, string $today): Builder
    {
        $query = Task::query()->forHousehold($household)->whereNull('archived_at');

        if ($view === TaskView::Completed) {
            return $query->where('status', TaskStatus::Completed)->latest('completed_at')->latest('id');
        }

        $query->open();

        match ($view) {
            TaskView::Today => $query->where(fn (Builder $where) => $where
                ->where('scheduled_on', '<=', $today)
                ->orWhere('due_on', '<=', $today)),
            TaskView::Upcoming => $query
                ->where(fn (Builder $where) => $where->where('scheduled_on', '>', $today)->orWhere('due_on', '>', $today))
                ->where(fn (Builder $where) => $where->whereNull('due_on')->orWhere('due_on', '>=', $today)),
            TaskView::Overdue => $query->where('due_on', '<', $today),
            TaskView::Inbox => $query->where('status', TaskStatus::Inbox),
            TaskView::Next => $query->where('status', TaskStatus::Next),
            TaskView::Waiting => $query->where('status', TaskStatus::Waiting),
            TaskView::Someday => $query->where('status', TaskStatus::Someday),
            TaskView::All => $query,
        };

        return $query->orderByRaw('coalesce(due_on, scheduled_on) is null')
            ->orderByRaw('coalesce(due_on, scheduled_on)')
            ->orderByRaw("field(priority, 'high', 'normal', 'low')")
            ->orderBy('id');
    }
}
