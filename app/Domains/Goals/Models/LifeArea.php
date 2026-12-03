<?php

namespace App\Domains\Goals\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A lasting area of responsibility, such as health or finances.
 *
 * @property int $id
 * @property string $name
 * @property string $color
 * @property int $position
 * @property Carbon|null $archived_at
 */
#[Fillable(['name', 'color', 'position'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class LifeArea extends Model
{
    use BelongsToHousehold;

    /**
     * The areas every household starts with.
     *
     * @var list<array{name: string, color: string}>
     */
    public const array DEFAULTS = [
        ['name' => 'Family and relationships', 'color' => '#e11d48'],
        ['name' => 'Health and fitness', 'color' => '#16a34a'],
        ['name' => 'Personal finances', 'color' => '#ca8a04'],
        ['name' => 'Career', 'color' => '#2563eb'],
        ['name' => 'Home and vehicles', 'color' => '#9333ea'],
        ['name' => 'Learning', 'color' => '#0891b2'],
        ['name' => 'Hobbies and interests', 'color' => '#ea580c'],
        ['name' => 'Digital life and privacy', 'color' => '#475569'],
    ];

    /**
     * @return HasMany<Goal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }
}
