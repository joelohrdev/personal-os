<?php

namespace App\Domains\Household\Models;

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

/**
 * @property int $id
 * @property AssetType $type
 * @property string $name
 * @property string|null $notes
 */
#[Fillable(['type', 'name', 'notes'])]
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['type' => AssetType::class];
    }
}
