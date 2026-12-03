<?php

namespace App\Domains\Family\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A yearly date such as an anniversary. Birthdays live on the family profile.
 *
 * @property int $id
 * @property int|null $family_member_id
 * @property string $title
 * @property int $month
 * @property int $day
 * @property int|null $year
 */
#[Fillable(['family_member_id', 'title', 'month', 'day', 'year'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class ImportantDate extends Model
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['month' => 'integer', 'day' => 'integer', 'year' => 'integer'];
    }
}
