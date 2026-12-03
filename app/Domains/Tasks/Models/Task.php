<?php

namespace App\Domains\Tasks\Models;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Goals\Models\Goal;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use App\Domains\Projects\Models\Project;
use App\Domains\Tasks\Enums\TaskPriority;
use App\Domains\Tasks\Enums\TaskStatus;
use Database\Factories\TaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $creator_id
 * @property int|null $assignee_family_member_id
 * @property int|null $parent_id
 * @property int|null $event_id
 * @property int|null $life_area_id
 * @property int|null $goal_id
 * @property int|null $project_id
 * @property string $title
 * @property string|null $description
 * @property TaskStatus $status
 * @property TaskPriority $priority
 * @property Carbon|null $due_on
 * @property Carbon|null $scheduled_on
 * @property int|null $estimated_minutes
 * @property Carbon|null $completed_at
 * @property Carbon|null $archived_at
 * @property-read Collection<int, Tag> $tags
 * @property-read Goal|null $goal
 * @property-read Project|null $project
 */
#[Fillable(['assignee_family_member_id', 'parent_id', 'event_id', 'life_area_id', 'goal_id', 'project_id', 'title', 'description', 'status', 'priority', 'due_on', 'scheduled_on', 'estimated_minutes'])]
#[UseFactory(TaskFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class Task extends Model
{
    /** @use HasFactory<TaskFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'inbox',
        'priority' => 'normal',
    ];

    /**
     * @return BelongsTo<FamilyMember, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class, 'assignee_family_member_id');
    }

    /**
     * @return BelongsTo<CalendarEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class, 'event_id');
    }

    /**
     * @return BelongsTo<Task, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Task, $this>
     */
    public function subtasks(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<TaskCompletion, $this>
     */
    public function completions(): HasMany
    {
        return $this->hasMany(TaskCompletion::class);
    }

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * @return HasOne<TaskRecurrence, $this>
     */
    public function recurrence(): HasOne
    {
        return $this->hasOne(TaskRecurrence::class);
    }

    /**
     * Tasks that must be finished before this one.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function dependencies(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'task_id', 'depends_on_task_id')->withTimestamps();
    }

    /**
     * @return BelongsToMany<Task, $this>
     */
    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'task_dependencies', 'depends_on_task_id', 'task_id')->withTimestamps();
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('status', TaskStatus::open())->whereNull('archived_at');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TaskStatus::class,
            'priority' => TaskPriority::class,
            'due_on' => 'date:Y-m-d',
            'scheduled_on' => 'date:Y-m-d',
            'estimated_minutes' => 'integer',
            'completed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }
}
