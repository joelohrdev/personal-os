<?php

namespace App\Domains\Household\Models;

use App\Domains\Household\Enums\AssetDocumentKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A receipt, warranty, manual or other file kept with an asset. Files live on the private disk
 * and are only served through an authorized download.
 *
 * @property int $id
 * @property int $asset_id
 * @property AssetDocumentKind $kind
 * @property string $original_name
 * @property string $path
 * @property string $mime_type
 * @property int $size
 * @property-read Asset $asset
 */
#[Fillable(['kind', 'original_name', 'path', 'mime_type', 'size', 'uploaded_by'])]
#[Hidden(['path'])]
class AssetDocument extends Model
{
    public const string DISK = 'local';

    /**
     * @return BelongsTo<Asset, $this>
     */
    public function asset(): BelongsTo
    {
        return $this->belongsTo(Asset::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => AssetDocumentKind::class, 'size' => 'integer'];
    }
}
