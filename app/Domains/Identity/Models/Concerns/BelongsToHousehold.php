<?php

namespace App\Domains\Identity\Models\Concerns;

use App\Domains\Identity\Models\Household;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $household_id
 *
 * @phpstan-require-extends Model
 */
trait BelongsToHousehold
{
    /**
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forHousehold(Builder $query, Household $household): void
    {
        $query->where($this->qualifyColumn('household_id'), $household->id);
    }
}
