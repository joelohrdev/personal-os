<?php

namespace App\Domains\Inbox\Models;

use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use App\Domains\Identity\Policies\HouseholdRecordPolicy;
use Database\Factories\InboxItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $created_by
 * @property string $raw_text
 * @property Carbon|null $processed_at
 * @property string|null $target_type
 * @property int|null $target_id
 */
#[Fillable(['raw_text'])]
#[UseFactory(InboxItemFactory::class)]
#[UsePolicy(HouseholdRecordPolicy::class)]
class InboxItem extends Model
{
    /** @use HasFactory<InboxItemFactory> */
    use BelongsToHousehold, HasFactory;

    /**
     * @return MorphTo<Model, $this>
     */
    public function target(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['processed_at' => 'datetime'];
    }
}
