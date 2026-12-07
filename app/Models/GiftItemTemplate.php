<?php

namespace App\Models;

use App\Models\Concerns\HasPurchaseLinks;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GiftItemTemplate extends Model
{
    use HasPurchaseLinks;
    use HasUuids;

    protected $fillable = [
        'name',
        'purchase_url',
        'purchase_urls',
        'price',
        'category',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sort_order' => 'integer',
            'purchase_urls' => 'array',
        ];
    }
}
