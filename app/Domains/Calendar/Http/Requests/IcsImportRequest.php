<?php

namespace App\Domains\Calendar\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class IcsImportRequest extends FormRequest
{
    /**
     * Check access before validating, so another household's calendar answers 404 rather than errors.
     */
    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('calendar'));

        return true;
    }

    /**
     * The file's contents are parsed as untrusted text, so its extension and size are what matter here.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->routeIs('calendars.import.store')
            ? ['file' => ['required', 'file', 'max:1024', 'extensions:ics']]
            : ['uids' => ['required', 'array', 'min:1'], 'uids.*' => ['string', 'max:255']];
    }
}
