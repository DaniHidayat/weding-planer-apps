<?php

namespace App\Models;

class SavingsEntry extends WeddingOwnedModel
{
    protected $fillable = ['owner_side', 'month', 'amount'];

    protected function casts(): array
    {
        return ['month' => 'date', 'amount' => 'integer'];
    }
}
