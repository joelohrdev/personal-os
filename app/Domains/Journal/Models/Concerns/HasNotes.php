<?php

namespace App\Domains\Journal\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Text search and tag filtering shared by journal entries and learning notes.
 */
trait HasNotes
{
    /**
     * @param  Builder<static>  $query
     */
    public function scopeMatching(Builder $query, string $search, string $tag = ''): void
    {
        $query
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.addcslashes($search, '%_\\').'%';

                $query->where(fn (Builder $query) => $query
                    ->where('title', 'like', $like)
                    ->orWhere('body', 'like', $like)
                    ->orWhereJsonContains('tags', mb_strtolower($search)));
            })
            ->when($tag !== '', fn (Builder $query) => $query->whereJsonContains('tags', $tag));
    }
}
