<?php

namespace App\Domains\Reviews\Actions;

use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Models\DailyReview;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveDailyReview
{
    /**
     * Save the user's review for a local date. Saving as a draft reopens a completed review.
     * Answers are only stored text: they never change tasks or other records.
     *
     * @param  array{mood?: int|null, energy?: int|null, stress?: int|null, sleep_quality?: int|null, sleep_hours?: numeric-string|float|int|null, answers?: array<string, string|null>|null}  $data
     */
    public function handle(User $user, string $localDate, ReviewType $type, array $data, ReviewStatus $status): DailyReview
    {
        return DB::transaction(function () use ($user, $localDate, $type, $data, $status): DailyReview {
            $review = DailyReview::query()
                ->whereBelongsTo($user)
                ->where('local_date', $localDate)
                ->where('type', $type->value)
                ->lockForUpdate()
                ->first() ?? new DailyReview(['user_id' => $user->id, 'local_date' => $localDate, 'type' => $type]);

            $answers = $data['answers'] ?? [];

            $review->fill([
                'mood' => $data['mood'] ?? null,
                'energy' => $data['energy'] ?? null,
                'stress' => $data['stress'] ?? null,
                'sleep_quality' => $type->asksAboutSleep() ? $data['sleep_quality'] ?? null : null,
                'sleep_hours' => $type->asksAboutSleep() ? $data['sleep_hours'] ?? null : null,
            ])->forceFill([
                'answers' => collect($type->questions())
                    ->map(fn (string $question, string $key): string => trim((string) ($answers[$key] ?? '')))
                    ->filter(fn (string $answer): bool => $answer !== '')
                    ->all(),
                'status' => $status,
                'completed_at' => $status === ReviewStatus::Completed ? $review->completed_at ?? now() : null,
            ])->save();

            return $review;
        });
    }
}
