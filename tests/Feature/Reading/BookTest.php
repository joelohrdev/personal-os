<?php

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Reading\Enums\BookStatus;
use App\Domains\Reading\Models\Book;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->household = Household::factory()->create();
    $this->owner = $this->household->owner;
    $this->owner->update(['timezone' => 'America/Chicago']);
    Http::preventStrayRequests();
});

test('time saved from the timer is logged on the reader\'s day and adds up per book', function () {
    Http::fake(['openlibrary.org/*' => Http::response(['docs' => []])]);
    $this->travelTo(CarbonImmutable::parse('2026-12-05 03:00:00 UTC')); // still Dec 4 in Chicago

    $this->actingAs($this->owner)
        ->post(route('books.store'), ['title' => 'Piranesi', 'author' => 'Susanna Clarke'])
        ->assertSessionHasNoErrors();
    $book = Book::query()->sole();

    $this->post(route('books.sessions.store', $book), ['minutes' => 25])->assertSessionHasNoErrors();
    $this->post(route('books.sessions.store', $book), ['minutes' => 18])->assertSessionHasNoErrors();

    $this->get(route('books.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('books/index')
            ->where('today', '2026-12-04')
            ->where('books.0', fn ($listed) => $listed['title'] === 'Piranesi' && $listed['status'] === 'reading' && $listed['total_minutes'] === 43 && $listed['last_read_on'] === '2026-12-04')
            ->where('log', fn ($log) => collect($log)->map(fn ($session) => [$session['read_on'], $session['minutes']])->all() === [['2026-12-04', 18], ['2026-12-04', 25]]));
});

test('reading done without the timer can be logged for an earlier day, but not a later one', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 18:00:00 UTC'));
    $book = Book::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)
        ->post(route('books.sessions.store', $book), ['minutes' => 40, 'read_on' => '2026-12-01'])
        ->assertSessionHasNoErrors();

    expect($book->sessions()->sole()->only('minutes', 'read_on'))->toMatchArray(['minutes' => 40])
        ->and($book->sessions()->sole()->read_on->toDateString())->toBe('2026-12-01');

    $this->post(route('books.sessions.store', $book), ['minutes' => 40, 'read_on' => '2026-12-05'])->assertSessionHasErrors('read_on');
    $this->post(route('books.sessions.store', $book), ['minutes' => 0])->assertSessionHasErrors('minutes');
});

test('finishing a book stamps the day, and putting it back clears it', function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-04 18:00:00 UTC'));
    $book = Book::factory()->create(['household_id' => $this->household->id]);

    $this->actingAs($this->owner)->patch(route('books.update', $book), ['title' => $book->title, 'status' => 'finished']);

    expect($book->refresh()->status)->toBe(BookStatus::Finished)
        ->and($book->finished_on?->toDateString())->toBe('2026-12-04');

    $this->patch(route('books.update', $book), ['title' => $book->title, 'status' => 'reading']);

    expect($book->refresh()->finished_on)->toBeNull();
});

test('a logged session can be removed, and deleting a book removes its time', function () {
    $book = Book::factory()->create(['household_id' => $this->household->id]);
    $session = $book->sessions()->create(['read_on' => '2026-12-01', 'minutes' => 25]);
    $book->sessions()->create(['read_on' => '2026-12-02', 'minutes' => 30]);

    $this->actingAs($this->owner)->delete(route('books.sessions.destroy', $session));

    expect($book->sessions()->pluck('minutes')->all())->toBe([30]);

    $this->delete(route('books.destroy', $book));

    expect(Book::query()->count())->toBe(0)
        ->and($book->sessions()->count())->toBe(0);
});

