<?php

namespace App\Domains\Household\Http\Requests;

use App\Domains\Household\Enums\AssetDocumentKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssetDocumentRequest extends FormRequest
{
    public const int MAX_KILOBYTES = 10240;

    public function authorize(): bool
    {
        Gate::authorize('update', $this->route('asset'));

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::enum(AssetDocumentKind::class)],
            'file' => ['required', 'file', 'max:'.self::MAX_KILOBYTES, 'extensions:pdf,jpg,jpeg,png,webp,heic', 'mimes:pdf,jpg,jpeg,png,webp,heic'],
        ];
    }
}
