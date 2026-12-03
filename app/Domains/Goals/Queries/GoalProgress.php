<?php

namespace App\Domains\Goals\Queries;

use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\GoalMilestone;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Works out each goal's progress, 0–100, as its progress mode defines it.
 * Null means there is nothing to measure yet, which is different from 0.
 */
class GoalProgress
{
    /**
     * @return array<int, int|null> progress keyed by goal id, for every goal in the household
     */
    public function handle(Household $household): array
    {
        $goals = Goal::query()->forHousehold($household)
            ->get(['id', 'parent_id', 'progress_mode', 'progress', 'start_value', 'target_value', 'current_value'])
            ->keyBy('id');
        $ids = $goals->keys()->all();

        $milestones = GoalMilestone::query()->whereIn('goal_id', $ids)
            ->selectRaw('goal_id, count(*) as total, count(completed_at) as done')
            ->groupBy('goal_id')
            ->get()
            ->keyBy('goal_id');

        $goalOfTask = DB::raw('coalesce(tasks.goal_id, projects.goal_id)');
        $tasks = Task::query()
            ->leftJoin('projects', 'projects.id', '=', 'tasks.project_id')
            ->whereIn($goalOfTask, $ids)
            ->whereNull('tasks.archived_at')
            ->where('tasks.status', '!=', TaskStatus::Cancelled)
            ->selectRaw('coalesce(tasks.goal_id, projects.goal_id) as goal_id, count(*) as total, sum(case when tasks.status = ? then 1 else 0 end) as done', [TaskStatus::Completed->value])
            ->groupBy($goalOfTask)
            ->get()
            ->keyBy('goal_id');

        $children = $goals->groupBy('parent_id');
        $progress = [];

        $calculate = function (Goal $goal, array $visiting = []) use (&$calculate, &$progress, $milestones, $tasks, $children): ?int {
            if (array_key_exists($goal->id, $progress)) {
                return $progress[$goal->id];
            }

            if (in_array($goal->id, $visiting, true)) {
                return null;
            }

            $result = match ($goal->progress_mode) {
                ProgressMode::Manual => $goal->progress,
                ProgressMode::Metric => $this->metric($goal),
                ProgressMode::Milestones => $this->ratio($milestones->get($goal->id)?->getAttribute('done'), $milestones->get($goal->id)?->getAttribute('total')),
                ProgressMode::Tasks => $this->ratio($tasks->get($goal->id)?->getAttribute('done'), $tasks->get($goal->id)?->getAttribute('total')),
                ProgressMode::Children => $this->average(
                    collect($children->get($goal->id, []))->map(fn (Goal $child): ?int => $calculate($child, [...$visiting, $goal->id]))
                ),
            };

            return $progress[$goal->id] = $result;
        };

        foreach ($goals as $goal) {
            $calculate($goal);
        }

        return $progress;
    }

    private function metric(Goal $goal): ?int
    {
        if ($goal->current_value === null || $goal->target_value === null) {
            return null;
        }

        $start = (float) ($goal->start_value ?? 0);
        $target = (float) $goal->target_value;
        $current = (float) $goal->current_value;

        if ($target === $start) {
            return $current >= $target ? 100 : 0;
        }

        return (int) max(0, min(100, round(($current - $start) / ($target - $start) * 100)));
    }

    private function ratio(mixed $done, mixed $total): ?int
    {
        return (int) $total === 0 ? null : (int) round((int) $done / (int) $total * 100);
    }

    /**
     * @param  Collection<int, int|null>  $values
     */
    private function average(Collection $values): ?int
    {
        $measured = $values->filter(fn (?int $value): bool => $value !== null);

        return $measured->isEmpty() ? null : (int) round($measured->avg());
    }
}
