<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvitationTemplate extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'slug',
        'name',
        'tagline',
        'culture',
        'tags',
        'manifest',
        'preview_path',
        'price_idr',
        'is_active',
        'version',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'manifest' => 'array',
            'price_idr' => 'integer',
            'is_active' => 'boolean',
            'version' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
