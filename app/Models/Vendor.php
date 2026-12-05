<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vendor extends WeddingOwnedModel
{
    use SoftDeletes;

    protected $fillable = ['category', 'name', 'phone', 'pic', 'website_url', 'status', 'note'];

    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }
}
