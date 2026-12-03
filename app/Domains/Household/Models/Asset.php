<?php

namespace App\Domains\Household\Models;

use App\Domains\Documents\Models\Document;
use App\Domains\Household\Enums\AssetType;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Something the household owns and looks after: a home, vehicle, appliance or device.
 *
 * @property int $id
 * @property AssetType $type
 * @property string $name
 * @property string|null $brand
 * @property string|null $model
 * @property string|null $serial_number
 * @property string|null $location
 * @property Carbon|null $purchased_on
 * @property string|null $purchase_price
 * @property Carbon|null $warranty_expires_on
 * @property string|null $warranty_provider
 * @property string|null $license_plate
 * @property string|null $vin
 * @property Carbon|null $registration_expires_on
 * @property string|null $insurance_provider
 * @property Carbon|null $insurance_expires_on
 * @property int|null $current_mileage
 * @property Carbon|null $mileage_recorded_on
 * @property string|null $notes
 * @property Carbon|null $archived_at
 */
#[Fillable([
    'type', 'name', 'brand', 'model', 'serial_number', 'location', 'purchased_on', 'purchase_price',
    'warranty_expires_on', 'warranty_provider', 'license_plate', 'vin', 'registration_expires_on',
    'insurance_provider', 'insurance_expires_on', 'notes',
])]
#[UseFactory(AssetFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return HasMany<MaintenanceItem, $this>
     */
    public function maintenanceItems(): HasMany
    {
        return $this->hasMany(MaintenanceItem::class);
    }

    /**
     * @return HasMany<Document, $this>
     */
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    /**
     * @return HasMany<MileageReading, $this>
     */
    public function mileageReadings(): HasMany
    {
        return $this->hasMany(MileageReading::class);
    }

    /**
     * Keep the latest reading as the current mileage. An older or lower reading never winds it back.
     */
    public function recordMileage(int $mileage, string $recordedOn, ?int $userId = null, ?string $notes = null): MileageReading
    {
        $reading = $this->mileageReadings()->create([
            'mileage' => $mileage,
            'recorded_on' => $recordedOn,
            'notes' => $notes,
            'recorded_by' => $userId,
        ]);

        if ($this->current_mileage === null || $mileage >= $this->current_mileage) {
            $this->forceFill(['current_mileage' => $mileage, 'mileage_recorded_on' => $recordedOn])->save();
        }

        return $reading;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'purchased_on' => 'date:Y-m-d',
            'purchase_price' => 'decimal:2',
            'warranty_expires_on' => 'date:Y-m-d',
            'registration_expires_on' => 'date:Y-m-d',
            'insurance_expires_on' => 'date:Y-m-d',
            'current_mileage' => 'integer',
            'mileage_recorded_on' => 'date:Y-m-d',
            'archived_at' => 'datetime',
        ];
    }
}
