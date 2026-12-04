<?php

namespace App\Domains\Reading\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Reading\Enums\BookStatus;
use App\Domains\Reading\Policies\BookPolicy;
use App\Models\User;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A book someone is reading, wants to read or has finished. Books are private to their reader.
 *
 * @property int $id
 * @property int $user_id
 * @property string $title
 * @property string|null $author
 * @property string|null $cover_url
 * @property BookStatus $status
 * @property Carbon|null $finished_on
 */
#[Fillable(['title', 'author', 'cover_url', 'status'])]
#[UseFactory(BookFactory::class)]
#[UsePolicy(BookPolicy::class)]
class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['status' => 'reading'];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ReadingSession, $this>
     */
    public function sessions(): HasMany
    {
        return $this->hasMany(ReadingSession::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => BookStatus::class, 'finished_on' => 'date:Y-m-d'];
    }
}
