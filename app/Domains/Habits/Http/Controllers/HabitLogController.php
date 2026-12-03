<?php

namespace App\Domains\Habits\Http\Controllers;

use App\Domains\Habits\Actions\RecordHabitCompletion;
use App\Domains\Habits\Http\Requests\HabitLogRequest;
use App\Domains\Habits\Models\Habit;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class HabitLogController extends Controller
{
    public function update(HabitLogRequest $request, Habit $habit, string $date, RecordHabitCompletion $record): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $date = $this->loggableDate($request, $habit, $date);
        $value = $request->filled('value') ? $request->string('value')->toString() : null;

        $record->handle($habit, $date, $value, $request->filled('notes') ? $request->string('notes')->toString() : null);

        return back();
    }

    public function destroy(Request $request, Habit $habit, string $date): RedirectResponse
    {
        Gate::authorize('update', $habit);

        $habit->logs()->where('local_date', $this->calendarDate($date))->delete();

        return back();
    }

    /**
     * Days can be logged from the habit's start up to today, not ahead.
     */
    private function loggableDate(Request $request, Habit $habit, string $date): string
    {
        $date = $this->calendarDate($date);

        if ($date > $request->user()->localDate() || $date < $habit->starts_on->toDateString()) {
            throw ValidationException::withMessages(['date' => __('Log a day between the habit’s start and today.')]);
        }

        return $date;
    }
}
