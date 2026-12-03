<?php

namespace App\Domains\Projects\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Projects\Enums\ProjectStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class ProjectRequest extends HouseholdFormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->routeIs('projects.status')) {
            return ['status' => ['required', Rule::enum(ProjectStatus::class)]];
        }

        return [
            'title' => ['required', 'string', 'max:255'],
            'objective' => ['nullable', 'string', 'max:5000'],
            'notes' => ['nullable', 'string', 'max:20000'],
            'status' => ['sometimes', Rule::enum(ProjectStatus::class)],
            'target_on' => ['nullable', 'date_format:Y-m-d'],
            'life_area_id' => ['nullable', 'integer', $this->inHousehold('life_areas')],
            'goal_id' => ['nullable', 'integer', $this->inHousehold('goals')],
        ];
    }
}
