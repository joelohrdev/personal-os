<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Identity\Models\Household;
use App\Domains\Tasks\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CreateTask
{
    public function __construct(private SyncTaskTags $syncTaskTags) {}

    /**
     * @param  array<string, mixed>  $attributes  validated task attributes
     * @param  list<string>  $tags
     */
    public function handle(Household $household, User $creator, array $attributes, array $tags = []): Task
    {
        return DB::transaction(function () use ($household, $creator, $attributes, $tags): Task {
            $task = new Task($attributes);
            $task->household()->associate($household);
            $task->forceFill(['creator_id' => $creator->id])->save();

            $this->syncTaskTags->handle($task, $tags);

            return $task;
        });
    }
}
