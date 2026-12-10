<?php

namespace App\Models;

use App\Enums\InvitationRsvpStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvitationRsvp extends WeddingOwnedModel
{
    use HasFactory;

    protected $fillable = [
        'invitation_id',
        'guest_id',
        'name',
        'status',
        'pax',
        'message',
        'ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationRsvpStatusEnum::class,
            'pax' => 'integer',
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
