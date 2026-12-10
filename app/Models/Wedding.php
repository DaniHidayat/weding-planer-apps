<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Wedding extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'owner_id',
        'groom_name',
        'bride_name',
        'wedding_date',
        'total_budget',
        'savings_target',
        'timeline_start_date',
        'gift_template_applied_at',
        'venue_city_id',
    ];

    protected function casts(): array
    {
        return [
            'wedding_date' => 'date',
            'timeline_start_date' => 'date',
            'gift_template_applied_at' => 'datetime',
            'total_budget' => 'integer',
            'savings_target' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function venueCity(): BelongsTo
    {
        return $this->belongsTo(City::class, 'venue_city_id');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wedding_members')
            ->using(WeddingMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }
}
