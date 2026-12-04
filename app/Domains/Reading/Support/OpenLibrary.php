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

        return is_int($coverId) ? "https://covers.openlibrary.org/b/id/{$coverId}-M.jpg" : null;
    }
}
