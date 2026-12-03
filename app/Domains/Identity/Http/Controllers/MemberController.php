<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\ManageMembers;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Http\Requests\InviteMemberRequest;
use App\Domains\Identity\Models\HouseholdInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class MemberController extends Controller
{
    public function invite(InviteMemberRequest $request, ManageMembers $members): RedirectResponse
    {
        $url = $members->invite($this->household($request), $request->user(), $request->string('email')->toString(), HouseholdRole::from($request->string('role')->toString()));

        Inertia::flash('invitationUrl', $url);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invitation sent.')]);

        return back();
    }

    public function revoke(Request $request, HouseholdInvitation $invitation): RedirectResponse
    {
        $household = $this->household($request);
        abort_unless($invitation->household_id === $household->id, 404);
        Gate::authorize('update', $household);

        $invitation->delete();

        return back();
    }

    public function update(Request $request, User $member, ManageMembers $members): RedirectResponse
    {
        $household = $this->household($request);
        abort_unless($member->roleIn($household) !== null, 404);
        Gate::authorize('update', $household);
        $validated = $request->validate(['role' => ['required', Rule::enum(HouseholdRole::class)->except([HouseholdRole::Owner])]]);

        $members->changeRole($household, $request->user(), $member, HouseholdRole::from($validated['role']));

        return back();
    }

    public function destroy(Request $request, User $member, ManageMembers $members): RedirectResponse
    {
        $household = $this->household($request);
        abort_unless($member->roleIn($household) !== null, 404);
        Gate::authorize('update', $household);

        $members->remove($household, $request->user(), $member);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('Member removed.')]);

        return back();
    }

    public function switch(Request $request): RedirectResponse
    {
        $validated = $request->validate(['household_id' => ['required', 'integer']]);
        $household = $request->user()->householdMemberships()->where('household_id', $validated['household_id'])->firstOrFail()->household;

        $request->user()->forceFill(['current_household_id' => $household->id])->save();

        return to_route('dashboard');
    }
}
