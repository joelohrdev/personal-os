<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\ManageMembers;
use App\Domains\Identity\Http\Requests\AcceptInvitationRequest;
use App\Domains\Identity\Models\HouseholdInvitation;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function show(Request $request, string $token): Response
    {
        $invitation = HouseholdInvitation::findOpenByToken($token) ?? abort(404);
        $user = $request->user();

        return Inertia::render('auth/invitation', [
            'token' => $token,
            'household' => $invitation->household->name,
            'email' => $invitation->email,
            'role' => $invitation->role->label(),
            'accountExists' => User::query()->where('email', $invitation->email)->exists(),
            'signedInAs' => $user?->email,
        ]);
    }

    public function accept(AcceptInvitationRequest $request, string $token, ManageMembers $members): RedirectResponse
    {
        $invitation = HouseholdInvitation::findOpenByToken($token) ?? abort(404);
        $user = $request->user();

        if ($user === null) {
            if (User::query()->where('email', $invitation->email)->exists()) {
                return to_route('login');
            }

            $user = DB::transaction(function () use ($request, $invitation, $members): User {
                $user = new User(['name' => $request->string('name')->toString(), 'email' => $invitation->email, 'password' => $request->string('password')->toString()]);
                $user->forceFill(['timezone' => $invitation->inviter->timezone ?? config('app.timezone'), 'email_verified_at' => now()])->save();
                $members->accept($invitation, $user);

                return $user;
            });
            Auth::login($user);
        } else {
            $members->accept($invitation, $user);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Welcome to :household.', ['household' => $invitation->household->name])]);

        return to_route('dashboard');
    }
}
