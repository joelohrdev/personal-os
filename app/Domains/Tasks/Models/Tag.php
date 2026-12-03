<?php

namespace App\Domains\Tasks\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 */
#[Fillable(['household_id', 'name'])]
class Tag extends Model
{
    use BelongsToHousehold;
}
