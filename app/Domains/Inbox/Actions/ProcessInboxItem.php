<?php

namespace App\Domains\Inbox\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Inbox\Enums\InboxResolution;
use App\Domains\Inbox\Models\InboxItem;
use App\Domains\Tasks\Actions\CreateTask;
use App\Domains\Tasks\Enums\TaskStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcessInboxItem
{
    public function __construct(private CreateTask $createTask) {}

    /**
     * Turn a captured item into its target exactly once.
     *
     * @param  array<string, mixed>  $attributes  validated attributes for the target
     */
    public function handle(InboxItem $item, User $actor, InboxResolution $resolution, array $attributes = []): void
    {
        DB::transaction(function () use ($item, $actor, $resolution, $attributes): void {
            $locked = InboxItem::query()->lockForUpdate()->findOrFail($item->id);

            if ($locked->processed_at !== null) {
                throw ValidationException::withMessages(['resolution' => __('This item has already been processed.')]);
            }

            if ($resolution === InboxResolution::Task) {
                $task = $this->createTask->handle(
                    Household::query()->whereKey($locked->getAttribute('household_id'))->firstOrFail(),
                    $actor,
                    [
                        'description' => $locked->raw_text === $attributes['title'] ? null : $locked->raw_text,
                        'status' => isset($attributes['scheduled_on']) ? TaskStatus::Scheduled : TaskStatus::Next,
                        ...$attributes,
                    ],
                );

                $locked->target()->associate($task);
            }

            $locked->forceFill(['processed_at' => now()])->save();
        });

        $item->refresh();
    }
}
