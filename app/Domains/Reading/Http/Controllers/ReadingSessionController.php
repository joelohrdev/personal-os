<?php

namespace App\Domains\Reading\Http\Controllers;

use App\Domains\Reading\Http\Requests\ReadingSessionRequest;
use App\Domains\Reading\Models\Book;
use App\Domains\Reading\Models\ReadingSession;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class ReadingSessionController extends Controller
{
    public function store(ReadingSessionRequest $request, Book $book): RedirectResponse
    {
        Gate::authorize('update', $book);

        $minutes = $request->integer('minutes');

        $book->sessions()->create([
            'read_on' => $request->input('read_on') ?? $request->user()->localDate(),
            'minutes' => $minutes,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('Saved :count minute of reading.|Saved :count minutes of reading.', $minutes, ['count' => $minutes])]);

        return back();
    }

    public function destroy(ReadingSession $session): RedirectResponse
    {
        Gate::authorize('update', $session->book);

        $session->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Reading time removed.')]);

        return back();
    }
}
