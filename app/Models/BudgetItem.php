<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BudgetItem extends WeddingOwnedModel
{
    use SoftDeletes;

    protected $fillable = ['vendor_id', 'event', 'category', 'name', 'amount_due', 'due_date'];

    protected function casts(): array
    {
        return ['amount_due' => 'integer', 'due_date' => 'date'];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
