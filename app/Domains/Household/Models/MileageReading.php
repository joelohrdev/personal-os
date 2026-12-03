<?php

namespace App\Domains\Household\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $asset_id
 * @property Carbon $recorded_on
 * @property int $mileage
 * @property string|null $notes
 */
#[Fillable(['recorded_on', 'mileage', 'notes', 'recorded_by'])]
#[Table('asset_mileage_readings')]
class MileageReading extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['recorded_on' => 'date:Y-m-d', 'mileage' => 'integer'];
    }
}
