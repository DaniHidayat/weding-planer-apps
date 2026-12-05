<?php

namespace App\Models;

class TimelineTask extends WeddingOwnedModel
{
    protected $table = 'timeline_tasks';

    protected $fillable = [
        'title', 'start_date', 'end_date', 'status', 'assignee', 'notes', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }
}
