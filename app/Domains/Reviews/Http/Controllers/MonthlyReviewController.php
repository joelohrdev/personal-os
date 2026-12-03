<?php

namespace App\Domains\Reviews\Http\Controllers;

use App\Domains\Insights\Http\Controllers\InsightsController;
use App\Domains\Insights\Queries\BuildInsights;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Http\Requests\MonthlyReviewRequest;
use App\Domains\Reviews\Models\MonthlyReview;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class MonthlyReviewController extends Controller
{
    /**
     * Open the review for the month that just ended during its first week, otherwise the current month.
     */
    public function current(Request $request): RedirectResponse
    {
        $today = CarbonImmutable::parse($request->user()->localDate());
        $month = $today->day <= 7 ? $today->subMonthNoOverflow() : $today;

        return to_route('reviews.monthly.edit', $month->startOfMonth()->toDateString());
    }

    public function edit(Request $request, string $month, BuildInsights $insights): Response|RedirectResponse
    {
        $monthStart = CarbonImmutable::parse($this->calendarDate($month))->startOfMonth()->toDateString();

        if ($monthStart !== $month) {
            return to_route('reviews.monthly.edit', $monthStart);
        }

        $user = $request->user();
        $review = MonthlyReview::query()->whereBelongsTo($user)->where('month_start', $monthStart)->first();
        $start = CarbonImmutable::parse($monthStart);

        return Inertia::render('reviews/monthly', [
            'month' => $monthStart,
            'previousMonth' => $start->subMonthNoOverflow()->toDateString(),
            'nextMonth' => $start->addMonthNoOverflow()->toDateString(),
            'questions' => collect(MonthlyReview::questions())->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label])->values(),
            'review' => $review?->only('id', 'status', 'answers', 'summary_saved_at', 'completed_at'),
            'summary' => $review->summary ?? $this->summary($request, $user, $start, $insights),
            'isSnapshot' => $review?->summary !== null,
        ]);
    }

    public function update(MonthlyReviewRequest $request, string $month, BuildInsights $insights): RedirectResponse
    {
        $this->calendarDate($month);
        $start = CarbonImmutable::parse($month);
        abort_unless($start->day === 1, 404);

        $user = $request->user();
        $answers = $request->validated('answers') ?? [];
        $status = $request->status();
        $snapshot = $request->boolean('save_snapshot') ? $this->summary($request, $user, $start, $insights) : null;

        $review = DB::transaction(function () use ($user, $month, $answers, $status, $snapshot): MonthlyReview {
            $review = MonthlyReview::query()->whereBelongsTo($user)->where('month_start', $month)->lockForUpdate()->first()
                ?? new MonthlyReview(['user_id' => $user->id, 'month_start' => $month]);

            $review->forceFill([
                'answers' => collect(MonthlyReview::questions())
                    ->map(fn (string $question, string $key): string => trim((string) ($answers[$key] ?? '')))
                    ->filter(fn (string $answer): bool => $answer !== '')
                    ->all(),
                'status' => $status,
                'completed_at' => $status === ReviewStatus::Completed ? $review->completed_at ?? now() : null,
            ]);

            if ($snapshot !== null) {
                $review->forceFill(['summary' => $snapshot, 'summary_saved_at' => now()]);
            }

            $review->save();

            return $review;
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => $review->completed_at ? __('Monthly review completed.') : __('Draft saved.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(Request $request, User $user, CarbonImmutable $start, BuildInsights $insights): array
    {
        return $insights->handle($this->household($request), $user, $start->toDateString(), $start->endOfMonth()->toDateString(), InsightsController::enabledMetrics($user));
    }
}
