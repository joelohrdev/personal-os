<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Goals\Actions\EnsureDefaultLifeAreas;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

class CreateOwner
{
    public function __construct(private RecordAuditEvent $recordAuditEvent, private EnsureDefaultLifeAreas $ensureDefaultLifeAreas) {}

    /**
     * Create the owner's verified account together with their household.
     * Input must already be validated.
     */
    public function handle(
        string $name,
        string $email,
        #[SensitiveParameter] string $password,
        string $householdName,
        string $timezone,
    ): User {
        return DB::transaction(function () use ($name, $email, $password, $householdName, $timezone): User {
            $owner = new User(['name' => $name, 'email' => $email, 'password' => $password]);
            $owner->forceFill(['timezone' => $timezone, 'email_verified_at' => now()])->save();

            $household = new Household(['name' => $householdName]);
            $household->owner()->associate($owner)->save();

            $household->memberships()->create(['user_id' => $owner->id, 'role' => HouseholdRole::Owner]);

            $this->ensureDefaultLifeAreas->handle($household);

            $this->recordAuditEvent->handle($household, AuditAction::HouseholdCreated, $owner, $household);

            return $owner;
        });
    }
}
