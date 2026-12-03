<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Tasks\Models\Task;
use Database\Factories\CalendarEventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Timed events store UTC instants. All-day events store only local dates.
 * The local dates of a timed event are those of its own time zone.
 *
 * @property int $id
 * @property int $calendar_id
 * @property string $title
 * @property bool $all_day
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon $local_start_date
 * @property Carbon $local_end_date
 * @property string $timezone
 * @property string|null $location
 * @property string|null $notes
 * @property-read Calendar $calendar
 * @property-read Collection<int, FamilyMember> $familyMembers
 */
#[Fillable(['calendar_id', 'title', 'all_day', 'starts_at', 'ends_at', 'local_start_date', 'local_end_date', 'timezone', 'location', 'notes'])]
#[UseFactory(CalendarEventFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return BelongsTo<Calendar, $this>
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    /**
     * @return BelongsToMany<FamilyMember, $this>
     */
    public function familyMembers(): BelongsToMany
    {
        return $this->belongsToMany(FamilyMember::class, 'event_family_members', 'event_id', 'family_member_id');
    }

    /**
     * Preparation and follow-up tasks.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'event_id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'all_day' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'local_start_date' => 'date:Y-m-d',
            'local_end_date' => 'date:Y-m-d',
        ];
    }
}
