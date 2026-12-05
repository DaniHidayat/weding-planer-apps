<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Guest extends WeddingOwnedModel
{
    use SoftDeletes;

    protected $fillable = ['name', 'side', 'category', 'phone', 'pax', 'rsvp_status', 'note'];

    protected function casts(): array
    {
        return ['pax' => 'integer'];
    }
}
