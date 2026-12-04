<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\CalendarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $name
 * @property string $color
 * @property string $timezone
 */
#[Fillable(['name', 'color', 'timezone'])]
#[UseFactory(CalendarFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Calendar extends Model
{
    /** @use HasFactory<CalendarFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return HasMany<CalendarEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class);
    }

    /**
     * The feed a subscribed calendar mirrors. Such a calendar is read-only here.
     *
     * @return HasOne<CalendarSubscription, $this>
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(CalendarSubscription::class);
    }

    /**
     * Calendars events can be added to: everything except subscribed feeds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function writable(Builder $query): void
    {
        $query->whereDoesntHave('subscription');
    }
}
