<?php

use App\Domains\Chores\Models\ChorePlan;
use App\Domains\Chores\Models\ChorePlanItem;
use App\Domains\Chores\Models\ChoreRule;
use App\Domains\Chores\Models\Room;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Drivers\FakeModel;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Support\AiSettings;
use App\Domains\Intelligence\Support\ContextBuilder;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
});

function choresMember(): User
{
    $member = User::factory()->create();
    test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    return $member;
}

function choresRoom(array $attributes = []): Room
{
    return Room::factory()->create(['household_id' => test()->household->id, ...$attributes]);
}

/**
 * @return list<string>
 */
function choreDays(string $roomName): array
{
    return ChorePlanItem::query()->where('room_name', $roomName)->orderBy('day')->get()
        ->map(fn (ChorePlanItem $item): string => $item->day->toDateString())->all();
}

test('owners list rooms and things to clean one per line, and set details later', function () {
    choresRoom(['name' => 'Kitchen']);

    $this->actingAs($this->owner)->post(route('rooms.store'), ['names' => "kitchen\n- Bathroom\n\n• Litter boxes\nBathroom\n"])
        ->assertSessionHasNoErrors();

    expect(Room::query()->orderBy('name')->pluck('times_per_week', 'name')->all())
        ->toBe(['Bathroom' => null, 'Kitchen' => null, 'Litter boxes' => null]);

    $room = Room::query()->where('name', 'Litter boxes')->sole();
    $this->actingAs($this->owner)->put(route('rooms.update', $room), ['name' => 'Litter boxes', 'times_per_week' => 8, 'minutes' => 1])
        ->assertSessionHasErrors(['times_per_week', 'minutes']);

    $this->actingAs($this->owner)->put(route('rooms.update', $room), ['name' => 'Litter boxes', 'times_per_week' => 7, 'minutes' => 10])->assertSessionHasNoErrors();
    expect($room->refresh()->only('times_per_week', 'minutes'))->toBe(['times_per_week' => 7, 'minutes' => 10]);

    $this->actingAs($this->owner)->put(route('rooms.update', $room), ['name' => 'Litter boxes']);
    expect($room->refresh()->times_per_week)->toBeNull();

    $this->actingAs($this->owner)->delete(route('rooms.destroy', $room));
    expect(Room::query()->count())->toBe(2);
});

test('spreading evenly gives each room its visits on separate days of the requested week', function () {
    choresRoom(['name' => 'Kitchen', 'times_per_week' => 3, 'minutes' => 30]);
    choresRoom(['name' => 'Bathroom', 'times_per_week' => 2, 'minutes' => 30]);
    choresRoom(['name' => 'Hallway', 'times_per_week' => 7, 'minutes' => 5, 'tasks' => null]);

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-12-09', 'source' => 'even'])
        ->assertRedirect(route('chores.index', ['week' => '2026-12-07']));

    $plan = ChorePlan::query()->sole();
    expect($plan->week_start->toDateString())->toBe('2026-12-07')
        ->and(choreDays('Kitchen'))->toHaveCount(3)->each->toBeGreaterThanOrEqual('2026-12-07')
        ->and(array_unique(choreDays('Kitchen')))->toHaveCount(3)
        ->and(choreDays('Bathroom'))->toHaveCount(2)
        ->and(choreDays('Bathroom')[0])->toBeLessThan('2026-12-11')
        ->and(choreDays('Bathroom')[1])->toBeGreaterThanOrEqual('2026-12-10')
        ->and(choreDays('Hallway'))->toHaveCount(7)
        ->and(ChorePlanItem::query()->where('room_name', 'Hallway')->value('task'))->toBe('Tidy and clean');
});

test('planning a week again replaces its plan, and a removed room stays in past plans by name', function () {
    $room = choresRoom(['name' => 'Kitchen', 'times_per_week' => 2]);

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);

    expect(ChorePlan::query()->count())->toBe(1)->and(ChorePlanItem::query()->count())->toBe(2);

    $this->actingAs($this->owner)->delete(route('rooms.destroy', $room));

    expect(ChorePlanItem::query()->pluck('room_name')->unique()->all())->toBe(['Kitchen'])
        ->and(ChorePlanItem::query()->whereNotNull('room_id')->count())->toBe(0);
});

