<?php

namespace App\Domains\Chores\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;

/**
 * A lasting cleaning preference the household gave the AI, such as "Litter boxes every
 * Friday". Every AI plan follows the household's rules.
 *
 * @property int $id
 * @property int $household_id
 * @property string $rule
 * @property int|null $created_by
 */
#[UsePolicy(HouseholdRecordPolicy::class)]
class ChoreRule extends Model
{
    use BelongsToHousehold;
}
