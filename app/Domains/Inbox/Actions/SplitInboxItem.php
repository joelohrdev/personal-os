<?php

namespace App\Domains\Inbox\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Tasks\Actions\CreateTask;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SplitInboxItem
{
    public function __construct(private CreateTask $createTask) {}

    /**
     * Turn one captured item into several tasks at once, exactly once. The item points at the
     * first task; every task keeps the original note as its description.
     *
     * @param  list<array{title: string, due_on?: string|null, priority?: string}>  $tasks
     */
    public function handle(InboxItem $item, User $actor, array $tasks): void
    {
        DB::transaction(function () use ($item, $actor, $tasks): void {
            $locked = InboxItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($locked->processed_at !== null) {
                throw ValidationException::withMessages(['tasks' => __('This item has already been processed.')]);
            }

            $household = Household::query()->whereKey($locked->getAttribute('household_id'))->firstOrFail();
            $created = array_map(fn (array $attributes) => $this->createTask->handle($household, $actor, [
                'description' => $locked->raw_text,
                'status' => TaskStatus::Next,
                ...$attributes,
            ]), $tasks);

            $locked->target()->associate($created[0]);
            $locked->forceFill(['processed_at' => now()])->save();
        });

        $item->refresh();
    }
}
