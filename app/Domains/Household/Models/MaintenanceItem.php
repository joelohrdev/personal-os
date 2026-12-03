<?php

namespace App\Domains\Household\Models;

use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Tasks\Enums\RecurrenceMode;
use Database\Factories\MaintenanceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Recurring upkeep for an asset. The schedule is data, editable by the owner.
 *
 * @property int $id
 * @property int $asset_id
 * @property string $title
 * @property string $recurrence_rule
 * @property RecurrenceMode $mode
 * @property Carbon $starts_on
 * @property Carbon|null $due_on
 * @property string|null $provider
 * @property string|null $notes
 * @property-read Asset $asset
 */
#[Fillable(['asset_id', 'title', 'recurrence_rule', 'mode', 'starts_on', 'due_on', 'provider', 'notes'])]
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

    public function rule(): RecurrenceRule
    {
        return RecurrenceRule::parse($this->recurrence_rule);
    }

    /**
     * The next due date after the occurrence due on $currentDue was done on $completedOn.
     */
    public function nextDueAfter(string $currentDue, string $completedOn): ?string
    {
        return match ($this->mode) {
            RecurrenceMode::Fixed => $this->rule()->nextAfter($this->starts_on->toDateString(), max($currentDue, $completedOn)),
            RecurrenceMode::AfterCompletion => $this->rule()->oneIntervalAfter($completedOn),
        };
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => RecurrenceMode::class,
            'starts_on' => 'date:Y-m-d',
            'due_on' => 'date:Y-m-d',
        ];
    }
}
