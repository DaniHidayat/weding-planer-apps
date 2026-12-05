<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorCategory extends Model
{
    use HasUuids;

    protected $fillable = ['name'];

    public function vendors(): HasMany
    {
        return $this->hasMany(VendorCatalog::class);
    }
}
