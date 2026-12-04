<?php

use App\Domains\Calendar\Actions\SyncCalendarSubscription;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Calendar\Models\CalendarSubscription;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    app()->instance('feed-url.resolver', fn (string $host): array => match ($host) {
        'internal.example' => ['10.0.0.5'],
        default => ['93.184.216.34'],
    });
});

/**
 * @param  array<string, string>  $events  uid => summary
 */
function icsFeed(array $events): string
{
    $body = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:-//Test//EN\r\n";

    foreach ($events as $uid => $summary) {
        $body .= "BEGIN:VEVENT\r\nUID:{$uid}\r\nSUMMARY:{$summary}\r\nDTSTART;VALUE=DATE:20261210\r\nDTEND;VALUE=DATE:20261211\r\nEND:VEVENT\r\n";
    }

    return $body."END:VCALENDAR\r\n";
}

function subscribeTo(string $url = 'webcal://calendar.example/feed.ics?token=secret'): CalendarSubscription
{
    test()->actingAs(test()->owner)->post(route('calendar-subscriptions.store'), ['url' => $url, 'name' => 'School', 'color' => '#16a34a'])->assertSessionHasNoErrors();

    return CalendarSubscription::query()->sole();
}

test('subscribing creates a calendar and imports the feed, keeping the address encrypted', function () {
    Http::fake(['calendar.example/*' => Http::response(icsFeed(['a@x' => 'Concert', 'b@x' => 'Play']), 200, ['ETag' => '"v1"'])]);

    $subscription = subscribeTo();

    expect($subscription->url)->toBe('https://calendar.example/feed.ics?token=secret')
        ->and(DB::table('calendar_subscriptions')->value('url'))->not->toContain('secret')
        ->and($subscription->calendar->name)->toBe('School')
        ->and($subscription->events()->orderBy('title')->pluck('title')->all())->toBe(['Concert', 'Play'])
        ->and($subscription->etag)->toBe('"v1"')
        ->and($subscription->last_synced_at)->not->toBeNull();

    $this->actingAs($this->owner)->get(route('calendars.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('subscriptions.0.host', 'calendar.example')
            ->where('subscriptions.0.events_count', 2)
            ->missing('subscriptions.0.url'));
});

test('a later sync adds, updates and removes by provider UID, and sends the cursor', function () {
    Http::fakeSequence('calendar.example/*')
        ->push(icsFeed(['a@x' => 'Concert', 'b@x' => 'Play']), 200, ['ETag' => '"v1"'])
        ->push(icsFeed(['a@x' => 'Concert (moved)', 'c@x' => 'Fair']), 200, ['ETag' => '"v2"'])
        ->push('', 304);
    $subscription = subscribeTo();
    $concertId = $subscription->events()->where('ical_uid', 'a@x')->value('id');

    expect(app(SyncCalendarSubscription::class)->handle($subscription->refresh()))->toBe(['status' => 'synced', 'added' => 1, 'updated' => 1, 'removed' => 1])
        ->and($subscription->events()->orderBy('title')->pluck('title')->all())->toBe(['Concert (moved)', 'Fair'])
        ->and($subscription->events()->where('ical_uid', 'a@x')->value('id'))->toBe($concertId)
        ->and(app(SyncCalendarSubscription::class)->handle($subscription->refresh())['status'])->toBe('unchanged');

    Http::assertSent(fn (Request $request) => $request->header('If-None-Match') === ['"v2"']);
});

test('feeds on private networks, plain http or odd ports are refused', function (string $url) {
    Http::fake();

    $this->actingAs($this->owner)->post(route('calendar-subscriptions.store'), ['url' => $url, 'name' => 'x', 'color' => '#16a34a'])->assertSessionHasErrors('url');

    expect(CalendarSubscription::query()->count())->toBe(0);
    Http::assertNothingSent();
})->with([
    'private network' => ['https://internal.example/feed.ics'],
    'loopback ip' => ['https://127.0.0.1/feed.ics'],
    'metadata ip' => ['https://169.254.169.254/latest'],
    'plain http' => ['http://calendar.example/feed.ics'],
    'other port' => ['https://calendar.example:8443/feed.ics'],
    'credentials' => ['https://user:pass@calendar.example/feed.ics'],
]);

test('failures are recorded and repeated failures pause the subscription', function () {
    Http::fakeSequence('calendar.example/*')->push(icsFeed(['a@x' => 'Concert']))->whenEmpty(Http::response('nope', 500));
    $subscription = subscribeTo();

    foreach (range(1, CalendarSubscription::MAX_ERRORS) as $attempt) {
        app(SyncCalendarSubscription::class)->handle($subscription->refresh());
    }

    expect($subscription->refresh()->error_count)->toBe(CalendarSubscription::MAX_ERRORS)
        ->and($subscription->last_error)->toContain('500')
        ->and($subscription->paused_at)->not->toBeNull()
        ->and($subscription->events()->count())->toBe(1)
        ->and(app(SyncCalendarSubscription::class)->handleAll())->toBe(0);
});

test('redirects and non-calendar answers are not followed or imported', function () {
    Http::fake(['calendar.example/*' => Http::response('', 302, ['Location' => 'https://internal.example/'])]);

    $subscription = subscribeTo();

    expect($subscription->refresh()->last_error)->toContain('302')
        ->and($subscription->events()->count())->toBe(0);
});

test('synced events cannot be edited here', function () {
    Http::fake(['calendar.example/*' => Http::response(icsFeed(['a@x' => 'Concert']))]);
    $event = subscribeTo()->events()->sole();

    expect($this->owner->can('view', $event))->toBeTrue()
        ->and($this->owner->can('update', $event))->toBeFalse()
        ->and($this->owner->can('update', CalendarEvent::factory()->create(['household_id' => $this->household->id, 'calendar_id' => Calendar::factory()->create(['household_id' => $this->household->id])->id])))->toBeTrue();
});

test('events and time blocks cannot be added to a subscribed calendar, and it is not offered', function () {
    Http::fake(['calendar.example/*' => Http::response(icsFeed([]))]);
    $subscribed = subscribeTo()->calendar;
    $own = Calendar::factory()->create(['household_id' => $this->household->id, 'name' => 'Family']);

    $this->actingAs($this->owner)->get(route('calendar.events.create'))
        ->assertInertia(fn (Assert $page) => $page->where('calendars', fn ($calendars) => collect($calendars)->pluck('id')->all() === [$own->id]));

    $this->post(route('calendar.events.store'), ['title' => 'Party', 'calendar_id' => $subscribed->id, 'all_day' => '1', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'timezone' => 'America/Chicago'])
        ->assertSessionHasErrors('calendar_id');
    $this->post(route('calendar.events.store'), ['title' => 'Party', 'calendar_id' => $own->id, 'all_day' => '1', 'start_date' => '2026-12-10', 'end_date' => '2026-12-10', 'timezone' => 'America/Chicago'])
        ->assertSessionHasNoErrors();

    $task = Task::factory()->create(['household_id' => $this->household->id]);
    $this->post(route('tasks.time-block', $task), ['calendar_id' => $subscribed->id, 'date' => '2026-12-11', 'start_time' => '09:00', 'end_time' => '10:00'])
        ->assertSessionHasErrors('calendar_id');
});

test('unsubscribing removes the mirrored calendar and its events', function () {
    Http::fake(['calendar.example/*' => Http::response(icsFeed(['a@x' => 'Concert']))]);
    $subscription = subscribeTo();
    $calendarId = $subscription->calendar_id;

    $this->actingAs($this->owner)->delete(route('calendar-subscriptions.destroy', $subscription))->assertSessionHasNoErrors();

    expect(CalendarSubscription::query()->count())->toBe(0)
        ->and(Calendar::query()->whereKey($calendarId)->exists())->toBeFalse()
        ->and(CalendarEvent::query()->count())->toBe(0);
});

test('members cannot manage subscriptions and other households cannot see them', function () {
    Http::fake(['calendar.example/*' => Http::response(icsFeed([]))]);
    $subscription = subscribeTo();
    $member = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

    $this->actingAs($member)->post(route('calendar-subscriptions.sync', $subscription))->assertForbidden();
    $this->actingAs($member)->post(route('calendar-subscriptions.store'), ['url' => 'https://calendar.example/x.ics', 'name' => 'x', 'color' => '#16a34a'])->assertForbidden();
    $this->actingAs(Household::factory()->create()->owner)->delete(route('calendar-subscriptions.destroy', $subscription))->assertNotFound();
});
