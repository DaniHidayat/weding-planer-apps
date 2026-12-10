<?php

namespace App\Models;

use App\Enums\InvitationAssetKindEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationAsset extends WeddingOwnedModel
{
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'kind',
        'path_base',
        'variants',
        'width',
        'height',
        'bytes',
        'processing_status',
        'focal_x',
        'focal_y',
        'alt_text',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'kind' => InvitationAssetKindEnum::class,
            'variants' => 'array',
            'width' => 'integer',
            'height' => 'integer',
            'bytes' => 'integer',
            'focal_x' => 'float',
            'focal_y' => 'float',
            'sort_order' => 'integer',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }
}
