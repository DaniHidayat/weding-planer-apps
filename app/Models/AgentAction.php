<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AgentAction extends Model
{
    use HasUuids;

    protected $fillable = [
        'wedding_id',
        'user_id',
        'idempotency_key',
        'message',
        'status',
        'payload',
    ];

    protected function casts(): array
    {
        return ['payload' => 'array'];
    }
}
