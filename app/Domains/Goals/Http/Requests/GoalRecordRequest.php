<?php

namespace App\Domains\Goals\Http\Requests;

use App\Domains\Goals\Enums\GoalStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Progress updates, milestones and life areas; the route name says which.
 */
class GoalRecordRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->route()?->getName()) {
            'goals.updates.store' => [
                'value' => ['nullable', 'numeric', 'between:-999999999999,999999999999'],
                'progress' => ['nullable', 'integer', 'between:0,100'],
                'status' => ['nullable', Rule::enum(GoalStatus::class)],
                'note' => ['nullable', 'string', 'max:5000', 'required_without_all:value,progress,status'],
            ],
            'goals.milestones.store' => [
                'title' => ['required', 'string', 'max:255'],
                'due_on' => ['nullable', 'date_format:Y-m-d'],
            ],
            'goals.milestones.update' => [
                'completed' => ['required', 'boolean'],
            ],
            'life-areas.store', 'life-areas.update' => [
                'name' => ['required', 'string', 'max:100', Rule::unique('life_areas')->where('household_id', $this->user()?->currentHousehold()?->id)->ignore($this->route('lifeArea'))],
                'color' => ['required', 'hex_color'],
                'archived' => ['sometimes', 'boolean'],
            ],
            default => [],
        };
    }
}
