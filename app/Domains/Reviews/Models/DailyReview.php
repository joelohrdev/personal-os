<?php

namespace App\Domains\Reviews\Models;

use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Enums\ReviewType;
use App\Models\User;
use Database\Factories\DailyReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A private morning or evening reflection. Only its author can read it.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $local_date
 * @property ReviewType $type
 * @property ReviewStatus $status
 * @property int|null $mood
 * @property int|null $energy
 * @property int|null $stress
 * @property int|null $sleep_quality
 * @property string|null $sleep_hours
 * @property array<string, string> $answers
 * @property Carbon|null $completed_at
 */
#[Fillable(['user_id', 'local_date', 'type', 'mood', 'energy', 'stress', 'sleep_quality', 'sleep_hours'])]
#[UseFactory(DailyReviewFactory::class)]
class DailyReview extends Model
{
    /** @use HasFactory<DailyReviewFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'answers' => '{}',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'local_date' => 'date:Y-m-d',
            'type' => ReviewType::class,
            'status' => ReviewStatus::class,
            'mood' => 'integer',
            'energy' => 'integer',
            'sleep_quality' => 'integer',
            'sleep_hours' => 'decimal:1',
            'answers' => 'array',
            'completed_at' => 'datetime',
        ];
    }
}
