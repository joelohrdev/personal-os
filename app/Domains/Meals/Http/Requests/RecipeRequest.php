<?php

namespace App\Domains\Meals\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use App\Domains\Meals\Models\Recipe;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Gate;

/**
 * Adding or changing a recipe. Authorizes first, so someone else's recipe is a 404.
 */
class RecipeRequest extends HouseholdFormRequest
{
    public function authorize(): bool
    {
        $recipe = $this->route('recipe');

        if ($recipe instanceof Recipe) {
            Gate::authorize('update', $recipe);
        } else {
            Gate::authorize('create', Recipe::class);
        }

        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'ingredients' => ['nullable', 'string', 'max:10000'],
            'instructions' => ['nullable', 'string', 'max:20000'],
            'servings' => ['nullable', 'integer', 'between:1,100'],
            'prep_minutes' => ['nullable', 'integer', 'between:0,1440'],
            'source_url' => ['nullable', 'url:http,https', 'max:2048'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
