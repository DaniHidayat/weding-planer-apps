<?php

namespace App\Enums;

enum InvitationWishStatusEnum: string
{
    case Visible = 'visible';
    case Hidden = 'hidden';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Visible => 'Tampil',
            self::Hidden => 'Disembunyikan',
            self::Pending => 'Menunggu',
        };
    }
}
