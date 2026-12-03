<?php

namespace App\Domains\Intelligence\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Enums\BriefingKind;
use App\Domains\Intelligence\Support\AiSettings;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * A read-only briefing whose points link back to the records they came from. Briefings are
 * cached briefly per person, kind, day and sharing choices, so reloading costs nothing.
 */
class GenerateBriefing
{
    public const int CACHE_MINUTES = 60;

    public function __construct(private AskModel $askModel, private AiSettings $settings) {}

    /**
     * @return array{headline: string, points: list<array{text: string, sources: list<array{id: string, title: string, url: string}>}>, generated_at: string}
     */
    public function handle(Household $household, User $user, BriefingKind $kind, bool $fresh = false): array
    {
        $key = $this->cacheKey($household, $user, $kind);

        if ($fresh) {
            Cache::forget($key);
        }

        return Cache::remember($key, now()->addMinutes(self::CACHE_MINUTES), fn (): array => $this->generate($household, $user, $kind));
    }

    /**
     * @return array{headline: string, points: list<array{text: string, sources: list<array{id: string, title: string, url: string}>}>, generated_at: string}
     */
    private function generate(Household $household, User $user, BriefingKind $kind): array
    {
        $result = $this->askModel->handle($household, $user, $kind->task($user->localDate()), $kind->label(), $kind->needs(), self::schema());
        /** @var array{headline: string, points: list<array{text: string, source_ids: list<string>}>} $answer */
        $answer = $result['answer'];

        return [
            'headline' => $answer['headline'],
            'points' => array_map(fn (array $point): array => [
                'text' => $point['text'],
                'sources' => array_map(
                    fn (array $record): array => ['id' => $record['id'], 'title' => $record['title'], 'url' => $record['url']],
                    AskModel::sources($point['source_ids'], $result['records']),
                ),
            ], $answer['points']),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    private function cacheKey(Household $household, User $user, BriefingKind $kind): string
    {
        $shared = implode(',', array_map(fn ($category) => $category->value, $this->settings->sharedCategories($user)));

        return sprintf('briefing:%d:%d:%s:%s:%s', $household->id, $user->id, $kind->value, $user->localDate(), md5($shared));
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'headline' => ['type' => 'string', 'maxLength' => 200],
                'points' => [
                    'type' => 'array',
                    'maxItems' => 8,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'text' => ['type' => 'string', 'maxLength' => 400],
                            'source_ids' => ['type' => 'array', 'maxItems' => 6, 'items' => ['type' => 'string']],
                        ],
                        'required' => ['text', 'source_ids'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['headline', 'points'],
            'additionalProperties' => false,
        ];
    }
}
