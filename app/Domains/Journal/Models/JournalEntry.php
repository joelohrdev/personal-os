<?php

namespace App\Domains\Journal\Models;

use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Journal\Enums\JournalEntryKind;
use App\Domains\Journal\Models\Concerns\HasNotes;
use App\Domains\Journal\Policies\PrivateNotePolicy;
use App\Domains\Journal\Support\Markdown;
use App\Models\User;
use Database\Factories\JournalEntryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A private journal entry or memory, written in Markdown.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $life_area_id
 * @property JournalEntryKind $kind
 * @property Carbon $local_date
 * @property string|null $title
 * @property string $body
 * @property list<string> $tags
 * @property-read string $body_html
 */
#[Fillable(['life_area_id', 'kind', 'local_date', 'title', 'body', 'tags'])]
#[UseFactory(JournalEntryFactory::class)]
#[UsePolicy(PrivateNotePolicy::class)]
class JournalEntry extends Model
{
    /** @use HasFactory<JournalEntryFactory> */
    use BelongsToHousehold, HasFactory, HasNotes;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'kind' => 'entry',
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
            'kind' => JournalEntryKind::class,
            'local_date' => 'date:Y-m-d',
            'tags' => 'array',
        ];
    }
}
