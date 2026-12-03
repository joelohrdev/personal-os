<?php

namespace App\Domains\Intelligence\Actions;

use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Enums\AiCategory;
use App\Domains\Intelligence\Enums\ProposalKind;
use App\Domains\Intelligence\Models\AiProposal;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Turns a plain-language request into pending proposals. The model only describes changes;
 * each one is checked here (known kind, a task that was in the context and that the person may
 * edit, a real date) and stored as pending. Nothing is applied.
 */
class ProposeChanges
{
    public function __construct(private AskModel $askModel, private RecordAuditEvent $audit) {}

    /**
     * @return list<AiProposal>
     */
    public function handle(Household $household, User $user, string $request): array
    {
        $result = $this->askModel->handle(
            $household,
            $user,
            'Today is '.$user->localDate().'. Turn the request into a short list of concrete changes. Allowed kinds: create_task (title, optional date as due date), schedule_task (task_id of an existing task, date), complete_task (task_id), add_shopping_items (items). Use only task ids from the records. Use null for fields a kind does not use. Propose nothing you are unsure about.',
            $request,
            [AiCategory::Tasks],
            self::schema(),
        );
        $sentIds = array_column($result['records'], 'id');
        /** @var list<array{kind: string, task_id: string|null, title: string|null, date: string|null, items: list<string>}> $changes */
        $changes = $result['answer']['changes'];
        $proposals = [];

        foreach ($changes as $change) {
            $proposal = $this->toProposal($household, $user, $change, $sentIds);

            if ($proposal !== null) {
                $proposal->save();
                $proposals[] = $proposal;
                $this->audit->handle($household, AuditAction::AiProposalCreated, $user, $household, [$proposal->kind->value]);
            }
        }

        return $proposals;
    }

    /**
     * @param  array{kind: string, task_id: string|null, title: string|null, date: string|null, items: list<string>}  $change
     * @param  list<string>  $sentIds
     */
    private function toProposal(Household $household, User $user, array $change, array $sentIds): ?AiProposal
    {
        $kind = ProposalKind::tryFrom($change['kind']);
        $date = self::validDate($change['date']);
        $task = $this->task($household, $user, $change['task_id'], $sentIds);

        [$payload, $summary] = match ($kind) {
            ProposalKind::CreateTask => filled($change['title'])
                ? [['title' => Str::limit((string) $change['title'], 255, ''), 'due_on' => $date], 'Add task: '.$change['title'].($date ? " (due {$date})" : '')]
                : [null, null],
            ProposalKind::ScheduleTask => $task !== null && $date !== null
                ? [['task_id' => $task->id, 'scheduled_on' => $date], "Plan \"{$task->title}\" for {$date}"]
                : [null, null],
            ProposalKind::CompleteTask => $task !== null
                ? [['task_id' => $task->id], "Mark \"{$task->title}\" done"]
                : [null, null],
            ProposalKind::AddShoppingItems => ($items = self::items($change['items'])) !== []
                ? [['items' => $items], 'Add to shopping: '.implode(', ', $items)]
                : [null, null],
            null => [null, null],
        };

        if ($kind === null || $payload === null || $summary === null) {
            return null;
        }

        $proposal = new AiProposal(['kind' => $kind, 'payload' => $payload, 'summary' => Str::limit($summary, 250)]);
        $proposal->household()->associate($household);
        $proposal->user()->associate($user);

        return $proposal;
    }

    /**
     * @param  list<string>  $sentIds
     */
    private function task(Household $household, User $user, ?string $id, array $sentIds): ?Task
    {
        if ($id === null || ! in_array($id, $sentIds, true) || ! str_starts_with($id, 'task:')) {
            return null;
        }

        $task = Task::query()->forHousehold($household)->whereKey((int) substr($id, 5))->first();

        return $task !== null && $user->can('update', $task) ? $task : null;
    }

    public static function validDate(?string $date): ?string
    {
        if ($date === null || preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $parts) !== 1) {
            return null;
        }

        return checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]) ? $date : null;
    }

    /**
     * @param  list<string>  $items
     * @return list<string>
     */
    private static function items(array $items): array
    {
        $kept = array_values(array_filter(array_map(fn (string $item): string => Str::limit(trim($item), 120, ''), $items)));

        return array_slice($kept, 0, 20);
    }

    /**
     * @return array<string, mixed>
     */
    public static function schema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'changes' => [
                    'type' => 'array',
                    'maxItems' => 10,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'kind' => ['type' => 'string', 'enum' => array_map(fn (ProposalKind $kind): string => $kind->value, ProposalKind::cases())],
                            'task_id' => ['type' => ['string', 'null']],
                            'title' => ['type' => ['string', 'null'], 'maxLength' => 255],
                            'date' => ['type' => ['string', 'null']],
                            'items' => ['type' => 'array', 'maxItems' => 20, 'items' => ['type' => 'string', 'maxLength' => 120]],
                        ],
                        'required' => ['kind', 'task_id', 'title', 'date', 'items'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['changes'],
            'additionalProperties' => false,
        ];
    }
}
