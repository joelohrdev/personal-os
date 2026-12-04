<?php

namespace App\Domains\Habits\Http\Requests;

use App\Domains\Habits\Enums\HabitSchedule;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class HabitRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'schedule' => ['required', Rule::enum(HabitSchedule::class)],
            'weekdays' => ['exclude_unless:schedule,weekdays', 'required', 'array', 'min:1'],
            'weekdays.*' => ['integer', 'between:1,7', 'distinct'],
            'times_per_week' => ['exclude_unless:schedule,weekly', 'required', 'integer', 'between:1,7'],
            'target' => ['required', 'numeric', 'min:0.01', 'max:99999'],
            'unit' => ['nullable', 'string', 'max:32'],
            'tracks_reading' => ['sometimes', 'boolean'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'life_area_id' => ['nullable', 'integer', $this->inHousehold('life_areas')],
            'goal_id' => ['nullable', 'integer', $this->inHousehold('goals')],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function habitAttributes(): array
    {
        $schedule = HabitSchedule::from($this->string('schedule')->toString());
        $weekdays = $this->collect('weekdays')->map(fn (mixed $day): int => (int) $day)->sort()->values()->all();

        return [
            ...$this->safe()->except('weekdays', 'times_per_week'),
            'weekdays' => $schedule === HabitSchedule::Weekdays ? $weekdays : [],
            'times_per_week' => $schedule === HabitSchedule::Weekly ? $this->integer('times_per_week') : null,
            ...($this->boolean('tracks_reading') ? ['tracks_reading' => true, 'unit' => 'minutes'] : ['tracks_reading' => false]),
        ];
    }
}
