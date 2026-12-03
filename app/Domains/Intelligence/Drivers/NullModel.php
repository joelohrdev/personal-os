<?php

namespace App\Domains\Intelligence\Drivers;

use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Exceptions\AiUnavailable;

/**
 * AI switched off. Nothing leaves the app.
 */
class NullModel implements LanguageModel
{
    public function isEnabled(): bool
    {
        return false;
    }

    public function structured(string $instructions, string $input, array $schema): array
    {
        throw new AiUnavailable('AI features are turned off.');
    }
}
