<?php

namespace App\Domains\Calendar\Http\Controllers;

use App\Domains\Calendar\Models\Dinner;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Planning the household's dinner for a day. Any member may set or clear it.
 */
class DinnerController extends Controller
{
    public function update(Request $request, string $date): RedirectResponse
    {
        $date = $this->calendarDate($date);
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $household = $this->household($request);
        $dinner = Dinner::query()->forHousehold($household)->whereDate('served_on', $date)->first() ?? new Dinner;

        $dinner->forceFill([
            'household_id' => $household->id,
            'served_on' => $date,
            'title' => $validated['title'],
            'notes' => $validated['notes'] ?? null,
        ])->save();

        return back();
    }

    public function destroy(Request $request, string $date): RedirectResponse
    {
        Dinner::query()->forHousehold($this->household($request))->whereDate('served_on', $this->calendarDate($date))->delete();

        return back();
    }
}
