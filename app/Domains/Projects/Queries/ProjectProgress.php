<?php

namespace App\Domains\Projects\Queries;

use App\Domains\Projects\Models\ProjectMilestone;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;

/**
 * Milestone progress and task completion, kept apart: finishing many small tasks
 * is not the same as reaching milestones. Both are null when there is nothing to count.
 *
 * @phpstan-type Progress array{milestones: array{done: int, total: int, percent: int|null}, tasks: array{done: int, total: int, percent: int|null}, next_action: array{id: int, title: string, due_on: string|null, scheduled_on: string|null}|null}
 */
class ProjectProgress
{
    /**
     * @param  list<int>  $projectIds
     * @return array<int, Progress>
     */
    public function handle(array $projectIds): array
    {
        if ($projectIds === []) {
            return [];
        }

        $milestones = ProjectMilestone::query()->whereIn('project_id', $projectIds)
            ->selectRaw('project_id, count(*) as total, count(completed_at) as done')
            ->groupBy('project_id')
            ->get()
            ->keyBy('project_id');

        $tasks = Task::query()->whereIn('project_id', $projectIds)->whereNull('archived_at')
            ->where('status', '!=', TaskStatus::Cancelled)
            ->selectRaw('project_id, count(*) as total, sum(case when status = ? then 1 else 0 end) as done', [TaskStatus::Completed->value])
            ->groupBy('project_id')
            ->get()
            ->keyBy('project_id');

        $nextActions = Task::query()->whereIn('project_id', $projectIds)->open()
            ->whereNull('parent_id')
            ->orderByRaw('coalesce(scheduled_on, due_on) is null')->orderByRaw('coalesce(scheduled_on, due_on)')->orderBy('id')
            ->get(['id', 'project_id', 'title', 'due_on', 'scheduled_on'])
            ->unique('project_id')
            ->keyBy('project_id');

        $progress = [];

        foreach ($projectIds as $id) {
            $next = $nextActions->get($id);
            $progress[$id] = [
                'milestones' => $this->count($milestones->get($id)?->getAttribute('done'), $milestones->get($id)?->getAttribute('total')),
                'tasks' => $this->count($tasks->get($id)?->getAttribute('done'), $tasks->get($id)?->getAttribute('total')),
                'next_action' => $next === null ? null : [
                    'id' => $next->id,
                    'title' => $next->title,
                    'due_on' => $next->due_on?->toDateString(),
                    'scheduled_on' => $next->scheduled_on?->toDateString(),
                ],
            ];
        }

        return $progress;
    }

    /**
     * @return array{done: int, total: int, percent: int|null}
     */
    private function count(mixed $done, mixed $total): array
    {
        $done = (int) $done;
        $total = (int) $total;

        return ['done' => $done, 'total' => $total, 'percent' => $total === 0 ? null : (int) round($done / $total * 100)];
    }
}
