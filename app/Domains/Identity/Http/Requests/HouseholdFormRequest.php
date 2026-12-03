<?php

namespace App\Domains\Identity\Http\Requests;

use App\Domains\Identity\Models\Household;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Base request for household records. Controllers authorize through policies.
 */
abstract class HouseholdFormRequest extends FormRequest
{
    private ?Household $resolvedHousehold = null;

    public function household(): Household
    {
        return $this->resolvedHousehold ??= $this->user()->currentHousehold() ?? abort(404);
    }

    /**
     * A foreign ID is only valid when it belongs to the user's own household.
     */
    protected function inHousehold(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('household_id', $this->household()->id);
    }
}
