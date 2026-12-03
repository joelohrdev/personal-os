<?php

namespace App\Domains\Family\Http\Controllers;

use App\Domains\Calendar\Queries\CalendarAgenda;
use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Http\Controllers\DocumentController;
use App\Domains\Family\Enums\Relationship;
use App\Domains\Family\Http\Requests\FamilyMemberRequest;
use App\Domains\Family\Models\FamilyContact;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Family\Models\GiftIdea;
use App\Domains\Family\Models\ImportantDate;
use App\Domains\Family\Queries\MemberTimeline;
use App\Domains\Family\Queries\UpcomingDates;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Models\HouseholdMembership;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Http\Controllers\Controller;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class FamilyMemberController extends Controller
{
    public function index(Request $request, CalendarAgenda $agenda, UpcomingDates $upcomingDates): Response
    {
        $household = $this->household($request);
        $user = $request->user();
        $today = $user->localDate();
        $week = collect($agenda->between($household, $today, CarbonImmutable::parse($today)->addDays(7)->toDateString(), $user->displayTimezone()))
            ->where('kind', 'event');
        $members = FamilyMember::query()->forHousehold($household)
            ->withCount(['tasks as open_tasks_count' => fn (Builder $query) => $query->whereIn('status', TaskStatus::open())->whereNull('archived_at')])
            ->with('events:calendar_events.id')
            ->orderBy('name')
            ->get();

        return Inertia::render('family/index', [
            'members' => $members->map(fn (FamilyMember $member): array => [
                ...$member->only('id', 'name', 'relationship', 'color', 'open_tasks_count'),
                'next_event' => $week->first(fn (array $entry): bool => $member->events->contains('id', $entry['id'])),
            ]),
            'upcomingDates' => $upcomingDates->handle($household, $today, 60),
            'emergencyContacts' => FamilyContact::query()->forHousehold($household)->where('is_emergency', true)
                ->with('familyMember:id,name')->orderBy('name')->get(),
            'chores' => Task::query()->forHousehold($household)->open()
                ->whereHas('recurrence')
                ->whereNotNull('assignee_family_member_id')
                ->with('assignee:id,name,color')
                ->orderBy('due_on')
                ->limit(50)
                ->get(['id', 'title', 'status', 'priority', 'due_on', 'scheduled_on', 'assignee_family_member_id']),
            'today' => $today,
            'relationships' => array_column(Relationship::cases(), 'value'),
            'accounts' => $this->accounts($household),
            'canManage' => $user->can('create', FamilyMember::class),
        ]);
    }

    public function store(FamilyMemberRequest $request): RedirectResponse
    {
        Gate::authorize('create', FamilyMember::class);

        $member = new FamilyMember($request->validated());
        $member->household()->associate($request->household())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile added.')]);

        return to_route('family.index');
    }

    public function show(Request $request, FamilyMember $member, MemberTimeline $timeline): Response
    {
        Gate::authorize('view', $member);

        $household = $this->household($request);
        $user = $request->user();

        return Inertia::render('family/show', [
            'accounts' => $this->accounts($household),
            'member' => $member,
            'today' => $user->localDate(),
            'timeline' => $timeline->handle($household, $member, $user->localDate(), $user->displayTimezone()),
            'tasks' => Task::query()->forHousehold($household)->open()
                ->where('assignee_family_member_id', $member->id)
                ->orderByRaw('due_on is null')->orderBy('due_on')->orderBy('id')
                ->limit(20)
                ->get(['id', 'title', 'status', 'due_on']),
            'contacts' => FamilyContact::query()->forHousehold($household)->where('family_member_id', $member->id)->orderBy('name')->get(),
            'importantDates' => ImportantDate::query()->forHousehold($household)->where('family_member_id', $member->id)->orderBy('month')->orderBy('day')->get(),
            'gifts' => GiftIdea::query()->forHousehold($household)->where('family_member_id', $member->id)->latest()->get(),
            'checkIn' => Task::query()->forHousehold($household)->open()
                ->where('assignee_family_member_id', $member->id)
                ->whereHas('recurrence')
                ->where('title', __('Check in with :name', ['name' => $member->name]))
                ->first(['id', 'due_on']),
            'documents' => DocumentController::visibleQuery($household, $user)
                ->where('family_member_id', $member->id)
                ->orderByRaw('expires_on is null')->orderBy('expires_on')->latest('id')
                ->get(DocumentController::LIST_COLUMNS),
            'documentCategories' => array_column(DocumentCategory::cases(), 'value'),
            'relationships' => array_column(Relationship::cases(), 'value'),
            'canManage' => $user->can('update', $member),
        ]);
    }

    public function update(FamilyMemberRequest $request, FamilyMember $member): RedirectResponse
    {
        Gate::authorize('update', $member);

        $member->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile saved.')]);

        return to_route('family.show', $member);
    }

    public function destroy(FamilyMember $member): RedirectResponse
    {
        Gate::authorize('delete', $member);

        $member->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Profile deleted.')]);

        return to_route('family.index');
    }

    /**
     * People with an account in the household, so a family profile can be linked to one.
     *
     * @return list<array{value: int, label: string}>
     */
    private function accounts(Household $household): array
    {
        return array_values($household->memberships()->with('user:id,name')->get()
            ->map(fn (HouseholdMembership $membership): array => ['value' => $membership->user_id, 'label' => $membership->user->name])
            ->all());
    }
}
