<?php

namespace App\Domains\Journal\Support;

use Illuminate\Support\Str;

/**
 * Renders what people write as safe HTML. Raw HTML is shown as text and
 * javascript:, vbscript:, file: and data: links are dropped.
 */
class Markdown
{
    public static function toHtml(?string $markdown): string
    {
        if ($markdown === null || trim($markdown) === '') {
            return '';
        }

        return Str::markdown($markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
    }
}
