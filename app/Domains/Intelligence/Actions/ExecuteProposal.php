<?php

namespace App\Domains\Intelligence\Actions;

use App\Domains\Identity\Actions\RecordAuditEvent;
use App\Domains\Identity\Enums\AuditAction;
use App\Domains\Identity\Models\Household;
use App\Domains\Intelligence\Enums\ProposalKind;
use App\Domains\Intelligence\Enums\ProposalStatus;
use App\Domains\Intelligence\Models\AiProposal;
use App\Domains\Shopping\Actions\AddItemsToList;
use App\Domains\Shopping\Models\ShoppingList;
use App\Domains\Tasks\Actions\CompleteTask;
use App\Domains\Tasks\Actions\CreateTask;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Applies or rejects one pending proposal, once. Approval re-checks permission on the target
 * at that moment and runs the same domain action a person would; anything that no longer
 * holds marks the proposal failed instead of half-applying it. Every decision is audited.
 */
class ExecuteProposal
{
    public function __construct(
        private CreateTask $createTask,
        private CompleteTask $completeTask,
        private AddItemsToList $addItemsToList,
        private RecordAuditEvent $audit,
    ) {}

    public function approve(AiProposal $proposal, User $user): AiProposal
    {
        return $this->decide($proposal, $user, function (AiProposal $locked, Household $household) use ($user): void {
            if ($locked->isExpired()) {
                $locked->forceFill(['status' => ProposalStatus::Expired, 'decided_at' => now()])->save();

                return;
            }

            try {
                $result = DB::transaction(fn (): Model => $this->apply($locked, $household, $user));
            } catch (AuthorizationException|ValidationException) {
                $locked->forceFill(['status' => ProposalStatus::Failed, 'decided_at' => now(), 'error' => __('This change is no longer possible.')])->save();
                $this->audit->handle($household, AuditAction::AiProposalFailed, $user, $household, [$locked->kind->value]);

                return;
            }

            $locked->forceFill([
                'status' => ProposalStatus::Executed,
                'decided_at' => now(),
                'executed_at' => now(),
                'result_type' => $result->getMorphClass(),
                'result_id' => $result->getKey(),
            ])->save();
            $this->audit->handle($household, AuditAction::AiProposalApproved, $user, $household, [$locked->kind->value]);
        });
    }

    public function reject(AiProposal $proposal, User $user): AiProposal
    {
        return $this->decide($proposal, $user, function (AiProposal $locked, Household $household) use ($user): void {
            $locked->forceFill(['status' => ProposalStatus::Rejected, 'decided_at' => now()])->save();
            $this->audit->handle($household, AuditAction::AiProposalRejected, $user, $household, [$locked->kind->value]);
        });
    }

    /**
     * @param  callable(AiProposal, Household): void  $decision
     */
    private function decide(AiProposal $proposal, User $user, callable $decision): AiProposal
    {
        Gate::forUser($user)->authorize('decide', $proposal);

        DB::transaction(function () use ($proposal, $decision): void {
            $locked = AiProposal::query()->lockForUpdate()->findOrFail($proposal->id);

            if ($locked->status !== ProposalStatus::Pending) {
                throw ValidationException::withMessages(['proposal' => __('This suggestion has already been decided.')]);
            }

            $decision($locked, $locked->household()->firstOrFail());
        });

        return $proposal->refresh();
    }

    private function apply(AiProposal $proposal, Household $household, User $user): Model
    {
        $payload = $proposal->payload;

        return match ($proposal->kind) {
            ProposalKind::CreateTask => $this->createTask($household, $user, $payload),
            ProposalKind::ScheduleTask => $this->scheduleTask($household, $user, $payload),
            ProposalKind::CompleteTask => $this->completeTask($household, $user, $payload),
            ProposalKind::AddShoppingItems => $this->addShoppingItems($household, $user, $payload),
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createTask(Household $household, User $user, array $payload): Task
    {
        Gate::forUser($user)->authorize('create', Task::class);
        $title = is_string($payload['title'] ?? null) ? $payload['title'] : throw ValidationException::withMessages(['title' => 'missing']);
        $due = is_string($payload['due_on'] ?? null) ? ProposeChanges::validDate($payload['due_on']) : null;

        return $this->createTask->handle($household, $user, ['title' => $title, 'due_on' => $due, 'status' => TaskStatus::Next]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function scheduleTask(Household $household, User $user, array $payload): Task
    {
        $task = $this->ownTask($household, $user, $payload);
        $date = is_string($payload['scheduled_on'] ?? null) ? ProposeChanges::validDate($payload['scheduled_on']) : null;

        if ($date === null || ! $task->status->isOpen()) {
            throw ValidationException::withMessages(['scheduled_on' => 'invalid']);
        }

        $task->update(['scheduled_on' => $date, 'status' => TaskStatus::Scheduled]);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function completeTask(Household $household, User $user, array $payload): Task
    {
        $task = $this->ownTask($household, $user, $payload);
        $this->completeTask->handle($task, $user);

        return $task;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function addShoppingItems(Household $household, User $user, array $payload): ShoppingList
    {
        $list = ShoppingList::defaultFor($household);
        Gate::forUser($user)->authorize('update', $list);
        $items = array_values(array_filter((array) ($payload['items'] ?? []), 'is_string'));
        $this->addItemsToList->handle($list, $user, $items);

        return $list;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function ownTask(Household $household, User $user, array $payload): Task
    {
        $task = Task::query()->forHousehold($household)->whereKey((int) ($payload['task_id'] ?? 0))->first()
            ?? throw ValidationException::withMessages(['task_id' => 'missing']);
        Gate::forUser($user)->authorize('update', $task);

        return $task;
    }
}
