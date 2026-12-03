<?php

namespace App\Domains\Reviews\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Reviews\Enums\ReviewStatus;
use App\Domains\Reviews\Models\WeeklyReview;
use App\Domains\Tasks\Models\Task;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WeeklyReviewRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable', 'string', 'max:5000'],
            'priorities' => ['nullable', 'array', 'max:'.WeeklyReview::PRIORITY_LIMIT],
            'priorities.*.task_id' => ['required', 'integer', 'distinct', $this->inHousehold('tasks')],
            'priorities.*.scheduled_on' => ['nullable', 'date_format:Y-m-d'],
            'save_snapshot' => ['boolean'],
            'status' => ['required', Rule::enum(ReviewStatus::class)],
        ];
    }

    /**
     * Scheduling a priority changes a household task, which only people who manage tasks may do.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $schedules = $this->collect('priorities')->filter(fn (mixed $priority): bool => is_array($priority) && filled($priority['scheduled_on'] ?? null));

                if ($schedules->isNotEmpty() && $this->user()?->cannot('create', Task::class)) {
                    $validator->errors()->add('priorities', __('Only the household owner can schedule tasks.'));
                }
            },
        ];
    }

    public function status(): ReviewStatus
    {
        return ReviewStatus::from($this->string('status')->toString());
    }
}
