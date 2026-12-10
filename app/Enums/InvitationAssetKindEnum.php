<?php

namespace App\Enums;

enum InvitationAssetKindEnum: string
{
    case Cover = 'cover';
    case Groom = 'groom';
    case Bride = 'bride';
    case Gallery = 'gallery';
    case Story = 'story';
    case Og = 'og';

    public function label(): string
    {
        return match ($this) {
            self::Cover => 'Foto sampul',
            self::Groom => 'Foto mempelai pria',
            self::Bride => 'Foto mempelai wanita',
            self::Gallery => 'Galeri',
            self::Story => 'Foto cerita',
            self::Og => 'Gambar pratinjau',
        };
    }
}
