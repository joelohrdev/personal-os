<?php

namespace App\Domains\Goals\Http\Requests;

use App\Domains\Goals\Enums\GoalLevel;
use App\Domains\Goals\Enums\GoalStatus;
use App\Domains\Goals\Enums\ProgressMode;
use App\Domains\Goals\Models\Goal;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class GoalRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'level' => ['required', Rule::enum(GoalLevel::class), $this->levelKeepsChildren(...)],
            'parent_id' => ['nullable', 'integer', $this->inHousehold('goals'), $this->validParent(...)],
            'life_area_id' => ['nullable', 'integer', $this->inHousehold('life_areas')],
            'status' => ['sometimes', Rule::enum(GoalStatus::class)],
            'progress_mode' => ['required', Rule::enum(ProgressMode::class)],
            'start_on' => ['nullable', 'date_format:Y-m-d'],
            'due_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_on'],
            'start_value' => ['nullable', 'numeric', 'between:-999999999999,999999999999'],
            'target_value' => ['nullable', 'required_if:progress_mode,metric', 'numeric', 'between:-999999999999,999999999999'],
            'unit' => ['nullable', 'string', 'max:32'],
        ];
    }

    /**
     * Annual goals sit under a life vision and 90-day objectives under an annual goal.
     */
    private function validParent(string $attribute, mixed $value, Closure $fail): void
    {
        $parent = Goal::query()->forHousehold($this->household())->whereKey($value)->first();
        $level = GoalLevel::tryFrom($this->string('level')->toString());

        if ($parent !== null && $parent->level !== $level?->parentLevel()) {
            $fail($level?->parentLevel() === null
                ? __('A life vision sits at the top and has no parent.')
                : __('A :level belongs under a :parent.', ['level' => strtolower($level->label()), 'parent' => strtolower($level->parentLevel()->label())]));
        }
    }

    private function levelKeepsChildren(string $attribute, mixed $value, Closure $fail): void
    {
        $goal = $this->route('goal');

        if ($goal instanceof Goal && $goal->level->value !== $value && $goal->children()->exists()) {
            $fail(__('Move the goals below this one before changing its level.'));
        }
    }
}
