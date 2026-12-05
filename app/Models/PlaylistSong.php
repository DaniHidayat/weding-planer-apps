<?php

namespace App\Models;

class PlaylistSong extends WeddingOwnedModel
{
    protected $fillable = ['title', 'artist', 'moment', 'url', 'sort_order'];

    public function youtubeThumbnailUrl(): ?string
    {
        $url = $this->url;
        if (! is_string($url) || $url === '') {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts) || ! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $videoId = null;

        if ($host === 'youtu.be') {
            $videoId = trim($parts['path'] ?? '', '/');
        } elseif (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'music.youtube.com'], true)) {
            parse_str($parts['query'] ?? '', $query);
            $videoId = $query['v'] ?? null;

            if (! is_string($videoId) && preg_match('~^/(?:shorts|embed)/([A-Za-z0-9_-]{11})(?:/|$)~', $parts['path'] ?? '', $matches)) {
                $videoId = $matches[1];
            }
        }

        if (! is_string($videoId) || preg_match('/^[A-Za-z0-9_-]{11}$/', $videoId) !== 1) {
            return null;
        }

        return "https://img.youtube.com/vi/{$videoId}/mqdefault.jpg";
    }
}
