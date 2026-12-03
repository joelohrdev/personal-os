<?php

namespace App\Domains\Intelligence\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Intelligence\Enums\ProposalKind;
use App\Domains\Intelligence\Enums\ProposalStatus;
use App\Domains\Intelligence\Policies\AiProposalPolicy;
use App\Models\User;
use Database\Factories\AiProposalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * A change an AI suggested. It does nothing until the person who asked for it approves it.
 *
 * @property int $id
 * @property int $user_id
 * @property ProposalKind $kind
 * @property array<string, mixed> $payload
 * @property string $summary
 * @property ProposalStatus $status
 * @property Carbon|null $decided_at
 * @property Carbon|null $executed_at
 * @property string|null $result_type
 * @property int|null $result_id
 * @property string|null $error
 * @property Carbon|null $created_at
 */
#[Fillable(['kind', 'payload', 'summary'])]
#[UseFactory(AiProposalFactory::class)]
#[UsePolicy(AiProposalPolicy::class)]
class AiProposal extends Model
{
    /** @use HasFactory<AiProposalFactory> */
    use BelongsToHousehold, HasFactory;

    /** Days a proposal waits for a decision before it can no longer be approved. */
    public const int EXPIRES_AFTER_DAYS = 7;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function result(): MorphTo
    {
        return $this->morphTo();
    }

    public function isExpired(): bool
    {
        return $this->created_at !== null && $this->created_at->lt(now()->subDays(self::EXPIRES_AFTER_DAYS));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => ProposalKind::class,
            'status' => ProposalStatus::class,
            'payload' => 'array',
            'decided_at' => 'datetime',
            'executed_at' => 'datetime',
        ];
    }
}
