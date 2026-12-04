<?php

namespace App\Domains\Calendar\Http\Requests;

use App\Domains\Calendar\Data\EventDetails;
use App\Domains\Calendar\Data\RecurrenceRule;
use App\Domains\Calendar\Enums\EventCategory;
use App\Domains\Calendar\Enums\RecurrenceFrequency;
use App\Domains\Calendar\Models\CalendarSubscription;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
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
            'calendar_id' => ['required', 'integer', $this->inHousehold('calendars'), Rule::notIn(CalendarSubscription::query()->pluck('calendar_id'))],
            'all_day' => ['required', 'boolean'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'start_time' => ['exclude_if:all_day,true,1', 'required', 'date_format:H:i'],
            'end_time' => ['exclude_if:all_day,true,1', 'required', 'date_format:H:i'],
            'timezone' => ['required', 'timezone:all'],
            'location' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'category' => ['nullable', Rule::enum(EventCategory::class)],
            'color' => ['nullable', 'hex_color'],
            'family_member_ids' => ['nullable', 'array', 'max:50'],
            'family_member_ids.*' => ['integer', 'distinct', $this->inHousehold('family_members')],
            'repeat' => ['nullable', Rule::enum(RecurrenceFrequency::class)],
            'repeat_interval' => ['exclude_without:repeat', 'nullable', 'integer', 'between:1,99'],
            'repeat_weekdays' => ['exclude_unless:repeat,WEEKLY', 'nullable', 'array'],
            'repeat_weekdays.*' => ['integer', 'between:1,7'],
            'repeat_until' => ['exclude_without:repeat', 'nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'repeat_count' => ['exclude_without:repeat', 'nullable', 'integer', 'between:1,999'],
            'scope' => ['nullable', 'in:this,all'],
            'occurrence' => ['required_if:scope,this', 'nullable', 'date_format:Y-m-d'],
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

            if ($this->editsOneOccurrence() && $details->startDate !== $this->input('occurrence')) {
                $validator->errors()->add('start_date', __('To move this occurrence to another day, cancel it and add a separate event.'));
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
            recurrence: $this->filled('repeat') ? new RecurrenceRule(
                frequency: RecurrenceFrequency::from($this->string('repeat')->toString()),
                interval: max(1, $this->integer('repeat_interval', 1)),
                weekdays: array_values(array_unique(array_map(intval(...), $this->array('repeat_weekdays')))),
                until: $this->filled('repeat_until') ? $this->string('repeat_until')->toString() : null,
                count: $this->filled('repeat_count') ? $this->integer('repeat_count') : null,
            ) : null,
            category: EventCategory::tryFrom($this->string('category')->toString()) ?? EventCategory::General,
            color: $this->filled('color') ? strtolower($this->string('color')->toString()) : null,
        );
    }

    public function editsOneOccurrence(): bool
    {
        return $this->input('scope') === 'this';
    }
}
