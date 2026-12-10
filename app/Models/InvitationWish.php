<?php

namespace App\Models;

use App\Enums\InvitationWishStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationWish extends WeddingOwnedModel
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'invitation_id',
        'guest_id',
        'name',
        'message',
        'status',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationWishStatusEnum::class,
            'created_at' => 'datetime',
        ];
    }

    public function invitation(): BelongsTo
    {
        return $this->belongsTo(Invitation::class);
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
