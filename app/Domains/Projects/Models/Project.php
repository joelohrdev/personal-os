<?php

namespace App\Domains\Projects\Models;

use App\Domains\Goals\Models\Goal;
use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Projects\Enums\ProjectStatus;
use App\Domains\Tasks\Models\Task;
use Database\Factories\ProjectFactory;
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
 * @property int|null $goal_id
 * @property string $title
 * @property string|null $objective
 * @property string|null $notes
 * @property ProjectStatus $status
 * @property Carbon|null $target_on
 * @property Carbon|null $completed_at
 * @property-read Goal|null $goal
 * @property-read LifeArea|null $lifeArea
 */
#[Fillable(['life_area_id', 'goal_id', 'title', 'objective', 'notes', 'status', 'target_on'])]
#[UseFactory(ProjectFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'planned'];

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
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    /**
     * @return HasMany<ProjectMilestone, $this>
     */
    public function milestones(): HasMany
    {
        return $this->hasMany(ProjectMilestone::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<ProjectResource, $this>
     */
    public function resources(): HasMany
    {
        return $this->hasMany(ProjectResource::class);
    }

    /**
     * @return HasMany<ProjectActivity, $this>
     */
    public function activities(): HasMany
    {
        return $this->hasMany(ProjectActivity::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProjectStatus::class,
            'target_on' => 'date:Y-m-d',
            'completed_at' => 'datetime',
        ];
    }
}
