<?php

namespace App\Domains\Reviews\Models;

use App\Domains\Reviews\Enums\ReviewStatus;
use App\Models\User;
use Database\Factories\MonthlyReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A private look back at one calendar month. Only its author can read it.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $month_start
 * @property ReviewStatus $status
 * @property array<string, string> $answers
 * @property array<string, mixed>|null $summary
 * @property Carbon|null $summary_saved_at
 * @property Carbon|null $completed_at
 */
#[Fillable(['user_id', 'month_start'])]
#[UseFactory(MonthlyReviewFactory::class)]
class MonthlyReview extends Model
{
    /** @use HasFactory<MonthlyReviewFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'answers' => '{}',
    ];

    /**
     * Written questions, keyed by the name stored in the answers.
     *
     * @return array<string, string>
     */
    public static function questions(): array
    {
        return [
            'highlights' => 'What were the highlights of the month?',
            'patterns' => 'What patterns do I notice in the numbers?',
            'struggles' => 'What kept getting in the way?',
            'relationships' => 'How are my relationships and family?',
            'change' => 'What one thing will I change next month?',
            'focus' => 'What matters most next month?',
        ];
    }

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
            'month_start' => 'date:Y-m-d',
            'status' => ReviewStatus::class,
            'answers' => 'array',
            'summary' => 'array',
            'summary_saved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
