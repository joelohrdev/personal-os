<?php

use App\Domains\Calendar\Actions\SaveCalendarEvent;
use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Models\Calendar;
use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-03 15:00:00 UTC'));
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->calendar = Calendar::factory()->create(['household_id' => $this->household->id, 'name' => 'Family', 'timezone' => 'America/Chicago']);
});

function saveEvent(Calendar $calendar, array $overrides = []): CalendarEvent
{
    return app(SaveCalendarEvent::class)->handle($calendar->household, new EventDetails(...[
        'calendarId' => $calendar->id,
        'title' => 'Recital',
        'allDay' => false,
        'startDate' => '2026-12-10',
        'endDate' => '2026-12-10',
        'startTime' => '18:00',
        'endTime' => '19:30',
        'timezone' => 'America/Chicago',
        ...$overrides,
    ]));
}

function uploadIcs(User $user, Calendar $calendar, string $contents): TestResponse
{
    return test()->actingAs($user)->post(route('calendars.import.store', $calendar), [
        'file' => UploadedFile::fake()->createWithContent('calendar.ics', $contents),
    ]);
}

/**
 * Upload a file and confirm every event offered for import.
 *
 * @return array{token: string, uids: list<string>}
 */
function importAll(User $user, Calendar $calendar, string $contents): array
{
    $token = basename((string) uploadIcs($user, $calendar, $contents)->assertRedirect()->headers->get('Location'));
    $uids = [];

    test()->actingAs($user)->get(route('calendars.import.show', [$calendar, $token]))
        ->assertInertia(function (Assert $page) use (&$uids) {
            $uids = collect($page->toArray()['props']['events'])->reject(fn (array $event) => $event['duplicate'])->pluck('uid')->all();
        });

    if ($uids !== []) {
        test()->actingAs($user)->post(route('calendars.import.confirm', [$calendar, $token]), ['uids' => $uids])->assertRedirect(route('calendar.index'));
    }

    return ['token' => $token, 'uids' => $uids];
}

function ics(string ...$lines): string
{
    return implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', ...$lines, 'END:VCALENDAR'])."\r\n";
}

test('an exported calendar imports into another household unchanged', function () {
    saveEvent($this->calendar, ['title' => 'Recital; front row, please', 'location' => 'Lincoln Elementary, Room 4', 'notes' => "Bring flowers\nArrive early, 5:30", 'category' => EventCategory::School]);
    saveEvent($this->calendar, ['title' => 'Grandparents visit', 'allDay' => true, 'startDate' => '2026-12-24', 'endDate' => '2026-12-26', 'startTime' => null, 'endTime' => null]);
    $series = saveEvent($this->calendar, ['title' => trim(str_repeat('Swim lessons 🏊 ', 8)), 'startDate' => '2027-01-05', 'endDate' => '2027-01-05', 'recurrence' => RecurrenceRule::parse('FREQ=WEEKLY;BYDAY=TU,TH;UNTIL=20270331')]);
    $series->exceptions()->create(['occurrence_key' => '2027-01-07', 'cancelled' => true]);

    $ics = $this->actingAs($this->owner)->get(route('calendars.export', $this->calendar))
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->getContent();

    expect(collect(explode("\r\n", $ics))->every(fn (string $line) => strlen($line) <= 75))->toBeTrue();

    $other = Household::factory()->create();
    $target = Calendar::factory()->create(['household_id' => $other->id]);

    expect(importAll($other->owner, $target, $ics)['uids'])->toHaveCount(3);

    $fields = ['title', 'all_day', 'starts_at', 'ends_at', 'local_start_date', 'local_end_date', 'timezone', 'location', 'notes', 'category', 'recurrence_rule', 'recurrence_until'];
    $original = $this->calendar->events()->orderBy('id')->get()->map->only($fields)->map(fn (array $event) => array_map(fn ($value) => (string) ($value instanceof BackedEnum ? $value->value : $value), $event));
    $copied = $target->events()->orderBy('id')->get()->map->only($fields)->map(fn (array $event) => array_map(fn ($value) => (string) ($value instanceof BackedEnum ? $value->value : $value), $event));

    expect($copied->all())->toBe($original->all())
        ->and($target->events()->where('title', $series->title)->sole()->exceptions()->pluck('occurrence_key')->all())->toBe(['2027-01-07']);
});

test('importing a file twice, or re-importing an export, adds nothing', function () {
    saveEvent($this->calendar);
    $export = $this->actingAs($this->owner)->get(route('calendars.export', $this->calendar))->getContent();
    $file = ics('BEGIN:VEVENT', 'UID:abc-123@example.com', 'DTSTART:20261215T150000Z', 'DTEND:20261215T160000Z', 'SUMMARY:Dentist', 'END:VEVENT');

    importAll($this->owner, $this->calendar, $file);
    $second = importAll($this->owner, $this->calendar, $file);
    $roundTrip = importAll($this->owner, $this->calendar, $export);

    expect($second['uids'])->toBe([])
        ->and($roundTrip['uids'])->toBe([])
        ->and(CalendarEvent::query()->count())->toBe(2);
});