test('the AI plan keeps only days in the week and rooms of this household', function () {
    $kitchen = choresRoom(['name' => 'Kitchen', 'times_per_week' => 2]);
    $foreign = Room::factory()->create(['name' => 'Their garage']);
    $fake = new FakeModel([[
        'summary' => 'Kitchen early and late in the week.',
        'days' => [
            ['date' => '2026-11-30', 'items' => [['room_id' => $kitchen->id, 'task' => 'Wipe counters'], ['room_id' => $foreign->id, 'task' => 'Sweep']]],
            ['date' => '2026-12-03', 'items' => [['room_id' => $kitchen->id, 'task' => 'Mop the floor']]],
            ['date' => '2026-12-25', 'items' => [['room_id' => $kitchen->id, 'task' => 'Out of the week']]],
        ],
    ]]);
    app()->instance(LanguageModel::class, $fake);
    app(AiSettings::class)->update($this->owner, true, [AiCategory::Chores]);

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'ai'])->assertSessionHasNoErrors();

    $plan = ChorePlan::query()->sole();
    expect($plan->summary)->toBe('Kitchen early and late in the week.')
        ->and($plan->items()->orderBy('day')->pluck('task')->all())->toBe(['Wipe counters', 'Mop the floor'])
        ->and($fake->requests[0]['input'])->toContain('"name":"Kitchen"')->not->toContain('Their garage');
});

test('the AI reads the calendar only when it is shared', function (array $shared, bool $seesEvents) {
    choresRoom();
    $fake = new FakeModel([['summary' => 'x', 'days' => []]]);
    app()->instance(LanguageModel::class, $fake);
    app(AiSettings::class)->update($this->owner, true, $shared);

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'ai']);

    expect($this->household->auditLogs()->where('action', AuditAction::AiContextShared)->exists())->toBe($seesEvents)
        ->and(ChorePlan::query()->count())->toBe(0);
})->with([
    'calendar shared' => [[AiCategory::Chores, AiCategory::Calendar], true],
    'calendar not shared' => [[AiCategory::Chores], false],
]);

test('when AI is off or answers badly no plan is saved and the person is told', function () {
    choresRoom();
    app()->instance(LanguageModel::class, new FakeModel([['days' => 'nonsense']]));

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'ai'])
        ->assertInertiaFlash('toast.type', 'error');

    app(AiSettings::class)->update($this->owner, true, [AiCategory::Chores]);
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'ai'])
        ->assertInertiaFlash('toast.type', 'error');

    expect(ChorePlan::query()->count())->toBe(0);
});

test('the AI plans chores only when rooms and chores are shared with it', function () {
    choresRoom();
    $fake = new FakeModel([['summary' => 'x', 'days' => []]]);
    app()->instance(LanguageModel::class, $fake);
    app(AiSettings::class)->update($this->owner, true, [AiCategory::Calendar]);

    $this->actingAs($this->owner)->get(route('chores.index'))
        ->assertInertia(fn (Assert $page) => $page->where('aiEnabled', true)->where('aiSharesChores', false));

    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'ai'])
        ->assertInertiaFlash('toast.type', 'error');

    expect($fake->requests)->toBe([])->and(ChorePlan::query()->count())->toBe(0);
});

test('members see the plan and tick chores off, but cannot change rooms or plan', function () {
    $member = choresMember();
    choresRoom(['name' => 'Kitchen']);
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);
    $item = ChorePlanItem::query()->sole();

    $this->actingAs($member)->get(route('chores.index', ['week' => '2026-12-02']))
        ->assertInertia(fn (Assert $page) => $page->component('chores/index')
            ->where('week', '2026-11-30')
            ->where('canManage', false)
            ->where('plan.items.0.task', 'Tidy and clean'));

    $this->actingAs($member)->patch(route('chores.items.update', $item), ['done' => true])->assertSessionHasNoErrors();
    expect($item->refresh()->done_at)->not->toBeNull()->and($item->done_by)->toBe($member->id);

    $this->actingAs($member)->patch(route('chores.items.update', $item), ['done' => false]);
    expect($item->refresh()->done_at)->toBeNull();

    $this->actingAs($member)->post(route('rooms.store'), ['names' => 'Den'])->assertForbidden();
    $this->actingAs($member)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even'])->assertForbidden();
});

