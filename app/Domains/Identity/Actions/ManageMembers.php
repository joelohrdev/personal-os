<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Models\HouseholdInvitation;
use App\Domains\Identity\Notifications\HouseholdInvitationNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Inviting people, accepting invitations, changing roles and removing members. Callers
 * authorise; these keep the rules that must always hold (one owner, no duplicate members).
 */
class ManageMembers
{
    public function __construct(private RecordAuditEvent $audit) {}

    /**
     * @return string the acceptance link, also emailed to the invitee
     */
    public function invite(Household $household, User $inviter, string $email, HouseholdRole $role): string
    {
        $email = Str::lower(trim($email));

        if ($role === HouseholdRole::Owner) {
            throw ValidationException::withMessages(['role' => __('A household has one owner.')]);
        }

        if ($household->memberships()->whereHas('user', fn ($query) => $query->where('email', $email))->exists()) {
            throw ValidationException::withMessages(['email' => __('This person is already a member.')]);
        }

        $token = Str::random(48);

        DB::transaction(function () use ($household, $inviter, $email, $role, $token): void {
            $household->invitations()->open()->where('email', $email)->delete();
            $invitation = new HouseholdInvitation([
                'email' => $email,
                'role' => $role,
                'token_hash' => hash('sha256', $token),
                'expires_at' => now()->addDays(HouseholdInvitation::VALID_DAYS),
            ]);
            $invitation->household()->associate($household);
            $invitation->inviter()->associate($inviter);
            $invitation->save();
            $this->audit->handle($household, AuditAction::MemberInvited, $inviter, $household, [$role->value]);
        });

        $url = route('invitations.show', $token);
        Notification::route('mail', $email)->notify(new HouseholdInvitationNotification($household->name, $inviter->name, $url));

        return $url;
    }

    /**
     * Join the household as an existing account (whose email matches) or a new one.
     */
    public function accept(HouseholdInvitation $invitation, User $user): void
    {
        DB::transaction(function () use ($invitation, $user): void {
            $locked = HouseholdInvitation::query()->open()->lockForUpdate()->find($invitation->id);

            if ($locked === null || Str::lower($user->email) !== $locked->email) {
                throw ValidationException::withMessages(['invitation' => __('This invitation is no longer valid for this account.')]);
            }

            $household = $locked->household;
            $household->memberships()->firstOrCreate(['user_id' => $user->id], ['role' => $locked->role]);
            $locked->forceFill(['accepted_at' => now()])->save();
            $user->forceFill(['current_household_id' => $household->id])->save();
            $this->audit->handle($household, AuditAction::MemberJoined, $user, $household, [$locked->role->value]);
        });
    }

    public function changeRole(Household $household, User $actor, User $member, HouseholdRole $role): void
    {
        $membership = $household->memberships()->where('user_id', $member->id)->firstOrFail();

        if ($membership->role === HouseholdRole::Owner || $role === HouseholdRole::Owner) {
            throw ValidationException::withMessages(['role' => __('The owner\'s role cannot be changed here.')]);
        }

        $membership->update(['role' => $role]);
        $this->audit->handle($household, AuditAction::MemberRoleChanged, $actor, $household, [$role->value]);
    }

    /**
     * Their private records stay theirs and stay private; they simply lose access.
     */
    public function remove(Household $household, User $actor, User $member): void
    {
        $membership = $household->memberships()->where('user_id', $member->id)->firstOrFail();

        if ($membership->role === HouseholdRole::Owner) {
            throw ValidationException::withMessages(['member' => __('The owner cannot be removed.')]);
        }

        DB::transaction(function () use ($household, $actor, $member, $membership): void {
            $membership->delete();

            if ($member->current_household_id === $household->id) {
                $member->forceFill(['current_household_id' => null])->save();
            }

            $this->audit->handle($household, AuditAction::MemberRemoved, $actor, $household);
        });
    }
}
