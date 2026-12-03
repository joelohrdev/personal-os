<?php

namespace App\Domains\Reminders\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Reminders\Enums\ReminderChannel;
use App\Domains\Reminders\Enums\ReminderStatus;
use App\Domains\Reminders\Policies\ReminderPolicy;
use App\Models\User;
use Database\Factories\ReminderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $recipient_user_id
 * @property string $subject_type
 * @property int $subject_id
 * @property string $title
 * @property Carbon $scheduled_at
 * @property ReminderChannel $channel
 * @property ReminderStatus $status
 * @property string|null $claim_token
 * @property Carbon|null $claimed_at
 * @property Carbon|null $sent_at
 * @property Carbon|null $read_at
 * @property string $deduplication_key
 */
#[Fillable(['household_id', 'recipient_user_id', 'subject_type', 'subject_id', 'title', 'scheduled_at', 'deduplication_key'])]
#[UseFactory(ReminderFactory::class)]
#[UsePolicy(ReminderPolicy::class)]
class Reminder extends Model
{
    /** @use HasFactory<ReminderFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'channel' => 'in_app',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function for(Builder $query, User $user): void
    {
        $query->where('recipient_user_id', $user->id);
    }

    /**
     * Delivered and not yet dismissed.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function unread(Builder $query): void
    {
        $query->where('status', ReminderStatus::Sent)->whereNull('read_at');
    }

    /**
     * @return array{id: int, title: string, status: string, scheduled_for: string, subject_type: string, subject_id: int, read: bool}
     */
    public function present(string $timezone): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status->value,
            'scheduled_for' => $this->scheduled_at->toImmutable()->setTimezone($timezone)->format('Y-m-d H:i'),
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'read' => $this->read_at !== null,
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'claimed_at' => 'datetime',
            'sent_at' => 'datetime',
            'read_at' => 'datetime',
            'channel' => ReminderChannel::class,
            'status' => ReminderStatus::class,
        ];
    }
}
