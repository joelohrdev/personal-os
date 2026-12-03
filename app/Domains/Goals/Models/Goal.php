<?php

namespace App\Domains\Goals\Models;

use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Tasks\Models\Task;
use Database\Factories\GoalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $life_area_id
 * @property int|null $parent_id
 * @property GoalLevel $level
 * @property string $title
 * @property string|null $description
 * @property GoalStatus $status
 * @property ProgressMode $progress_mode
 * @property Carbon|null $start_on
 * @property Carbon|null $due_on
 * @property string|null $start_value
 * @property string|null $target_value
 * @property string|null $current_value
 * @property string|null $unit
 * @property int|null $progress
 * @property-read LifeArea|null $lifeArea
 * @property-read Goal|null $parent
 */
#[Fillable(['life_area_id', 'parent_id', 'level', 'title', 'description', 'status', 'progress_mode', 'start_on', 'due_on', 'start_value', 'target_value', 'unit'])]
#[UseFactory(GoalFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Goal extends Model
{
    /** @use HasFactory<GoalFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'active',
        'progress_mode' => 'manual',
    ];

    /**
     * @return BelongsTo<LifeArea, $this>
     */
    public function lifeArea(): BelongsTo
    {
        return $this->belongsTo(LifeArea::class);
    }

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Goal::class, 'parent_id');
    }

    /**
     * @return HasMany<Goal, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(Goal::class, 'parent_id');
    }

    /**
     * @return HasMany<GoalMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(GoalMilestone::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<GoalUpdate, $this>
     */
    public function updates(): HasMany
    {
        return $this->hasMany(GoalUpdate::class);
    }

    /**
     * Daily actions that move this goal forward.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => GoalLevel::class,
            'status' => GoalStatus::class,
            'progress_mode' => ProgressMode::class,
            'start_on' => 'date:Y-m-d',
            'due_on' => 'date:Y-m-d',
            'start_value' => 'decimal:2',
            'target_value' => 'decimal:2',
            'current_value' => 'decimal:2',
            'progress' => 'integer',
        ];
    }
}