test('another household\'s rooms and chores are not found', function () {
    $room = Room::factory()->create();
    $plan = new ChorePlan;
    $plan->forceFill(['household_id' => $room->household_id, 'week_start' => '2026-11-30', 'source' => 'even'])->save();
    $item = $plan->items()->create(['room_id' => $room->id, 'room_name' => $room->name, 'day' => '2026-11-30', 'task' => 'Sweep']);

    $this->actingAs($this->owner)->put(route('rooms.update', $room), ['name' => 'Mine', 'times_per_week' => 1])->assertNotFound();
    $this->actingAs($this->owner)->delete(route('rooms.destroy', $room))->assertNotFound();
    $this->actingAs($this->owner)->patch(route('chores.items.update', $item), ['done' => true])->assertNotFound();

    $this->actingAs($this->owner)->get(route('chores.index', ['week' => '2026-11-30']))
        ->assertInertia(fn (Assert $page) => $page->where('plan', null)->where('rooms', []));
});

test('the Today page lists only today\'s chores from this household\'s plan', function () {
    choresRoom(['name' => 'Kitchen', 'times_per_week' => 7]);
    choresRoom(['name' => 'Bathroom', 'times_per_week' => 1]);
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);
    $other = Room::factory()->create();
    $plan = new ChorePlan;
    $plan->forceFill(['household_id' => $other->household_id, 'week_start' => '2026-11-30', 'source' => 'even'])->save();
    $plan->items()->create(['room_id' => $other->id, 'room_name' => 'Their garage', 'day' => '2026-12-03', 'task' => 'Sweep']);

    $this->actingAs($this->owner)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->has('chores', 1)
            ->where('chores.0.room_name', 'Kitchen')
            ->where('chores.0.done', false));
});

test('sharing chores gives the AI this household\'s rooms and the coming week\'s chores', function () {
    choresRoom(['name' => 'Kitchen', 'times_per_week' => 7]);
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);
    Room::factory()->create(['name' => 'Their garage']);

    $records = app(ContextBuilder::class)->records($this->household, $this->owner, [AiCategory::Chores]);

    expect(collect($records)->pluck('title')->all())->toBe(['Kitchen', 'Kitchen: Tidy and clean', 'Kitchen: Tidy and clean', 'Kitchen: Tidy and clean', 'Kitchen: Tidy and clean'])
        ->and(collect($records)->where('type', 'chore')->pluck('date')->all())->toBe(['2026-12-03', '2026-12-04', '2026-12-05', '2026-12-06']);
});

/**
 * @param  list<array{date: string, items: list<array{room_id: int, task: string}>}>  $days
 * @return array<string, mixed>
 */
function revisedPlan(array $days, ?string $remember = null, array $forget = []): array
{
    return ['summary' => 'Moved it.', 'remember' => $remember, 'forget_rule_ids' => $forget, 'days' => $days];
}

