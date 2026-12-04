<?php

namespace App\Domains\Chores\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A room the household keeps clean, with what cleaning it involves and how often.
 *
 * @property int $id
 * @property int $household_id
 * @property string $name
 * @property string|null $tasks
 * @property int $times_per_week
 * @property int|null $minutes
 */
#[Fillable(['name', 'tasks', 'times_per_week', 'minutes'])]
#[UseFactory(RoomFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use BelongsToHousehold, HasFactory;

    /** Minutes assumed for a room without an estimate. */
    public const int DEFAULT_MINUTES = 20;

    /** What a chore in this room is, when nobody wrote it down. */
    public function taskLabel(): string
    {
        return $this->tasks !== null && trim($this->tasks) !== '' ? trim($this->tasks) : 'Tidy and clean';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'times_per_week' => 'integer',
            'minutes' => 'integer',
        ];
    }
}
