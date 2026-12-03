<?php

namespace App\Domains\Calendar\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A change to one occurrence of a recurring event, keyed by the occurrence's original local date.
 *
 * @property int $id
 * @property int $event_id
 * @property string $occurrence_key
 * @property bool $cancelled
 * @property array{title?: string, start_time?: string|null, end_time?: string|null, location?: string|null, notes?: string|null} $override_data
 */
#[Fillable(['occurrence_key', 'cancelled', 'override_data'])]
class EventException extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'cancelled' => false,
        'override_data' => '{}',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['cancelled' => 'boolean', 'override_data' => 'array'];
    }
}
