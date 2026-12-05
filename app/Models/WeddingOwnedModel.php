<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWedding;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

abstract class WeddingOwnedModel extends Model
{
    use BelongsToWedding;
    use HasUuids;

    protected $guarded = ['id', 'wedding_id'];
}
