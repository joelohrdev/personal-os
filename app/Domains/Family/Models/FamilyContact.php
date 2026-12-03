<?php

namespace App\Domains\Family\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A person to call: a doctor, school, neighbor or emergency contact.
 *
 * @property int $id
 * @property int|null $family_member_id
 * @property string $name
 * @property string|null $relationship
 * @property string|null $phone
 * @property string|null $email
 * @property bool $is_emergency
 * @property string|null $notes
 */
#[Fillable(['family_member_id', 'name', 'relationship', 'phone', 'email', 'is_emergency', 'notes'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class FamilyContact extends Model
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
        return ['is_emergency' => 'boolean', 'notes' => 'encrypted'];
    }
}
