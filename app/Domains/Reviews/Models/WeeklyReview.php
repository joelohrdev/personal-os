<?php

namespace App\Domains\Reviews\Models;

use App\Domains\Reviews\Enums\ReviewStatus;
use App\Models\User;
use Database\Factories\WeeklyReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A private weekly reflection and plan for the week starting on a Monday. Only its author can read it.
 *
 * @property int $id
 * @property int $user_id
 * @property Carbon $week_start
 * @property ReviewStatus $status
 * @property array<string, string> $answers
 * @property list<int> $priorities
 * @property array<string, mixed>|null $summary
 * @property Carbon|null $summary_saved_at
 * @property Carbon|null $completed_at
 */
#[Fillable(['user_id', 'week_start'])]
#[UseFactory(WeeklyReviewFactory::class)]
class WeeklyReview extends Model
{
    /** @use HasFactory<WeeklyReviewFactory> */
    use HasFactory;

    public const int PRIORITY_LIMIT = 5;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'draft',
        'answers' => '{}',
        'priorities' => '[]',
    ];

    /**
     * Written questions, keyed by the name stored in the answers.
     *
     * @return array<string, string>
     */
    public static function questions(): array
    {
        return [
            'wins' => 'What went well this week?',
            'struggles' => 'What did not go well, and why?',
            'learned' => 'What did I learn?',
            'family' => 'How is my family doing? Does anyone need more of me next week?',
            'let_go' => 'What can I drop, delegate or postpone?',
            'focus' => 'What matters most next week?',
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
            'week_start' => 'date:Y-m-d',
            'status' => ReviewStatus::class,
            'answers' => 'array',
            'priorities' => 'array',
            'summary' => 'array',
            'summary_saved_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }
}
