<?php

use App\Domains\Habits\Models\Habit;
use App\Domains\Identity\Models\Household;
use App\Domains\Reading\Models\Book;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 18:00:00 UTC')); // Friday noon in Chicago
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->owner->update(['timezone' => 'America/Chicago']);
    $this->book = Book::factory()->create(['household_id' => $this->household->id, 'cover_url' => 'https://covers.example/1.jpg']);
});

function readingHabit(array $attributes = []): Habit
{
    return Habit::factory()->create(['household_id' => test()->household->id, 'user_id' => test()->owner->id, 'name' => 'Read', 'target' => 30, 'unit' => 'minutes', 'tracks_reading' => true, ...$attributes]);
}

/**
 * @return array<string, string>
 */
function habitLogs(Habit $habit): array
{
    return $habit->logs()->orderBy('local_date')->get()->mapWithKeys(fn ($log) => [$log->local_date->toDateString() => $log->value])->all();
}

test('a reading habit fills in from the minutes saved in Books and is done once they reach its target', function () {
    $habit = readingHabit();
    $otherBook = Book::factory()->create(['household_id' => $this->household->id]);
    $this->actingAs($this->owner);

    $this->post(route('books.sessions.store', $this->book), ['minutes' => 20]);

    expect(habitLogs($habit))->toBe(['2026-12-04' => '20.00']);
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page
        ->where('habits.0.today', ['date' => '2026-12-04', 'scheduled' => true, 'value' => '20.00', 'done' => false])
        ->where('habits.0.tracks_reading', true));

    $this->post(route('books.sessions.store', $otherBook), ['minutes' => 15]);

    expect(habitLogs($habit))->toBe(['2026-12-04' => '35.00']);
    $this->get(route('dashboard'))->assertInertia(fn (Assert $page) => $page->where('habits.0.today.done', true));
});

test('removing reading time or a book takes it back off the habit, and a day with none has no log', function () {
    $habit = readingHabit();
    $this->actingAs($this->owner);
    $this->post(route('books.sessions.store', $this->book), ['minutes' => 25]);
    $this->post(route('books.sessions.store', $this->book), ['minutes' => 10, 'read_on' => '2026-12-03']);
    $other = Book::factory()->create(['household_id' => $this->household->id]);
    $this->post(route('books.sessions.store', $other), ['minutes' => 5]);

    $this->delete(route('books.sessions.destroy', $this->book->sessions()->where('minutes', 25)->sole()));

    expect(habitLogs($habit))->toBe(['2026-12-03' => '10.00', '2026-12-04' => '5.00']);

    $this->delete(route('books.destroy', $this->book));
    $this->delete(route('books.destroy', $other));

    expect(habitLogs($habit))->toBe([]);
});

test('linking a habit to reading fills in the days read since it started and sets its unit to minutes', function () {
    $this->book->sessions()->createMany([
        ['read_on' => '2026-11-20', 'minutes' => 40],
        ['read_on' => '2026-12-02', 'minutes' => 30],
        ['read_on' => '2026-12-02', 'minutes' => 12],
    ]);
    $habit = readingHabit(['tracks_reading' => false, 'unit' => null, 'starts_on' => '2026-12-01']);

    $this->actingAs($this->owner)
        ->patch(route('habits.update', $habit), ['name' => 'Read', 'schedule' => 'daily', 'target' => 30, 'starts_on' => '2026-12-01', 'tracks_reading' => '1'])
        ->assertSessionHasNoErrors();

    expect($habit->refresh()->tracks_reading)->toBeTrue()
        ->and($habit->unit)->toBe('minutes')
        ->and(habitLogs($habit))->toBe(['2026-12-02' => '42.00']);
});

test('only the reader\'s own habits that count reading are filled in', function () {
    $unlinked = readingHabit(['name' => 'Walk', 'tracks_reading' => false]);
    $someoneElse = Household::factory()->create()->owner;
    $theirs = Habit::factory()->create(['user_id' => $someoneElse->id, 'household_id' => $someoneElse->currentHousehold()->id, 'tracks_reading' => true]);

    $this->actingAs($this->owner)->post(route('books.sessions.store', $this->book), ['minutes' => 30]);

    expect(habitLogs($unlinked))->toBe([])
        ->and(habitLogs($theirs))->toBe([]);
});
