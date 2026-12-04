<?php

namespace App\Domains\Reading\Support;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Finds book covers on Open Library, which needs no API key.
 */
class OpenLibrary
{
    /**
     * The cover image of the best match for a title and author, or null when there is none
     * or Open Library cannot be reached.
     */
    public function coverUrl(string $title, ?string $author = null): ?string
    {
        try {
            $coverId = Http::timeout(8)
                ->get('https://openlibrary.org/search.json', array_filter([
                    'title' => $title,
                    'author' => $author,
                    'fields' => 'cover_i',
                    'limit' => 5,
                ]))
                ->throw()
                ->collect('docs')
                ->pluck('cover_i')
                ->filter()
                ->first();
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        return is_int($coverId) ? self::coverUrlFor($coverId) : null;
    }

    /**
     * Covers to choose from: the best match for each work, then every edition of the top
     * work, so a reader can pick the edition they hold.
     *
     * @return list<string>
     */
    public function coverChoices(string $title, ?string $author = null, int $limit = 18): array
    {
        try {
            $works = Http::timeout(8)
                ->get('https://openlibrary.org/search.json', array_filter([
                    'title' => $title,
                    'author' => $author,
                    'fields' => 'key,cover_i',
                    'limit' => 8,
                ]))
                ->throw()
                ->collect('docs');

            $coverIds = $works->pluck('cover_i');
            $topWork = $works->first(fn (array $work): bool => isset($work['cover_i']));

            if (is_array($topWork) && is_string($topWork['key'] ?? null)) {
                $coverIds = $coverIds->merge(Http::timeout(8)
                    ->get("https://openlibrary.org{$topWork['key']}/editions.json", ['limit' => 50])
                    ->throw()
                    ->collect('entries')
                    ->pluck('covers')
                    ->flatten());
            }
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }

        return array_values($coverIds
            ->filter(fn (mixed $id): bool => is_int($id) && $id > 0)
            ->unique()
            ->take($limit)
            ->map(fn (int $id): string => self::coverUrlFor($id))
            ->all());
    }

    private static function coverUrlFor(int $coverId): string
    {
        return "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg";
    }
}
