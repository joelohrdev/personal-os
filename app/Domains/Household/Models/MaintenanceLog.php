<?php

namespace App\Domains\Household\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $maintenance_item_id
 * @property string $occurrence_key
 * @property Carbon $completed_on
 * @property int|null $completed_by
 * @property string|null $cost
 * @property string|null $provider
 * @property int|null $mileage
 * @property string|null $notes
 */
#[Fillable(['occurrence_key', 'completed_on', 'completed_by', 'cost', 'provider', 'mileage', 'notes'])]
class MaintenanceLog extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['completed_on' => 'date:Y-m-d', 'cost' => 'decimal:2', 'mileage' => 'integer'];
    }
}
