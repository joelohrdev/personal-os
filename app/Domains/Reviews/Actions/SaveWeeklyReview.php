<?php

namespace App\Domains\Reviews\Actions;

use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveWeeklyReview
{
    /**
     * Save the user's review for a week. Chosen priorities with a date are scheduled on that day.
     * A summary snapshot freezes the numbers as they were when the review was saved.
     *
     * @param  array{answers?: array<string, string|null>|null, priorities?: list<array{task_id: int|string, scheduled_on?: string|null}>|null}  $data
     * @param  array<string, mixed>|null  $snapshot
     */
    public function handle(User $user, string $weekStart, array $data, ReviewStatus $status, ?array $snapshot): WeeklyReview
    {
        return DB::transaction(function () use ($user, $weekStart, $data, $status, $snapshot): WeeklyReview {
            $review = WeeklyReview::query()
                ->whereBelongsTo($user)
                ->where('week_start', $weekStart)
                ->lockForUpdate()
                ->first() ?? new WeeklyReview(['user_id' => $user->id, 'week_start' => $weekStart]);

            $answers = $data['answers'] ?? [];
            $priorities = collect($data['priorities'] ?? [])->unique('task_id')->values();

            foreach ($priorities as $priority) {
                if (filled($priority['scheduled_on'] ?? null)) {
                    Task::query()->whereKey($priority['task_id'])->update(['scheduled_on' => $priority['scheduled_on']]);
                }
            }

            $review->forceFill([
                'answers' => collect(WeeklyReview::questions())
                    ->map(fn (string $question, string $key): string => trim((string) ($answers[$key] ?? '')))
                    ->filter(fn (string $answer): bool => $answer !== '')
                    ->all(),
                'priorities' => $priorities->map(fn (array $priority): int => (int) $priority['task_id'])->all(),
                'status' => $status,
                'completed_at' => $status === ReviewStatus::Completed ? $review->completed_at ?? now() : null,
            ]);

            if ($snapshot !== null) {
                $review->forceFill(['summary' => $snapshot, 'summary_saved_at' => now()]);
            }

            $review->save();

            return $review;
        });
    }
}
