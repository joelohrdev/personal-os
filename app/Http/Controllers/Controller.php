<?php

namespace App\Http\Controllers;

use App\Domains\Identity\Models\Household;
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
}
