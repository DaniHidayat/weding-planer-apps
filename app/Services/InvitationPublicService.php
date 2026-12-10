<?php

namespace App\Services;

use App\Enums\InvitationStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use Illuminate\Support\Facades\Cache;

class InvitationPublicService
{
    public const CACHE_PREFIX = 'invitation-public:';

    public function find(string $slug): ?Invitation
    {
        return Invitation::withoutGlobalScopes()
            ->with('template')
            ->where('slug', $slug)
            ->first();
    }

    public function status(Invitation $invitation): ?InvitationStatusEnum
    {
        return $invitation->status instanceof InvitationStatusEnum
            ? $invitation->status
            : InvitationStatusEnum::tryFrom((string) $invitation->status);
    }

    /**
     * The public page only ever reads the published snapshot. The snapshot is
     * cached and explicitly invalidated by InvitationPublisher.
     *
     * @return array<string, mixed>|null
     */
    public function snapshot(Invitation $invitation): ?array
    {
        $snapshot = Cache::remember(
            self::cacheKey($invitation),
            now()->addHours(6),
            fn (): mixed => $invitation->published_snapshot,
        );

        return is_array($snapshot) ? $snapshot : null;
    }

    public function guest(Invitation $invitation, ?string $token): ?Guest
    {
        if ($token === null || $token === '') {
            return null;
        }

        return Guest::withoutGlobalScopes()
            ->where('wedding_id', $invitation->wedding_id)
            ->where('invite_token', $token)
            ->first();
    }

    public function guestName(?Guest $guest, ?string $queryName): string
    {
        if ($guest instanceof Guest && trim($guest->name) !== '') {
            return $guest->name;
        }

        $clean = app(ContentSanitizer::class)->sanitizeText($queryName, 60);

        return $clean !== '' ? $clean : 'Tamu Undangan';
    }

    public static function cacheKey(Invitation $invitation): string
    {
        return self::CACHE_PREFIX.$invitation->id;
    }

    public function forget(Invitation $invitation): void
    {
        Cache::forget(self::cacheKey($invitation));
    }
}
