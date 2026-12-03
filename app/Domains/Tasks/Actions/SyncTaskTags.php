<?php

namespace App\Domains\Tasks\Actions;

use App\Domains\Tasks\Models\Tag;
use App\Domains\Tasks\Models\Task;
use Illuminate\Support\Str;

class SyncTaskTags
{
    /**
     * @param  list<string>  $names
     */
    public function handle(Task $task, array $names): void
    {
        $ids = collect($names)
            ->map(fn (string $name): string => Str::lower(trim($name)))
            ->filter()
            ->unique()
            ->map(fn (string $name): int => Tag::query()->firstOrCreate(['household_id' => $task->household_id, 'name' => $name])->id);

        $task->tags()->sync($ids->all());
    }
}
