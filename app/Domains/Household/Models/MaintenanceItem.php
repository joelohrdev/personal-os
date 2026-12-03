<?php

namespace App\Domains\Household\Models;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Database\Factories\MaintenanceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Recurring upkeep for an asset. It comes due by date, by mileage, or by whichever comes first.
 *
 * @property int $id
 * @property int $asset_id
 * @property string $title
 * @property string|null $recurrence_rule
 * @property RecurrenceMode $mode
 * @property Carbon|null $starts_on
 * @property Carbon|null $due_on
 * @property int|null $mileage_interval
 * @property int|null $due_mileage
 * @property string|null $provider
 * @property string|null $notes
 * @property-read Asset $asset
 */
#[Fillable(['asset_id', 'title', 'recurrence_rule', 'mode', 'starts_on', 'due_on', 'mileage_interval', 'due_mileage', 'provider', 'notes'])]
#[UseFactory(MaintenanceItemFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class MaintenanceItem extends Model
{
    /** @use HasFactory<MaintenanceItemFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return HasMany<MaintenanceLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class);
    }

    public function rule(): ?RecurrenceRule
    {
        return $this->recurrence_rule === null ? null : RecurrenceRule::parse($this->recurrence_rule);
    }

    /**
     * The next due date after the occurrence due on $currentDue was done on $completedOn.
     * Null when the item has no date schedule.
     */
    public function nextDueAfter(string $currentDue, string $completedOn): ?string
    {
        $rule = $this->rule();

        if ($rule === null) {
            return null;
        }

        return match ($this->mode) {
            RecurrenceMode::Fixed => $rule->nextAfter(($this->starts_on ?? $this->due_on)?->toDateString() ?? $currentDue, max($currentDue, $completedOn)),
            RecurrenceMode::AfterCompletion => $rule->oneIntervalAfter($completedOn),
        };
    }

    /**
     * Items due by the date, or whose asset has already reached the due mileage.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function dueBy(Builder $query, string $date): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('due_on', '<=', $date)
            ->orWhereHas('asset', fn (Builder $asset) => $asset->whereColumn('assets.current_mileage', '>=', 'maintenance_items.due_mileage')));
    }

    public function isScheduled(): bool
    {
        return $this->due_on !== null || $this->due_mileage !== null;
    }

    /**
     * Due when the date has come or the asset has reached the mileage, whichever is first.
     */
    public function isDue(string $today, ?int $currentMileage): bool
    {
        return ($this->due_on !== null && $this->due_on->toDateString() <= $today)
            || ($this->due_mileage !== null && $currentMileage !== null && $currentMileage >= $this->due_mileage);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => RecurrenceMode::class,
            'starts_on' => 'date:Y-m-d',
            'mileage_interval' => 'integer',
            'due_mileage' => 'integer',
            'due_on' => 'date:Y-m-d',
        ];
    }
}
