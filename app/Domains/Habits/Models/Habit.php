<?php

namespace App\Domains\Habits\Models;

use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Habits\Policies\HabitPolicy;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\HabitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A habit belongs to one person. Logs are kept per local day.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $life_area_id
 * @property int|null $goal_id
 * @property string $name
 * @property string|null $description
 * @property HabitSchedule $schedule
 * @property list<int> $weekdays ISO weekdays, 1 = Monday
 * @property int|null $times_per_week
 * @property string $target
 * @property string|null $unit
 * @property bool $tracks_reading Its daily value is the minutes read in Books.
 * @property Carbon $starts_on
 * @property Carbon|null $archived_at
 * @property-read Goal|null $goal
 * @property-read LifeArea|null $lifeArea
 */
#[Fillable(['life_area_id', 'goal_id', 'name', 'description', 'schedule', 'weekdays', 'times_per_week', 'target', 'unit', 'tracks_reading', 'starts_on'])]
#[UseFactory(HabitFactory::class)]
#[UsePolicy(HabitPolicy::class)]
class Habit extends Model
{
    /** @use HasFactory<HabitFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'schedule' => 'daily',
        'weekdays' => '[]',
        'target' => 1,
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return BelongsTo<LifeArea, $this>
     */
    public function lifeArea(): BelongsTo
    {
        return $this->belongsTo(LifeArea::class);
    }

    /**
     * @return HasMany<HabitLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    /**
     * Whether the habit is expected on this local day. Flexible weekly habits can be done any day.
     */
    public function isScheduledOn(string $date): bool
    {
        if ($date < $this->starts_on->toDateString()) {
            return false;
        }

        return match ($this->schedule) {
            HabitSchedule::Daily, HabitSchedule::Weekly => true,
            HabitSchedule::Weekdays => in_array(CarbonImmutable::parse($date)->dayOfWeekIso, $this->weekdays, true),
        };
    }

    /**
     * A day counts as done when the logged value reaches the target.
     */
    public function isMet(?string $value): bool
    {
        return $value !== null && (float) $value >= (float) $this->target;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'schedule' => HabitSchedule::class,
            'weekdays' => 'array',
            'times_per_week' => 'integer',
            'target' => 'decimal:2',
            'tracks_reading' => 'boolean',
            'starts_on' => 'date:Y-m-d',
            'archived_at' => 'datetime',
        ];
    }
}
