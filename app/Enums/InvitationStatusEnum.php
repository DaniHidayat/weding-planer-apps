<?php

namespace App\Enums;

enum InvitationStatusEnum: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Unpublished = 'unpublished';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draf',
            self::Published => 'Terbit',
            self::Unpublished => 'Dinonaktifkan',
            self::Suspended => 'Ditangguhkan',
        };
    }

    public function isPubliclyVisible(): bool
    {
        return $this === self::Published;
    }
}
