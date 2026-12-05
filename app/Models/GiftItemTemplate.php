<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class GiftItemTemplate extends Model
{
    use HasUuids;

    protected $fillable = [
        'name',
        'purchase_url',
        'price',
        'category',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
