<?php

namespace App\Domains\Reading\Http\Controllers;

use App\Domains\Reading\Actions\SyncReadingHabits;
use App\Domains\Reading\Enums\BookStatus;
use App\Domains\Reading\Http\Requests\BookRequest;
use App\Domains\Reading\Models\Book;
use App\Domains\Reading\Models\ReadingSession;
use App\Domains\Reading\Support\OpenLibrary;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    private const int LOG_LIMIT = 100;

    public function index(Request $request): Response
    {
        $user = $request->user();
        $books = Book::query()->whereBelongsTo($user)
            ->withSum('sessions', 'minutes')
            ->withMax('sessions', 'read_on')
            ->orderByRaw("case status when 'reading' then 0 when 'want_to_read' then 1 else 2 end")
            ->latest('updated_at')->latest('id')
            ->get();

        return Inertia::render('books/index', [
            'today' => $user->localDate(),
            'statuses' => array_column(BookStatus::cases(), 'value'),
            'books' => $books->map(fn (Book $book): array => [
                ...$book->only('id', 'title', 'author', 'cover_url', 'status'),
                'finished_on' => $book->finished_on?->toDateString(),
                'total_minutes' => (int) $book->getAttribute('sessions_sum_minutes'),
                'last_read_on' => $book->getAttribute('sessions_max_read_on'),
            ]),
            'log' => ReadingSession::query()
                ->whereIn('book_id', $books->modelKeys())
                ->orderByDesc('read_on')->latest('id')
                ->limit(self::LOG_LIMIT)
                ->get(['id', 'book_id', 'read_on', 'minutes'])
                ->map(fn (ReadingSession $session): array => [
                    'id' => $session->id,
                    'book_id' => $session->book_id,
                    'read_on' => $session->read_on->toDateString(),
                    'minutes' => $session->minutes,
                ]),
        ]);
    }

    public function store(BookRequest $request, OpenLibrary $openLibrary): RedirectResponse
    {
        Gate::authorize('create', Book::class);

        $book = new Book($request->validated());
        $book->household()->associate($this->household($request));
        $book->user()->associate($request->user());
        $this->stampFinished($book, $request->user());

        if (! $request->has('cover_url')) {
            $this->findCover($book, $openLibrary);
        }

        $book->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Book added.')]);

        return back();
    }

    public function update(BookRequest $request, Book $book, OpenLibrary $openLibrary): RedirectResponse
    {
        Gate::authorize('update', $book);

        $book->fill($request->validated());
        $this->stampFinished($book, $request->user());

        if (! $request->has('cover_url') && ($book->isDirty('title', 'author') || $book->cover_url === null)) {
            $this->findCover($book, $openLibrary);
        }

        $book->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Book saved.')]);

        return back();
    }

    /**
     * Covers from Open Library to choose from for the book's title and author.
     */
    public function covers(Book $book, OpenLibrary $openLibrary): JsonResponse
    {
        Gate::authorize('update', $book);

        return response()->json(['covers' => $openLibrary->coverChoices($book->title, $book->author)]);
    }

    public function destroy(Request $request, Book $book, SyncReadingHabits $syncReadingHabits): RedirectResponse
    {
        Gate::authorize('delete', $book);

        $dates = $book->sessions()->distinct()->pluck('read_on')->map(fn (mixed $date): string => substr((string) $date, 0, 10));
        $book->delete();
        $syncReadingHabits->handle($request->user(), $dates);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Book and its reading time deleted.')]);

        return back();
    }

    /**
     * Use the cover of the closest match by title and author.
     */
    private function findCover(Book $book, OpenLibrary $openLibrary): void
    {
        $book->forceFill(['cover_url' => $openLibrary->coverUrl($book->title, $book->author)]);
    }

    /**
     * A book is finished on the reader's day it was marked finished, and not otherwise.
     */
    private function stampFinished(Book $book, User $user): void
    {
        if ($book->status !== BookStatus::Finished) {
            $book->forceFill(['finished_on' => null]);
        } elseif ($book->finished_on === null) {
            $book->forceFill(['finished_on' => $user->localDate()]);
        }
    }
}
