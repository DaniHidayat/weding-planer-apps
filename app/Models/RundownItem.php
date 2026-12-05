<?php

namespace App\Models;

class RundownItem extends WeddingOwnedModel
{
    protected $fillable = [
        'event_type', 'sort_order', 'start_time', 'end_time', 'title', 'pic',
        'description', 'highlights', 'is_done',
    ];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'is_done' => 'boolean'];
    }
}
