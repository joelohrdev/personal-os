<?php

namespace App\Domains\Intelligence\Drivers;

use App\Domains\Intelligence\Contracts\LanguageModel;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Claude over the Messages API, using Laravel's HTTP client. Output is constrained with
 * structured outputs (output_config.format) and parsed as JSON; refusals are failures.
 */
class AnthropicModel implements LanguageModel
{
    /**
     * @param  array{key: string|null, model: string, url: string, version: string, timeout: int, max_tokens: int}  $config
     */
    public function __construct(private array $config) {}

    public function isEnabled(): bool
    {
        return filled($this->config['key']);
    }

    public function structured(string $instructions, string $input, array $schema): array
    {
        if (! $this->isEnabled()) {
            throw new AiUnavailable('No API key is configured.');
        }

        try {
            $response = Http::withHeaders([
                'x-api-key' => (string) $this->config['key'],
                'anthropic-version' => $this->config['version'],
            ])
                ->acceptJson()
                ->timeout($this->config['timeout'])
                ->retry(2, 500, fn (Throwable $exception): bool => $exception instanceof ConnectionException || ($exception instanceof RequestException && ($exception->response->status() === 429 || $exception->response->serverError())), throw: false)
                ->post($this->config['url'], [
                    'model' => $this->config['model'],
                    'max_tokens' => $this->config['max_tokens'],
                    'system' => $instructions,
                    'output_config' => ['effort' => 'low', 'format' => ['type' => 'json_schema', 'schema' => $schema]],
                    'messages' => [['role' => 'user', 'content' => $input]],
                ]);
        } catch (ConnectionException) {
            throw new AiUnavailable('The AI service could not be reached.');
        }

        return $this->decode($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        if ($response->failed()) {
            Log::warning('AI request failed', ['status' => $response->status(), 'type' => $response->json('error.type')]);

            throw new AiUnavailable('The AI service returned an error.');
        }

        if ($response->json('stop_reason') === 'refusal') {
            throw new AiUnavailable('The AI service declined this request.');
        }

        if ($response->json('stop_reason') === 'max_tokens') {
            throw new AiUnavailable('The AI answer was cut short.');
        }

        $blocks = $response->json('content');
        $text = '';

        foreach (is_array($blocks) ? $blocks : [] as $block) {
            if (is_array($block) && ($block['type'] ?? null) === 'text' && is_string($block['text'] ?? null)) {
                $text .= $block['text'];
            }
        }

        $decoded = json_decode($text, true);

        if (! is_array($decoded) || array_is_list($decoded) && $decoded !== []) {
            throw new AiUnavailable('The AI answer was not valid JSON.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
