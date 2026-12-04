<?php

namespace App\Domains\Reading\Http\Controllers;

use App\Domains\Reading\Actions\SyncReadingHabits;
use App\Domains\Reading\Http\Requests\ReadingSessionRequest;
use App\Domains\Reading\Models\Book;
use App\Domains\Reading\Models\ReadingSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReadingSessionController extends Controller
{
    public function store(ReadingSessionRequest $request, Book $book, SyncReadingHabits $syncReadingHabits): RedirectResponse
    {
        Gate::authorize('update', $book);

        $minutes = $request->integer('minutes');
        $readOn = $request->input('read_on') ?? $request->user()->localDate();

        $book->sessions()->create(['read_on' => $readOn, 'minutes' => $minutes]);
        $syncReadingHabits->handle($request->user(), [$readOn]);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('Saved :count minute of reading.|Saved :count minutes of reading.', $minutes, ['count' => $minutes])]);

        return back();
    }

    public function destroy(Request $request, ReadingSession $session, SyncReadingHabits $syncReadingHabits): RedirectResponse
    {
        Gate::authorize('update', $session->book);

        $session->delete();
        $syncReadingHabits->handle($request->user(), [$session->read_on->toDateString()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reading time removed.')]);

        return back();
    }
}
