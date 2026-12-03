<?php

namespace App\Domains\Journal\Http\Requests;

use App\Domains\Journal\Enums\JournalEntryKind;
use App\Domains\Journal\Models\JournalEntry;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class JournalEntryRequest extends NoteRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(JournalEntryKind::class)],
            'local_date' => ['required', 'date_format:Y-m-d'],
            'title' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:50000'],
            ...$this->sharedRules(),
        ];
    }

    protected function routeKey(): string
    {
        return 'entry';
    }

    protected function modelClass(): string
    {
        return JournalEntry::class;
    }
}
