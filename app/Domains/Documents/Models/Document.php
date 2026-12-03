<?php

namespace App\Domains\Documents\Models;

use App\Domains\Documents\Enums\DocumentCategory;
use App\Domains\Documents\Policies\DocumentPolicy;
use App\Domains\Family\Models\FamilyMember;
use App\Domains\Household\Models\Asset;
use App\Domains\Identity\Models\Concerns\BelongsToHousehold;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * An uploaded file kept for the household: passports, policies, receipts, school forms.
 * Files live on the private disk and are only ever served as downloads after authorization.
 * A private document is visible only to the household owner.
 *
 * @property int $id
 * @property int|null $asset_id
 * @property int|null $family_member_id
 * @property string $title
 * @property DocumentCategory $category
 * @property bool $is_private
 * @property Carbon|null $expires_on
 * @property string|null $notes
 * @property string $original_name
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property int|null $uploaded_by
 * @property-read Asset|null $asset
 * @property-read FamilyMember|null $familyMember
 */
#[Fillable(['asset_id', 'family_member_id', 'title', 'category', 'is_private', 'expires_on', 'notes'])]
#[Hidden(['path'])]
#[UseFactory(DocumentFactory::class)]
#[UsePolicy(DocumentPolicy::class)]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use BelongsToHousehold, HasFactory;

    public const string DISK = 'local';

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return BelongsTo<FamilyMember, $this>
     */
    public function familyMember(): BelongsTo
    {
        return $this->belongsTo(FamilyMember::class);
    }

    /**
     * Shared documents, plus private ones when the viewer is the household owner.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function visible(Builder $query, bool $includePrivate): void
    {
        $query->when(! $includePrivate, fn (Builder $query) => $query->where('is_private', false));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => DocumentCategory::class,
            'is_private' => 'boolean',
            'expires_on' => 'date:Y-m-d',
            'size' => 'integer',
            'notes' => 'encrypted',
        ];
    }
}
