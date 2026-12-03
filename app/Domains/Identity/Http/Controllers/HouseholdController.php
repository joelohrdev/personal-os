<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\UpdateHousehold;
use App\Domains\Identity\Http\Requests\UpdateHouseholdRequest;
use App\Domains\Identity\Models\Household;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HouseholdController extends Controller
{
    /**
     * Show the settings page for the user's own household.
     */
    public function edit(Request $request): Response
    {
        $household = $request->user()->currentHousehold();

        abort_if($household === null, 404);

        return Inertia::render('settings/household', [
            'household' => $household->only('id', 'name'),
            'canUpdate' => $request->user()->can('update', $household),
        ]);
    }

    public function update(UpdateHouseholdRequest $request, Household $household, UpdateHousehold $updateHousehold): RedirectResponse
    {
        $updateHousehold->handle($household, $request->user(), $request->string('name')->toString());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Household updated.')]);

        return to_route('household.edit');
    }
}
