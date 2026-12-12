<?php

namespace App\Domains\Calendar\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What the household is having for dinner on one day. Every member can plan it.
 *
 * @property int $id
 * @property int $household_id
 * @property Carbon $served_on
 * @property string $title
 * @property string|null $notes
 */
#[Fillable(['title', 'notes'])]
class Dinner extends Model
{
    use BelongsToHousehold;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'served_on' => 'date:Y-m-d',
        ];
    }
}
