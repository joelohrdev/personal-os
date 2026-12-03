<?php

namespace App\Domains\Intelligence\Contracts;

use App\Domains\Intelligence\Exceptions\AiUnavailable;

/**
 * Provider-independent access to a language model. The model only ever returns data that
 * matches a JSON schema. It cannot call tools, run queries or execute anything.
 */
interface LanguageModel
{
    public function isEnabled(): bool;

    /**
     * Ask for a JSON object matching $schema. The caller validates it again before use.
     *
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     *
     * @throws AiUnavailable
     */
    public function structured(string $instructions, string $input, array $schema): array;
}
