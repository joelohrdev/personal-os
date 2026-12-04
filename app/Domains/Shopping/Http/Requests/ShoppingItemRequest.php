<?php

namespace App\Domains\Shopping\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Shopping\Models\ShoppingList;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;

/**
 * Adding something to a shared list. Any household member may; outsiders get a 404.
 */
class ShoppingItemRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $list = $this->route('shoppingList');
        abort_unless($list instanceof ShoppingList, 404);
        Gate::authorize('update', $list);

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'quantity' => ['nullable', 'string', 'max:64'],
        ];
    }
}
