<?php

namespace App\Domains\Intelligence\Support;

use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Models\User;

/**
 * A person's AI choices, kept in their preferences. Off, with nothing shared, by default.
 */
class AiSettings
{
    public function __construct(private LanguageModel $model) {}

    /**
     * The app can talk to a model at all (a driver and key are configured).
     */
    public function available(): bool
    {
        return $this->model->isEnabled();
    }

    public function enabledFor(User $user): bool
    {
        return $this->available() && ($user->preferences['ai']['enabled'] ?? false) === true;
    }

    /**
     * @return list<AiCategory>
     */
    public function sharedCategories(User $user): array
    {
        $values = $user->preferences['ai']['share'] ?? [];

        return array_values(array_filter(array_map(
            fn (mixed $value): ?AiCategory => is_string($value) ? AiCategory::tryFrom($value) : null,
            is_array($values) ? $values : [],
        )));
    }

    public function shares(User $user, AiCategory $category): bool
    {
        return in_array($category, $this->sharedCategories($user), true);
    }

    /**
     * @param  list<AiCategory>  $categories
     */
    public function update(User $user, bool $enabled, array $categories): void
    {
        $user->forceFill(['preferences' => [
            ...($user->preferences ?? []),
            'ai' => ['enabled' => $enabled, 'share' => array_values(array_unique(array_map(fn (AiCategory $category): string => $category->value, $categories)))],
        ]])->save();
    }
}
