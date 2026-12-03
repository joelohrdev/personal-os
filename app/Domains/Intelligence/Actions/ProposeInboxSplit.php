<?php

namespace App\Domains\Intelligence\Actions;

use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Exceptions\AiUnavailable;
use App\Domains\Intelligence\Support\AiSettings;
use App\Models\User;

/**
 * Suggests how one captured note splits into tasks. Nothing is written: the person reviews,
 * edits and approves the suggestions, which then go through the normal inbox split.
 */
class ProposeInboxSplit
{
    public function __construct(private AskModel $askModel, private AiSettings $settings) {}

    /**
     * @return list<array{title: string, due_on: string|null, priority: string}>
     */
    public function handle(InboxItem $item, User $user): array
    {
        if (! $this->settings->shares($user, AiCategory::Inbox)) {
            throw new AiUnavailable('Inbox notes are not shared with AI.');
        }

        $result = $this->askModel->handle(
            $item->household()->firstOrFail(),
            $user,
            'Today is '.$user->localDate().'. The request is one note captured in a hurry. Split it into separate, clear tasks, each starting with a verb. Keep the person\'s wording where you can. Set due_on (YYYY-MM-DD) only when the note names a date or day, otherwise null. Use high priority only when the note says it is urgent.',
            $item->raw_text,
            [],
            self::schema(),
        );

        /** @var list<array{title: string, due_on: string|null, priority: string}> $tasks */
        $tasks = $result['answer']['tasks'];

        return array_map(fn (array $task): array => [
            ...$task,
            'due_on' => $this->validDate($task['due_on']),
        ], $tasks);
    }

    private function validDate(?string $date): ?string
    {
        if ($date === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : null;
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tasks' => [
                    'type' => 'array',
                    'maxItems' => 8,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'title' => ['type' => 'string', 'maxLength' => 200],
                            'due_on' => ['type' => ['string', 'null']],
                            'priority' => ['type' => 'string', 'enum' => ['low', 'normal', 'high']],
                        ],
                        'required' => ['title', 'due_on', 'priority'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['tasks'],
            'additionalProperties' => false,
        ];
    }
}
