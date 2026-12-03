<?php

namespace App\Domains\Insights\Http\Controllers;

use App\Domains\Insights\Enums\InsightMetric;
use App\Domains\Insights\Queries\BuildInsights;
use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class InsightsController extends Controller
{
    public const int DEFAULT_DAYS = 30;

    public function index(Request $request, BuildInsights $insights): Response
    {
        $user = $request->user();
        $today = CarbonImmutable::parse($user->localDate());
        $range = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $to = isset($range['to']) ? CarbonImmutable::parse($range['to']) : $today;
        $from = isset($range['from']) ? CarbonImmutable::parse($range['from']) : $to->subDays(self::DEFAULT_DAYS - 1);

        if ($from->greaterThan($to)) {
            throw ValidationException::withMessages(['from' => __('The start must be on or before the end.')]);
        }

        if ($from->diffInDays($to) + 1 > BuildInsights::MAX_DAYS) {
            throw ValidationException::withMessages(['from' => sprintf('Choose a range of at most %d days.', BuildInsights::MAX_DAYS)]);
        }

        return Inertia::render('insights/index', [
            'today' => $today->toDateString(),
            'metrics' => array_map(fn (InsightMetric $metric): array => [
                'key' => $metric->value,
                'label' => $metric->label(),
                'enabled' => in_array($metric, $this->enabledMetrics($user), true),
            ], InsightMetric::cases()),
            'insights' => $insights->handle($this->household($request), $user, $from->toDateString(), $to->toDateString(), $this->enabledMetrics($user)),
        ]);
    }

    public function updateMetrics(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hidden' => ['nullable', 'array'],
            'hidden.*' => ['string', Rule::enum(InsightMetric::class)],
        ]);
        $user = $request->user();

        $user->forceFill(['preferences' => [
            ...($user->preferences ?? []),
            'hidden_insights' => array_values(array_unique($validated['hidden'] ?? [])),
        ]])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Insights updated.')]);

        return back();
    }

    /**
     * Metrics the user has not turned off, in their standard order.
     *
     * @return list<InsightMetric>
     */
    public static function enabledMetrics(User $user): array
    {
        $hidden = $user->preferences['hidden_insights'] ?? [];
        $hidden = is_array($hidden) ? $hidden : [];

        return array_values(array_filter(InsightMetric::cases(), fn (InsightMetric $metric): bool => ! in_array($metric->value, $hidden, true)));
    }
}
