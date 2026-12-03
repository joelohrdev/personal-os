<?php

namespace App\Domains\Documents\Http\Requests;

use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Models\Document;
use App\Domains\Documents\Support\UploadScanner;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Uploading a document, or changing its details. Authorizes first, so someone else's document is a 404.
 */
class DocumentRequest extends HouseholdFormRequest
{
    public const int MAX_KILOBYTES = 10240;

    /** @var list<string> */
    public const array EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'docx', 'xlsx', 'txt'];

    public function authorize(): bool
    {
        $document = $this->route('document');

        if ($document instanceof Document) {
            Gate::authorize('update', $document);
        } else {
            Gate::authorize('create', Document::class);
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $types = implode(',', self::EXTENSIONS);

        return [
            'file' => [$this->route('document') === null ? 'required' : 'prohibited', 'file', 'max:'.self::MAX_KILOBYTES, 'extensions:'.$types, 'mimes:'.$types],
            'title' => ['nullable', 'string', 'max:255'],
            'category' => ['required', Rule::enum(DocumentCategory::class)],
            'is_private' => ['nullable', 'boolean'],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'asset_id' => ['nullable', 'integer', $this->inHousehold('assets')],
            'family_member_id' => ['nullable', 'integer', $this->inHousehold('family_members')],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $file = $this->file('file');

            if ($file instanceof UploadedFile && ! $validator->errors()->has('file') && ! app(UploadScanner::class)->isSafe($file)) {
                $validator->errors()->add('file', __('This file contains active content and cannot be kept.'));
            }
        }];
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $file = $this->file('file');
        $title = trim($this->string('title')->toString());

        return [
            ...$this->safe()->except('file', 'title'),
            'title' => $title !== '' ? $title : ($file instanceof UploadedFile ? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) : 'Document'),
            'is_private' => $this->boolean('is_private'),
        ];
    }
}
