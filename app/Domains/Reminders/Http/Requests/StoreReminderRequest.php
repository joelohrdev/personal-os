<?php

namespace App\Domains\Reminders\Http\Requests;

use App\Domains\Calendar\Models\CalendarEvent;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Tasks\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreReminderRequest extends HouseholdFormRequest
{
    /**
     * Records a reminder may point at.
     *
     * @var array<string, class-string<Task|CalendarEvent>>
     */
    private const array SUBJECTS = ['task' => Task::class, 'event' => CalendarEvent::class];

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subject_type' => ['required', Rule::in(array_keys(self::SUBJECTS))],
            'subject_id' => ['required', 'integer'],
            'remind_at' => ['required', 'date_format:Y-m-d\TH:i'],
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

            if ($this->subject() === null) {
                $validator->errors()->add('subject_id', __('That item does not exist.'));
            } elseif ($this->remindAt()->isPast()) {
                $validator->errors()->add('remind_at', __('Choose a time in the future.'));
            }
        }];
    }

    public function subject(): Task|CalendarEvent|null
    {
        $class = self::SUBJECTS[$this->string('subject_type')->toString()];

        return $class::query()->forHousehold($this->household())->whereKey($this->integer('subject_id'))->first();
    }

    public function remindAt(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d\TH:i', $this->string('remind_at')->toString(), $this->user()->displayTimezone())
            ?? CarbonImmutable::now();
    }

    public function subjectTitle(Model $subject): string
    {
        return (string) $subject->getAttribute('title');
    }
}
