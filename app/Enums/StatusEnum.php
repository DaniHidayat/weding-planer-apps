<?php

namespace App\Enums;

enum StatusEnum: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'Belum',
            self::InProgress => 'Proses',
            self::Done => 'Selesai',
        };
    }
}