test('nothing is added until the review is confirmed, and only chosen events are added', function () {
    $file = ics(
        'BEGIN:VEVENT', 'UID:one', 'DTSTART;VALUE=DATE:20261220', 'SUMMARY:Keep', 'END:VEVENT',
        'BEGIN:VEVENT', 'UID:two', 'DTSTART;VALUE=DATE:20261221', 'SUMMARY:Skip', 'END:VEVENT',
    );
    $token = basename((string) uploadIcs($this->owner, $this->calendar, $file)->headers->get('Location'));

    expect(CalendarEvent::query()->count())->toBe(0);

    $this->actingAs($this->owner)->post(route('calendars.import.confirm', [$this->calendar, $token]), ['uids' => ['one']]);

    expect(CalendarEvent::query()->pluck('title')->all())->toBe(['Keep']);

    $this->actingAs($this->owner)->post(route('calendars.import.confirm', [$this->calendar, $token]), ['uids' => ['two']])->assertNotFound();
});

test('imported text is untrusted and unsupported details are dropped with a warning', function () {
    $file = ics(
        'BEGIN:VEVENT',
        'UID:messy',
        "SUMMARY:<script>alert(1)</script>\x07 ".str_repeat('x', 300),
        'DTSTART;TZID=Mars/Olympus_Mons:20261215T090000',
        'DURATION:PT2H',
        'RRULE:FREQ=MONTHLY;BYMONTHDAY=15',
        'BEGIN:VALARM',
        'SUMMARY:Alarm text',
        'END:VALARM',
        'END:VEVENT',
        'BEGIN:VEVENT', 'UID:moved', 'RECURRENCE-ID:20261216T090000Z', 'DTSTART:20261216T100000Z', 'SUMMARY:Moved', 'END:VEVENT',
        'BEGIN:VEVENT', 'UID:bad', 'DTSTART:next tuesday', 'SUMMARY:Broken', 'END:VEVENT',
        'BEGIN:VEVENT', 'UID:gone', 'STATUS:CANCELLED', 'DTSTART:20261217T100000Z', 'SUMMARY:Cancelled', 'END:VEVENT',
    );
    $token = basename((string) uploadIcs($this->owner, $this->calendar, $file)->headers->get('Location'));

    $this->actingAs($this->owner)
        ->get(route('calendars.import.show', [$this->calendar, $token]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('calendar/import')
            ->has('events', 1)
            ->where('events.0.title', fn (string $title) => mb_strlen($title) === 255 && ! str_contains($title, "\x07") && str_starts_with($title, '<script>'))
            ->where('events.0.timezone', 'America/Chicago')
            ->where('events.0.start_time', '09:00')
            ->where('events.0.end_time', '11:00')
            ->where('events.0.rule', null)
            ->has('events.0.warnings', 2)
            ->has('skipped', 2));
});

test('another household\'s calendar cannot be exported or imported into', function (string $method, string $route) {
    $intruder = Household::factory()->create()->owner;

    $response = $method === 'upload'
        ? uploadIcs($intruder, $this->calendar, ics())
        : $this->actingAs($intruder)->{$method}(route($route, ['calendar' => $this->calendar, 'token' => 'x']), ['uids' => ['a']]);

    $response->assertNotFound();
})->with([
    ['get', 'calendars.export'],
    ['upload', 'calendars.import.store'],
    ['get', 'calendars.import.show'],
    ['post', 'calendars.import.confirm'],
]);

test('household members can export but only the owner can import or review', function () {
    $reader = User::factory()->create();
    $this->household->memberships()->create(['user_id' => $reader->id, 'role' => HouseholdRole::Member]);
    $file = ics('BEGIN:VEVENT', 'UID:one', 'DTSTART;VALUE=DATE:20261220', 'SUMMARY:Keep', 'END:VEVENT');

    $this->actingAs($reader)->get(route('calendars.export', $this->calendar))->assertOk();
    uploadIcs($reader, $this->calendar, $file)->assertForbidden();

    $token = basename((string) uploadIcs($this->owner, $this->calendar, $file)->headers->get('Location'));

    $this->actingAs($reader)->get(route('calendars.import.show', [$this->calendar, $token]))->assertForbidden();
    $this->actingAs($reader)->post(route('calendars.import.confirm', [$this->calendar, $token]), ['uids' => ['one']])->assertForbidden();
});

test('only small .ics files are accepted', function (UploadedFile $file) {
    $this->actingAs($this->owner)
        ->post(route('calendars.import.store', $this->calendar), ['file' => $file])
        ->assertSessionHasErrors('file');
})->with([
    'wrong type' => [fn () => UploadedFile::fake()->create('photo.png', 10, 'image/png')],
    'too large' => [fn () => UploadedFile::fake()->create('big.ics', 2048, 'text/calendar')],
]);
