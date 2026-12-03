<?php

namespace App\Domains\Reviews\Http\Controllers;

use App\Domains\Reviews\Actions\SaveWeeklyReview;
use App\Domains\Reviews\Http\Requests\WeeklyReviewRequest;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Reviews\Queries\BuildWeeklyReviewSummary;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class WeeklyReviewController extends Controller
{
    /**
     * Open the review for the week that contains today.
     */
    public function current(Request $request): RedirectResponse
    {
        return to_route('reviews.weekly.edit', $this->weekStart($request->user()->localDate()));
    }

    public function edit(Request $request, string $week, BuildWeeklyReviewSummary $summary): Response|RedirectResponse
    {
        $weekStart = $this->weekStart($this->calendarDate($week));

        if ($weekStart !== $week) {
            return to_route('reviews.weekly.edit', $weekStart);
        }

        $user = $request->user();
        $household = $this->household($request);
        $review = WeeklyReview::query()->whereBelongsTo($user)->where('week_start', $weekStart)->first();
        $chosen = $review === null ? [] : $review->priorities;

        return Inertia::render('reviews/weekly', [
            'week' => $weekStart,
            'today' => $user->localDate(),
            'previousWeek' => CarbonImmutable::parse($weekStart)->subWeek()->toDateString(),
            'nextWeek' => CarbonImmutable::parse($weekStart)->addWeek()->toDateString(),
            'questions' => collect(WeeklyReview::questions())->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label])->values(),
            'review' => $review,
            'summary' => $review->summary ?? $summary->handle($household, $user, $weekStart),
            'isSnapshot' => $review?->summary !== null,
            'priorityLimit' => WeeklyReview::PRIORITY_LIMIT,
            'taskChoices' => Task::query()->forHousehold($household)
                ->where(fn ($query) => $query->open()->where('parent_id', null)->orWhereIn('id', $chosen))
                ->orderByRaw('coalesce(scheduled_on, due_on) is null')->orderByRaw('coalesce(scheduled_on, due_on)')->orderBy('id')
                ->limit(200)
                ->get(['id', 'title', 'scheduled_on']),
            'canManageTasks' => $user->can('create', Task::class),
        ]);
    }

    public function update(WeeklyReviewRequest $request, string $week, SaveWeeklyReview $saveWeeklyReview, BuildWeeklyReviewSummary $summary): RedirectResponse
    {
        $weekStart = $this->weekStart($this->calendarDate($week));
        abort_unless($weekStart === $week, 404);

        $review = $saveWeeklyReview->handle(
            $request->user(),
            $weekStart,
            $request->validated(),
            $request->status(),
            $request->boolean('save_snapshot') ? $summary->handle($request->household(), $request->user(), $weekStart) : null,
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => $review->completed_at ? __('Weekly review completed.') : __('Draft saved.')]);

        return back();
    }

    private function weekStart(string $date): string
    {
        return CarbonImmutable::parse($date)->startOfWeek(CarbonImmutable::MONDAY)->toDateString();
    }
}
