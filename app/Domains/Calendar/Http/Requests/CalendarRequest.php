<?php

namespace App\Domains\Calendar\Http\Requests;

use App\Domains\Calendar\Models\Calendar;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class CalendarRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $calendar = $this->route('calendar');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('calendars')
                ->where('household_id', $this->household()->id)
                ->ignore($calendar instanceof Calendar ? $calendar->id : null)],
            'color' => ['required', 'hex_color'],
            'timezone' => ['required', 'timezone:all'],
        ];
    }
}
