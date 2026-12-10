<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Guest extends WeddingOwnedModel
{
    use SoftDeletes;

    protected $fillable = ['name', 'side', 'category', 'phone', 'pax', 'rsvp_status', 'rsvp_pax', 'note', 'invite_token', 'invite_sent_at', 'invite_opened_at'];

    protected static function booted(): void
    {
        static::creating(function (Guest $guest): void {
            $guest->invite_token ??= Str::random(32);
        });
    }

    protected function casts(): array
    {
        return [
            'pax' => 'integer',
            'rsvp_pax' => 'integer',
            'invite_sent_at' => 'datetime',
            'invite_opened_at' => 'datetime',
        ];
    }
}
