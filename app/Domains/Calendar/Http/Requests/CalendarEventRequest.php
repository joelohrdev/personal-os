<?php

namespace App\Domains\Calendar\Http\Requests;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Validator;

class CalendarEventRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'calendar_id' => ['required', 'integer', $this->inHousehold('calendars')],
            'all_day' => ['required', 'boolean'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['exclude_if:all_day,true,1', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:all_day,true,1', 'required', 'date_format:H:i'],
            'timezone' => ['required', 'timezone:all'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'family_member_ids' => ['nullable', 'array', 'max:50'],
            'family_member_ids.*' => ['integer', 'distinct', $this->inHousehold('family_members')],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $details = $this->details();

            if ($details->endsAt()?->lessThan($details->startsAt())) {
                $validator->errors()->add('end_time', __('The event cannot end before it starts.'));
            }
        }];
    }

    public function details(): EventDetails
    {
        $allDay = $this->boolean('all_day');

        return new EventDetails(
            calendarId: $this->integer('calendar_id'),
            title: $this->string('title')->toString(),
            allDay: $allDay,
            startDate: $this->string('start_date')->toString(),
            endDate: $this->string('end_date')->toString(),
            startTime: $allDay ? null : $this->string('start_time')->toString(),
            endTime: $allDay ? null : $this->string('end_time')->toString(),
            timezone: $this->string('timezone')->toString(),
            location: $this->input('location'),
            notes: $this->input('notes'),
            familyMemberIds: array_values(array_map(intval(...), $this->array('family_member_ids'))),
        );
    }
}
