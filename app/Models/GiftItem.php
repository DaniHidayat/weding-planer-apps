<?php

namespace App\Models;

use App\Models\Concerns\HasPurchaseLinks;

class GiftItem extends WeddingOwnedModel
{
    use HasPurchaseLinks;

    protected $fillable = ['name', 'purchase_url', 'purchase_urls', 'price', 'category', 'status', 'note'];

    protected function casts(): array
    {
        return ['price' => 'integer', 'purchase_urls' => 'array'];
    }
}
