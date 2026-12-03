<?php

namespace App\Domains\Identity\Models;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An invitation to join a household. The token itself is only ever in the link that was sent.
 *
 * @property int $id
 * @property int $household_id
 * @property string $email
 * @property HouseholdRole $role
 * @property string $token_hash
 * @property int|null $invited_by
 * @property Carbon $expires_at
 * @property Carbon|null $accepted_at
 * @property-read Household $household
 * @property-read User|null $inviter
 */
#[Fillable(['email', 'role', 'token_hash', 'expires_at'])]
class HouseholdInvitation extends Model
{
    /** Days an invitation link stays valid. */
    public const int VALID_DAYS = 7;

    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('accepted_at')->where('expires_at', '>', now());
    }

    public static function findOpenByToken(string $token): ?self
    {
        return self::query()->open()->where('token_hash', hash('sha256', $token))->first();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => HouseholdRole::class,
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
