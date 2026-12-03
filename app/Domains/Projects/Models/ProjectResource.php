<?php

namespace App\Domains\Projects\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A link or reference kept with a project.
 *
 * @property int $id
 * @property int $project_id
 * @property string $title
 * @property string|null $url
 * @property string|null $notes
 * @property-read Project $project
 */
#[Fillable(['title', 'url', 'notes'])]
class ProjectResource extends Model
{
    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
