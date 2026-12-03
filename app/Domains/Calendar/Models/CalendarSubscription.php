<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A read-only feed that keeps one calendar in step with an external provider.
 *
 * @property int $id
 * @property int $calendar_id
 * @property int|null $created_by
 * @property string $provider
 * @property string $url
 * @property string|null $etag
 * @property string|null $last_modified
 * @property string|null $content_hash
 * @property Carbon|null $last_synced_at
 * @property string|null $last_error
 * @property int $error_count
 * @property Carbon|null $paused_at
 * @property-read Calendar $calendar
 */
#[Fillable(['url'])]
#[UsePolicy(HouseholdRecordPolicy::class)]
class CalendarSubscription extends Model
{
    use BelongsToHousehold;

    /** Failed syncs in a row before a subscription is paused. */
    public const int MAX_ERRORS = 5;

    /**
     * @var list<string>
     */
    protected $hidden = ['url', 'etag', 'last_modified', 'content_hash'];

    /**
     * @return BelongsTo<Calendar, $this>
     */
    public function calendar(): BelongsTo
    {
        return $this->belongsTo(Calendar::class);
    }

    /**
     * @return HasMany<CalendarEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(CalendarEvent::class, 'subscription_id');
    }

    /**
     * The feed host, safe to show (the full URL may contain a private token).
     */
    public function host(): string
    {
        return (string) parse_url($this->url, PHP_URL_HOST);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'url' => 'encrypted',
            'last_synced_at' => 'datetime',
            'paused_at' => 'datetime',
        ];
    }
}
