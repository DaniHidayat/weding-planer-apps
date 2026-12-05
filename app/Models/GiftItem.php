<?php

namespace App\Models;

class GiftItem extends WeddingOwnedModel
{
    protected $fillable = ['name', 'purchase_url', 'price', 'category', 'status', 'note'];

    protected function casts(): array
    {
        return ['price' => 'integer'];
    }
}