test('asking the AI for a lasting change moves the chore, remembers it and replaces the rule it contradicts', function () {
    $litter = choresRoom(['name' => 'Litter boxes']);
    $kitchen = choresRoom(['name' => 'Kitchen']);
    $old = new ChoreRule;
    $old->forceFill(['household_id' => $this->household->id, 'rule' => 'Litter boxes on Tuesdays'])->save();
    $plan = new ChorePlan;
    $plan->forceFill(['household_id' => $this->household->id, 'week_start' => '2026-11-30', 'source' => 'ai'])->save();
    $plan->items()->create(['room_id' => $litter->id, 'room_name' => 'Litter boxes', 'day' => '2026-12-01', 'task' => 'Scoop']);
    $plan->items()->create(['room_id' => $kitchen->id, 'room_name' => 'Kitchen', 'day' => '2026-11-30', 'task' => 'Wipe'])->forceFill(['done_at' => now(), 'done_by' => $this->owner->id])->save();

    $fake = new FakeModel([revisedPlan([
        ['date' => '2026-11-30', 'items' => [['room_id' => $kitchen->id, 'task' => 'Wipe']]],
        ['date' => '2026-12-04', 'items' => [['room_id' => $litter->id, 'task' => 'Scoop and refill']]],
    ], 'Clean the litter boxes every Friday', [$old->id, 999])]);
    app()->instance(LanguageModel::class, $fake);
    app(AiSettings::class)->update($this->owner, true, [AiCategory::Chores]);

    $this->actingAs($this->owner)->post(route('chores.revise'), ['week' => '2026-12-02', 'change' => 'Litter boxes every Friday instead of Tuesday'])
        ->assertInertiaFlash('toast.message', 'Plan updated. Future weeks will follow this too.');

    expect(choreDays('Litter boxes'))->toBe(['2026-12-04'])
        ->and(ChorePlanItem::query()->where('room_name', 'Kitchen')->sole()->done_at)->not->toBeNull()
        ->and(ChoreRule::query()->pluck('rule')->all())->toBe(['Clean the litter boxes every Friday'])
        ->and($fake->requests[0]['input'])->toContain('Litter boxes every Friday instead of Tuesday')->toContain('"rule":"Litter boxes on Tuesdays"');
});

test('a one-off change only changes this week, and remembered rules guide every new AI plan', function () {
    $kitchen = choresRoom(['name' => 'Kitchen']);
    $rule = new ChoreRule;
    $rule->forceFill(['household_id' => $this->household->id, 'rule' => 'Nothing on Sundays'])->save();
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-11-30', 'source' => 'even']);

    $fake = new FakeModel([
        revisedPlan([['date' => '2026-12-02', 'items' => [['room_id' => $kitchen->id, 'task' => 'Wipe']]]]),
        ['summary' => 'Next week.', 'days' => [['date' => '2026-12-08', 'items' => [['room_id' => $kitchen->id, 'task' => 'Mop']]]]],
    ]);
    app()->instance(LanguageModel::class, $fake);
    app(AiSettings::class)->update($this->owner, true, [AiCategory::Chores]);

    $this->actingAs($this->owner)->post(route('chores.revise'), ['week' => '2026-11-30', 'change' => 'Skip the kitchen Monday, I am away'])
        ->assertInertiaFlash('toast.message', 'Plan updated for this week.');
    $this->actingAs($this->owner)->post(route('chores.plan'), ['week' => '2026-12-07', 'source' => 'ai']);

    expect(ChoreRule::query()->pluck('rule')->all())->toBe(['Nothing on Sundays'])
        ->and($fake->requests[1]['input'])->toContain('Nothing on Sundays')
        ->and(ChorePlan::query()->count())->toBe(2);
});

test('only owners and adults revise plans or forget rules, and only for their household', function () {
    $member = choresMember();
    $rule = new ChoreRule;
    $rule->forceFill(['household_id' => $this->household->id, 'rule' => 'Nothing on Sundays'])->save();
    $theirs = Room::factory()->create();
    $foreign = new ChoreRule;
    $foreign->forceFill(['household_id' => $theirs->household_id, 'rule' => 'Theirs'])->save();

    $this->actingAs($member)->post(route('chores.revise'), ['week' => '2026-11-30', 'change' => 'Anything'])->assertForbidden();
    $this->actingAs($member)->delete(route('chores.rules.destroy', $rule))->assertForbidden();
    $this->actingAs($this->owner)->delete(route('chores.rules.destroy', $foreign))->assertNotFound();
    $this->actingAs($this->owner)->post(route('chores.revise'), ['week' => '2026-11-30', 'change' => 'Anything'])->assertNotFound();

    $this->actingAs($this->owner)->delete(route('chores.rules.destroy', $rule));
    expect(ChoreRule::query()->pluck('rule')->all())->toBe(['Theirs']);
});
