<?php

namespace App\Domains\Journal\Models;

use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Journal\Enums\LearningKind;
use App\Domains\Journal\Enums\LearningStatus;
use App\Domains\Journal\Models\Concerns\HasNotes;
use App\Domains\Journal\Policies\PrivateNotePolicy;
use App\Domains\Journal\Support\Markdown;
use App\Models\User;
use Database\Factories\LearningItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Something to learn from or already learned: a note, bookmark, book, course, video or article.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $life_area_id
 * @property LearningKind $kind
 * @property LearningStatus $status
 * @property string $title
 * @property string|null $url
 * @property string|null $body
 * @property list<string> $tags
 * @property Carbon|null $finished_at
 * @property-read string $body_html
 */
#[Fillable(['life_area_id', 'kind', 'status', 'title', 'url', 'body', 'tags'])]
#[UseFactory(LearningItemFactory::class)]
#[UsePolicy(PrivateNotePolicy::class)]
class LearningItem extends Model
{
    /** @use HasFactory<LearningItemFactory> */
    use BelongsToHousehold, HasFactory, HasNotes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kind' => 'note',
        'status' => 'to_explore',
        'tags' => '[]',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<LifeArea, $this>
     */
    public function lifeArea(): BelongsTo
    {
        return $this->belongsTo(LifeArea::class);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function bodyHtml(): Attribute
    {
        return Attribute::get(fn (): string => Markdown::toHtml($this->body));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => LearningKind::class,
            'status' => LearningStatus::class,
            'tags' => 'array',
            'finished_at' => 'datetime',
        ];
    }
}
