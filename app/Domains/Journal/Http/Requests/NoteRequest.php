<?php

namespace App\Domains\Journal\Http\Requests;

use App\Domains\Identity\Http\Requests\HouseholdFormRequest;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Shared rules for private notes. Authorizes first, so someone else's note is a 404 before validation runs.
 */
abstract class NoteRequest extends HouseholdFormRequest
{
    public const int TAG_LIMIT = 10;

    abstract protected function routeKey(): string;

    /**
     * @return class-string<Model>
     */
    abstract protected function modelClass(): string;

    public function authorize(): bool
    {
        $note = $this->route($this->routeKey());

        if ($note instanceof Model) {
            Gate::authorize('update', $note);
        } else {
            Gate::authorize('create', $this->modelClass());
        }

        return true;
    }

    /**
     * Tags arrive as one comma-separated field and are stored lowercase, without "#", once each.
     *
     * @return list<string>
     */
    public function tags(): array
    {
        return array_values(
            collect(explode(',', $this->string('tags')->toString()))
                ->map(fn (string $tag): string => mb_strtolower(trim(ltrim(trim($tag), '#'))))
                ->filter(fn (string $tag): bool => $tag !== '')
                ->unique()
                ->all()
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function noteAttributes(): array
    {
        return [...$this->safe()->except('tags'), 'tags' => $this->tags()];
    }

    /**
     * @return array<string, array<mixed>>
     */
    protected function sharedRules(): array
    {
        return [
            'tags' => ['nullable', 'string', 'max:500', function (string $attribute, mixed $value, \Closure $fail): void {
                $tags = $this->tags();

                if (count($tags) > self::TAG_LIMIT) {
                    $fail(sprintf('Use at most %d tags.', self::TAG_LIMIT));
                }

                if (collect($tags)->contains(fn (string $tag): bool => mb_strlen($tag) > 32)) {
                    $fail('Each tag can be at most 32 characters.');
                }
            }],
            'life_area_id' => ['nullable', 'integer', $this->inHousehold('life_areas')],
        ];
    }
}
