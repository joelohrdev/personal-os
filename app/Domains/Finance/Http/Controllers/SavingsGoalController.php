<?php

namespace App\Domains\Finance\Http\Controllers;

use App\Domains\Finance\Http\Requests\SavingsContributionRequest;
use App\Domains\Finance\Http\Requests\SavingsGoalRequest;
use App\Domains\Finance\Models\SavingsContribution;
use App\Domains\Finance\Models\SavingsGoal;
use App\Domains\Finance\Support\Money;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SavingsGoalController extends Controller
{
    public function index(Request $request): Response
    {
        $household = $this->household($request);
        $today = $request->user()->localDate();
        $showArchived = $request->boolean('archived');

        return Inertia::render('savings/index', [
            'showArchived' => $showArchived,
            'goals' => SavingsGoal::query()->forHousehold($household)
                ->when(! $showArchived, fn (Builder $query) => $query->whereNull('archived_at'))
                ->withSum('contributions as saved', 'amount')
                ->orderByRaw('archived_at is not null')->orderByRaw('target_on is null')->orderBy('target_on')->orderBy('name')
                ->get()
                ->map(fn (SavingsGoal $goal): array => self::present($goal, $today)),
            'defaultCurrency' => BillController::defaultCurrency($household),
            'canManage' => $request->user()->can('create', SavingsGoal::class),
        ]);
    }

    public function store(SavingsGoalRequest $request): RedirectResponse
    {
        $goal = new SavingsGoal($request->goalAttributes());
        $goal->household_id = $request->household()->id;
        $goal->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Savings goal added.')]);

        return back();
    }

    public function show(Request $request, SavingsGoal $savingsGoal): Response
    {
        Gate::authorize('view', $savingsGoal);

        $savingsGoal->loadSum('contributions as saved', 'amount');

        return Inertia::render('savings/show', [
            'goal' => self::present($savingsGoal, $request->user()->localDate()),
            'contributions' => $savingsGoal->contributions()->latest('contributed_on')->latest('id')->limit(100)
                ->get(['id', 'amount', 'contributed_on', 'notes']),
            'canManage' => $request->user()->can('update', $savingsGoal),
        ]);
    }

    public function update(SavingsGoalRequest $request, SavingsGoal $savingsGoal): RedirectResponse
    {
        $savingsGoal->fill($request->goalAttributes());
        $savingsGoal->forceFill(['archived_at' => $request->boolean('archived') ? ($savingsGoal->archived_at ?? now()) : null])->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Saved.')]);

        return back();
    }

    public function destroy(SavingsGoal $savingsGoal): RedirectResponse
    {
        Gate::authorize('delete', $savingsGoal);

        $savingsGoal->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Savings goal deleted.')]);

        return to_route('savings.index');
    }

    public function storeContribution(SavingsContributionRequest $request, SavingsGoal $savingsGoal): RedirectResponse
    {
        $savingsGoal->contributions()->create([...$request->validated(), 'recorded_by' => $request->user()->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Recorded.')]);

        return back();
    }

    public function destroyContribution(SavingsContribution $contribution): RedirectResponse
    {
        Gate::authorize('update', $contribution->goal);

        $contribution->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Entry removed.')]);

        return back();
    }

    /**
     * Progress toward the target, and how much a month it takes to reach it by the target date.
     *
     * @return array<string, mixed>
     */
    public static function present(SavingsGoal $goal, string $today): array
    {
        $saved = Money::normalize($goal->getAttribute('saved'));
        $remaining = Money::atLeastZero(Money::subtract($goal->target_amount, $saved));
        $targetOn = $goal->target_on?->toDateString();
        $monthsLeft = $targetOn !== null && $targetOn > $today
            ? max(1, (int) ceil(CarbonImmutable::parse($today)->diffInMonths(CarbonImmutable::parse($targetOn))))
            : null;

        return [
            ...$goal->only('id', 'name', 'target_amount', 'currency', 'notes'),
            'target_on' => $targetOn,
            'archived' => $goal->archived_at !== null,
            'saved' => $saved,
            'remaining' => $remaining,
            'percent' => Money::percent($saved, $goal->target_amount),
            'months_left' => $monthsLeft,
            'monthly_needed' => $monthsLeft !== null && Money::isPositive($remaining) ? Money::perPart($remaining, $monthsLeft) : null,
        ];
    }
}
