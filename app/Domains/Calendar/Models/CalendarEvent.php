<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Policies\CalendarEventPolicy;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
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
 * @property int|null $subscription_id
 * @property string $title
 * @property bool $all_day
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon $local_start_date
 * @property Carbon $local_end_date
 * @property string $timezone
 * @property string|null $location
 * @property string|null $notes
 * @property string|null $recurrence_rule
 * @property string|null $ical_uid
 * @property EventCategory $category
 * @property string|null $color
 * @property Carbon|null $recurrence_until
 * @property-read Collection<int, EventException> $exceptions
 * @property-read Calendar $calendar
 * @property-read Collection<int, FamilyMember> $familyMembers
 */
#[Fillable(['calendar_id', 'title', 'all_day', 'starts_at', 'ends_at', 'local_start_date', 'local_end_date', 'timezone', 'location', 'notes', 'recurrence_rule', 'recurrence_until', 'category', 'color', 'ical_uid'])]
#[UseFactory(CalendarEventFactory::class)]
#[UsePolicy(CalendarEventPolicy::class)]
class CalendarEvent extends Model
{
    /** @use HasFactory<CalendarEventFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['category' => 'general'];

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
     * @return HasMany<EventException, $this>
     */
    public function exceptions(): HasMany
    {
        return $this->hasMany(EventException::class, 'event_id');
    }

    public function recurrence(): ?RecurrenceRule
    {
        return $this->recurrence_rule === null ? null : RecurrenceRule::parse($this->recurrence_rule);
    }

    /**
     * Whole days between the first and last local day of one occurrence.
     */
    public function spanDays(): int
    {
        return (int) $this->local_start_date->diffInDays($this->local_end_date);
    }

    /**
     * Wall-clock start and end in the event's own time zone.
     *
     * @return array{string|null, string|null}
     */
    public function localTimes(): array
    {
        return [
            $this->starts_at?->toImmutable()->setTimezone($this->timezone)->format('H:i'),
            $this->ends_at?->toImmutable()->setTimezone($this->timezone)->format('H:i'),
        ];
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
            'recurrence_until' => 'date:Y-m-d',
            'category' => EventCategory::class,
        ];
    }
}
