<?php

namespace App\Models;

use App\Enums\InvitationStatusEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invitation extends WeddingOwnedModel
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'template_id',
        'slug',
        'status',
        'content',
        'theme_overrides',
        'section_config',
        'settings',
        'music',
        'published_snapshot',
        'published_at',
        'unpublished_at',
        'plan',
        'expires_at',
        'og_asset_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => InvitationStatusEnum::class,
            'content' => 'array',
            'theme_overrides' => 'array',
            'section_config' => 'array',
            'settings' => 'array',
            'music' => 'array',
            'published_snapshot' => 'array',
            'published_at' => 'datetime',
            'unpublished_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(InvitationTemplate::class, 'template_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(InvitationAsset::class);
    }

    public function rsvps(): HasMany
    {
        return $this->hasMany(InvitationRsvp::class);
    }

    public function wishes(): HasMany
    {
        return $this->hasMany(InvitationWish::class);
    }

    public function dailyStats(): HasMany
    {
        return $this->hasMany(InvitationDailyStat::class);
    }

    public function ogAsset(): BelongsTo
    {
        return $this->belongsTo(InvitationAsset::class, 'og_asset_id');
    }
}
