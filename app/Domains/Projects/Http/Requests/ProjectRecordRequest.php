<?php

namespace App\Domains\Projects\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Milestones and resources; the route name says which.
 */
class ProjectRecordRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return match ($this->route()?->getName()) {
            'projects.milestones.store' => [
                'title' => ['required', 'string', 'max:255'],
                'due_on' => ['nullable', 'date_format:Y-m-d'],
            ],
            'projects.milestones.update' => ['completed' => ['required', 'boolean']],
            'projects.resources.store' => [
                'title' => ['required', 'string', 'max:255'],
                'url' => ['nullable', 'url:http,https', 'max:2000'],
                'notes' => ['nullable', 'string', 'max:2000'],
            ],
            default => [],
        };
    }
}
