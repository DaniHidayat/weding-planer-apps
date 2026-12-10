<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationMusicTrack;
use Illuminate\Support\Facades\Storage;

class InvitationMusicResolver
{
    /**
     * @return array<string, string>|null
     */
    public function resolve(Invitation $invitation): ?array
    {
        $storedMusic = $invitation->music;
        $music = is_array($storedMusic) ? $storedMusic : [];
        $trackId = $music['track_id'] ?? null;

        if (is_string($trackId) && $trackId !== '') {
            $track = InvitationMusicTrack::query()
                ->whereKey($trackId)
                ->where('is_active', true)
                ->first();

            if (! $track || ! Storage::disk('public')->exists($track->file_path)) {
                return null;
            }

            return [
                'provider' => 'audio',
                'url' => Storage::disk('public')->url($track->file_path),
                'title' => $track->title,
                'artist' => $track->artist,
            ];
        }

        $filePath = $music['file_path'] ?? null;
        if (
            ($music['provider'] ?? null) !== 'audio'
            || ! is_string($filePath)
            || ! $this->isOwnedMusicFile($invitation, $filePath)
            || ! Storage::disk('public')->exists($filePath)
        ) {
            return null;
        }

        return [
            'provider' => 'audio',
            'url' => Storage::disk('public')->url($filePath),
            'title' => (string) ($music['title'] ?? ''),
            'artist' => (string) ($music['artist'] ?? ''),
        ];
    }

    private function isOwnedMusicFile(Invitation $invitation, string $filePath): bool
    {
        $prefix = "invitations/{$invitation->wedding_id}/{$invitation->id}/music/";
        if (! str_starts_with($filePath, $prefix)) {
            return false;
        }

        return preg_match('/^[a-f0-9-]{36}\.(?:mp3|m4a|aac|ogg|wav)$/i', substr($filePath, strlen($prefix))) === 1;
    }
}
