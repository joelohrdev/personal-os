<?php

namespace App\Domains\Family\Models;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Enums\Relationship;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Tasks\Models\Task;
use Database\Factories\FamilyMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A person in the family. Deliberately not a login account.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property Relationship $relationship
 * @property Carbon|null $birthday
 * @property string $color
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $notes
 */
#[Fillable(['name', 'relationship', 'birthday', 'color', 'email', 'phone', 'notes', 'user_id'])]
#[UseFactory(FamilyMemberFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class FamilyMember extends Model
{
    /** @use HasFactory<FamilyMemberFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assignee_family_member_id');
    }

    /**
     * @return BelongsToMany<CalendarEvent, $this>
     */
    public function events(): BelongsToMany
    {
        return $this->belongsToMany(CalendarEvent::class, 'event_family_members', 'family_member_id', 'event_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'relationship' => Relationship::class,
            'birthday' => 'date:Y-m-d',
            'notes' => 'encrypted',
        ];
    }
}
