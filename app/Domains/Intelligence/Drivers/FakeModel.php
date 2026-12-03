<?php

namespace App\Domains\Intelligence\Drivers;

use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Exceptions\AiUnavailable;

/**
 * A scripted model for tests: returns queued answers and records every request it gets.
 */
class FakeModel implements LanguageModel
{
    /** @var list<array{instructions: string, input: string, schema: array<string, mixed>}> */
    public array $requests = [];

    /**
     * @param  list<array<string, mixed>|AiUnavailable>  $answers
     */
    public function __construct(private array $answers = []) {}

    /**
     * @param  array<string, mixed>|AiUnavailable  $answer
     */
    public function push(array|AiUnavailable $answer): self
    {
        $this->answers[] = $answer;

        return $this;
    }

    public function isEnabled(): bool
    {
        return true;
    }

    public function structured(string $instructions, string $input, array $schema): array
    {
        $this->requests[] = ['instructions' => $instructions, 'input' => $input, 'schema' => $schema];
        $answer = array_shift($this->answers) ?? throw new AiUnavailable('No scripted answer left.');

        if ($answer instanceof AiUnavailable) {
            throw $answer;
        }

        return $answer;
    }
}
