<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'latitude', 'longitude'];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function weddings(): HasMany
    {
        return $this->hasMany(Wedding::class, 'venue_city_id');
    }

    public function vendorCatalog(): HasMany
    {
        return $this->hasMany(VendorCatalog::class);
    }
}
