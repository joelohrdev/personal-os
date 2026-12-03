<?php

namespace App\Domains\Identity\Models;

use App\Domains\Identity\Enums\HouseholdRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $household_id
 * @property int $user_id
 * @property HouseholdRole $role
 * @property-read User $user
 * @property-read Household $household
 */
#[Fillable(['user_id', 'role'])]
class HouseholdMembership extends Model
{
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => HouseholdRole::class,
        ];
    }
}
