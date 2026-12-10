<?php

namespace App\Enums;

enum InvitationRsvpStatusEnum: string
{
    case Attending = 'attending';
    case NotAttending = 'not_attending';
    case Maybe = 'maybe';

    public function label(): string
    {
        return match ($this) {
            self::Attending => 'Hadir',
            self::NotAttending => 'Tidak hadir',
            self::Maybe => 'Ragu',
        };
    }

    public function toGuestRsvpStatus(): ?string
    {
        return match ($this) {
            self::Attending => 'attending',
            self::NotAttending => 'not_attending',
            self::Maybe => 'maybe',
        };
    }
}
