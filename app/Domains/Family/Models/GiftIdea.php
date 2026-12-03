<?php

namespace App\Domains\Family\Models;

use App\Domains\Family\Enums\GiftStatus;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $family_member_id
 * @property string $idea
 * @property string|null $occasion
 * @property string|null $url
 * @property GiftStatus $status
 */
#[Fillable(['family_member_id', 'idea', 'occasion', 'url', 'status'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class GiftIdea extends Model
{
    use BelongsToHousehold;

    /**
     * @return BelongsTo<FamilyMember, $this>
     */
    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'idea'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => GiftStatus::class];
    }
}
