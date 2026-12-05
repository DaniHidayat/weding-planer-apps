<?php

namespace App\Models;

class AdminDocument extends WeddingOwnedModel
{
    protected $fillable = ['name', 'status', 'amount', 'note'];

    protected function casts(): array
    {
        return ['amount' => 'integer'];
    }
}
