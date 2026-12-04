<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\UpdateHousehold;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Http\Requests\UpdateHouseholdRequest;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Models\HouseholdInvitation;
use App\Domains\Identity\Models\HouseholdMembership;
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

        $user = $request->user();
        $canUpdate = $user->can('update', $household);

        return Inertia::render('settings/household', [
            'household' => $household->only('id', 'name', 'weather_place'),
            'canUpdate' => $canUpdate,
            'members' => $household->memberships()->with('user:id,name,email')->oldest('id')->get()
                ->map(fn (HouseholdMembership $membership): array => [
                    'id' => $membership->user_id,
                    'name' => $membership->user->name,
                    'email' => $membership->user->email,
                    'role' => $membership->role->value,
                    'is_you' => $membership->user_id === $user->id,
                ]),
            'invitations' => $canUpdate
                ? $household->invitations()->open()->latest('id')->get()
                    ->map(fn (HouseholdInvitation $invitation): array => ['id' => $invitation->id, 'email' => $invitation->email, 'role' => $invitation->role->value, 'expires_at' => $invitation->expires_at->toIso8601String()])
                : [],
            'roles' => array_map(fn (HouseholdRole $role): array => ['value' => $role->value, 'label' => $role->label()], [HouseholdRole::Adult, HouseholdRole::Member]),
            'households' => $user->householdMemberships()->with('household:id,name')->get()
                ->map(fn (HouseholdMembership $membership): array => ['id' => $membership->household_id, 'name' => $membership->household->name, 'current' => $membership->household_id === $household->id]),
        ]);
    }

    public function update(UpdateHouseholdRequest $request, Household $household, UpdateHousehold $updateHousehold): RedirectResponse
    {
        $updateHousehold->handle($household, $request->user(), $request->householdAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Household updated.')]);

        return to_route('household.edit');
    }
}
