<?php

namespace App\Http\Controllers;

use App\Domains\Identity\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Get the signed-in user's household. Never taken from client input.
     */
    protected function household(Request $request): Household
    {
        return $request->user()->currentHousehold() ?? abort(404);
    }

    /**
     * A YYYY-MM-DD route segment that names a real calendar day, or 404.
     */
    protected function calendarDate(string $date): string
    {
        $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $date, 'UTC');

        abort_if($parsed === null || $parsed->toDateString() !== $date, 404);

        return $date;
    }
}
