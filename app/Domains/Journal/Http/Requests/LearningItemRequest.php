<?php

namespace App\Domains\Journal\Http\Requests;

use App\Domains\Journal\Enums\LearningKind;
use App\Domains\Journal\Enums\LearningStatus;
use App\Domains\Journal\Models\LearningItem;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class LearningItemRequest extends NoteRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(LearningKind::class)],
            'status' => ['required', Rule::enum(LearningStatus::class)],
            'title' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'body' => ['nullable', 'string', 'max:50000'],
            ...$this->sharedRules(),
        ];
    }

    protected function routeKey(): string
    {
        return 'item';
    }

    protected function modelClass(): string
    {
        return LearningItem::class;
    }
}
