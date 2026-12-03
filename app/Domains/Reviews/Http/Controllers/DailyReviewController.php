<?php

namespace App\Domains\Reviews\Http\Controllers;

use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Reviews\Actions\SaveDailyReview;
use App\Domains\Reviews\Enums\ReviewType;
use App\Domains\Reviews\Http\Requests\DailyReviewRequest;
use App\Domains\Reviews\Models\DailyReview;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Tasks\Models\DailyPriority;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DailyReviewController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $today = $user->localDate();
        $search = trim($request->string('search')->toString());
        $like = '%'.addcslashes($search, '%_\\').'%';

        return Inertia::render('reviews/index', [
            'today' => $today,
            'todays' => DailyReview::query()->whereBelongsTo($user)->where('local_date', $today)->get(['id', 'type', 'status'])->keyBy('type'),
            'search' => $search,
            'reviews' => DailyReview::query()
                ->whereBelongsTo($user)
                ->when($search !== '', fn (Builder $query) => $query->whereRaw('cast(answers as char) like ?', [$like]))
                ->latest('local_date')
                ->orderBy('type')
                ->paginate(20, ['id', 'local_date', 'type', 'status', 'mood', 'energy', 'answers'])
                ->withQueryString(),
            'weeklyMatches' => $search === '' ? [] : WeeklyReview::query()
                ->whereBelongsTo($user)
                ->whereRaw('cast(answers as char) like ?', [$like])
                ->latest('week_start')
                ->limit(20)
                ->get(['id', 'week_start', 'status', 'answers']),
        ]);
    }

    public function edit(Request $request, string $date, ReviewType $type, CalendarAgenda $agenda): Response
    {
        $user = $request->user();
        $household = $this->household($request);
        $date = $this->calendarDate($date);
        $priorities = DailyPriority::query()->whereBelongsTo($user)->where('local_date', $date)
            ->with('task:id,title,status,priority,due_on,scheduled_on')
            ->orderBy('position')
            ->get(['id', 'position', 'task_id']);

        return Inertia::render('reviews/edit', [
            'date' => $date,
            'today' => $user->localDate(),
            'tomorrow' => CarbonImmutable::parse($date)->addDay()->toDateString(),
            'type' => $type->value,
            'questions' => collect($type->questions())->map(fn (string $label, string $key): array => ['key' => $key, 'label' => $label])->values(),
            'asksAboutSleep' => $type->asksAboutSleep(),
            'review' => DailyReview::query()->whereBelongsTo($user)->where('local_date', $date)->where('type', $type->value)->first(),
            'priorities' => $priorities,
            'taskChoices' => Task::query()->forHousehold($household)->open()
                ->where('parent_id', null)
                ->orderByRaw('coalesce(scheduled_on, due_on) is null')->orderByRaw('coalesce(scheduled_on, due_on)')->orderBy('id')
                ->limit(200)
                ->get(['id', 'title'])
                ->concat($priorities->pluck('task')->filter(fn (?Task $task): bool => $task !== null && ! $task->status->isOpen())->map->only('id', 'title'))
                ->values(),
            'entries' => $agenda->between($household, $date, $date, $user->displayTimezone()),
            'tasks' => Task::query()->forHousehold($household)->open()
                ->where(fn (Builder $query) => $query->where('scheduled_on', $date)->orWhere('due_on', $date))
                ->orderBy('id')
                ->limit(50)
                ->get(['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on']),
            'canManageTasks' => $user->can('create', Task::class),
        ]);
    }

    public function update(DailyReviewRequest $request, string $date, ReviewType $type, SaveDailyReview $saveDailyReview): RedirectResponse
    {
        $review = $saveDailyReview->handle($request->user(), $this->calendarDate($date), $type, $request->validated(), $request->status());

        Inertia::flash('toast', ['type' => 'success', 'message' => $review->completed_at ? __('Review completed.') : __('Draft saved.')]);

        return back();
    }
}
