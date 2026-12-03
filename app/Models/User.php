<?php

namespace App\Models;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Domains\Identity\Models\Household;
use App\Domains\Identity\Models\HouseholdMembership;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $timezone
 * @property array<string, mixed>|null $preferences
 * @property int|null $current_household_id
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'timezone'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * @return HasMany<HouseholdMembership, $this>
     */
    public function householdMemberships(): HasMany
    {
        return $this->hasMany(HouseholdMembership::class);
    }

    /**
     * Get the household the user works in: the first one they joined.
     */
    /**
     * The household this person is using: the one they last switched to while still a member,
     * otherwise the first they joined.
     */
    public function currentHousehold(): ?Household
    {
        $memberships = $this->householdMemberships()->with('household');
        $chosen = $this->current_household_id === null ? null : (clone $memberships)->where('household_id', $this->current_household_id)->first();

        return ($chosen ?? $memberships->oldest('id')->first())?->household;
    }

    public function roleIn(Household $household): ?HouseholdRole
    {
        return $this->householdMemberships()->whereBelongsTo($household)->first()?->role;
    }

    public function ownsHousehold(): bool
    {
        return Household::query()->whereBelongsTo($this, 'owner')->exists();
    }

    /**
     * Get the timezone used to display times to this user.
     */
    public function displayTimezone(): string
    {
        return $this->timezone ?? config()->string('app.default_user_timezone');
    }

    /**
     * Get the calendar date, as the user experiences it, for an instant (default: now).
     */
    public function localDate(?CarbonInterface $instant = null): string
    {
        return ($instant ?? Date::now())
            ->toImmutable()
            ->setTimezone($this->displayTimezone())
            ->toDateString();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'preferences' => 'array',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }
}