test('books and reading time are private to their reader', function (Closure $actor) {
    $book = Book::factory()->create(['household_id' => $this->household->id, 'title' => 'Mine']);
    $session = $book->sessions()->create(['read_on' => '2026-12-01', 'minutes' => 25]);
    $user = $actor();

    $this->actingAs($user)->get(route('books.index'))
        ->assertInertia(fn (Assert $page) => $page->where('books', [])->where('log', []));
    $this->patch(route('books.update', $book), ['title' => 'Changed'])->assertNotFound();
    $this->post(route('books.sessions.store', $book), ['minutes' => 10])->assertNotFound();
    $this->delete(route('books.sessions.destroy', $session))->assertNotFound();
    $this->delete(route('books.destroy', $book))->assertNotFound();

    expect($book->refresh()->title)->toBe('Mine')
        ->and($book->sessions()->count())->toBe(1);
})->with([
    'another household' => [fn () => Household::factory()->create()->owner],
    'a member of the same household' => [function () {
        $member = User::factory()->create();
        test()->household->memberships()->create(['user_id' => $member->id, 'role' => HouseholdRole::Member]);

        return $member;
    }],
]);

test('a book gets the cover of its closest Open Library match, looked up again when its title changes', function () {
    Http::fake(['openlibrary.org/search.json*' => Http::sequence()
        ->push(['docs' => [['cover_i' => null], ['cover_i' => 1234]]])
        ->push(['docs' => [['cover_i' => 5678]]])
        ->push('', 503)]);

    $this->actingAs($this->owner)->post(route('books.store'), ['title' => 'Piranesi', 'author' => 'Susanna Clarke']);
    $book = Book::query()->sole();

    expect($book->cover_url)->toBe('https://covers.openlibrary.org/b/id/1234-M.jpg');
    Http::assertSent(fn ($request) => $request['title'] === 'Piranesi' && $request['author'] === 'Susanna Clarke');

    $this->patch(route('books.update', $book), ['title' => 'Piranesi', 'author' => 'Susanna Clarke', 'status' => 'finished']);
    Http::assertSentCount(1);

    $this->patch(route('books.update', $book), ['title' => 'Jonathan Strange & Mr Norrell', 'author' => 'Susanna Clarke']);
    expect($book->refresh()->cover_url)->toBe('https://covers.openlibrary.org/b/id/5678-M.jpg');

    $this->patch(route('books.update', $book), ['title' => 'The Ladies of Grace Adieu', 'author' => 'Susanna Clarke'])->assertSessionHasNoErrors();
    expect($book->refresh()->cover_url)->toBeNull()
        ->and($book->title)->toBe('The Ladies of Grace Adieu');
});

test('a reader can pick another edition\'s cover, their own image link, or none, and it is not looked up again', function () {
    Http::fake();
    $book = Book::factory()->create(['household_id' => $this->household->id, 'cover_url' => 'https://covers.openlibrary.org/b/id/1-M.jpg']);
    $update = fn (?string $cover) => $this->patch(route('books.update', $book), ['title' => 'A new title', 'cover_url' => $cover]);

    $this->actingAs($this->owner);
    $update('https://images.example.com/my-copy.jpg')->assertSessionHasNoErrors();
    expect($book->refresh()->cover_url)->toBe('https://images.example.com/my-copy.jpg');

    $update(null)->assertSessionHasNoErrors();
    expect($book->refresh()->cover_url)->toBeNull();

    $update('javascript:alert(1)')->assertSessionHasErrors('cover_url');
    $update('http://images.example.com/plain.jpg')->assertSessionHasErrors('cover_url');

    Http::assertNothingSent();
});

test('cover choices list each work\'s cover and every edition of the closest match, without repeats', function () {
    Http::fake([
        'openlibrary.org/search.json*' => Http::response(['docs' => [
            ['key' => '/works/OL1W', 'cover_i' => 11],
            ['key' => '/works/OL2W'],
            ['key' => '/works/OL3W', 'cover_i' => 33],
        ]]),
        'openlibrary.org/works/OL1W/editions.json*' => Http::response(['entries' => [
            ['covers' => [11, 12]],
            ['covers' => [-1]],
            [],
            ['covers' => [13]],
        ]]),
    ]);
    $book = Book::factory()->create(['household_id' => $this->household->id]);
    $cover = fn (int $id) => "https://covers.openlibrary.org/b/id/{$id}-M.jpg";

    $this->actingAs($this->owner)
        ->getJson(route('books.covers', $book))
        ->assertOk()
        ->assertExactJson(['covers' => [$cover(11), $cover(33), $cover(12), $cover(13)]]);

    $this->actingAs(Household::factory()->create()->owner)
        ->getJson(route('books.covers', $book))
        ->assertNotFound();
});
