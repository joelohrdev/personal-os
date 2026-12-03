<?php

namespace App\Domains\Calendar\Http\Requests;

use App\Domains\Calendar\Support\FeedUrl;
use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CalendarSubscriptionRequest extends HouseholdFormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('url'))) {
            $this->merge(['url' => FeedUrl::normalize($this->input('url'))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['required', 'hex_color'],
            'url' => ['required', 'string', 'max:2000', 'url:https', function (string $attribute, mixed $value, Closure $fail): void {
                if (! is_string($value) || ! FeedUrl::isAllowed($value)) {
                    $fail(__('Use a public https calendar address (webcal links work too).'));
                }
            }],
        ];
    }
}
