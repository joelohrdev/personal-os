<?php

namespace App\Domains\Reading\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Time spent reading a book on one day.
 *
 * @property int $id
 * @property int $book_id
 * @property Carbon $read_on
 * @property int $minutes
 */
#[Fillable(['read_on', 'minutes'])]
class ReadingSession extends Model
{
    /**
     * @return BelongsTo<Book, $this>
     */
    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['read_on' => 'date:Y-m-d', 'minutes' => 'integer'];
    }
}
