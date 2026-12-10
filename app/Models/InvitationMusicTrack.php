<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InvitationMusicTrack extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'title',
        'artist',
        'mood',
        'file_path',
        'duration',
        'license_note',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'duration' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }
}
