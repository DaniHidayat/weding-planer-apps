<?php

namespace App\Services;

use App\Models\Invitation;
use Illuminate\Support\Str;

class SlugService
{
    public const MIN_LENGTH = 3;

    public const MAX_LENGTH = 40;

    /**
     * Slugs that must never be used because they collide with application
     * routes or look like infrastructure paths.
     *
     * @var array<int, string>
     */
    public const RESERVED = [
        'admin', 'api', 'app', 'login', 'logout', 'register', 'guests', 'guest',
        't', 'u', 'demo', 'storage', 'build', 'assets', 'css', 'js', 'images',
        'dashboard', 'timeline', 'scenarios', 'budget', 'savings', 'gifts',
        'documents', 'vendors', 'rundown', 'playlist', 'onboarding', 'terms',
        'privacy', 'sitemap', 'robots', 'favicon', 'invitation', 'invitations',
    ];

    public function normalize(string $value): string
    {
        $slug = Str::lower(Str::ascii(trim($value)));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');

        return Str::limit($slug, self::MAX_LENGTH, '');
    }

    public function generate(string $base, ?string $ignore = null): string
    {
        $slug = $this->normalize($base);

        if (mb_strlen($slug) < self::MIN_LENGTH) {
            $slug = 'undangan';
        }

        if (! $this->isAvailable($slug, $ignore)) {
            $slug = Str::limit($slug, self::MAX_LENGTH - 5, '');
            $candidate = $slug.'-'.Str::lower(Str::random(4));

            while (! $this->isAvailable($candidate, $ignore)) {
                $candidate = $slug.'-'.Str::lower(Str::random(4));
            }

            return $candidate;
        }

        return $slug;
    }

    public function isValid(string $slug): bool
    {
        $length = mb_strlen($slug);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            return false;
        }

        if ($this->isReserved($slug)) {
            return false;
        }

        return preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $slug) === 1;
    }

    public function isReserved(string $slug): bool
    {
        return in_array(Str::lower($slug), self::RESERVED, true);
    }

    public function isAvailable(string $slug, ?string $ignore = null): bool
    {
        if (! $this->isValid($slug)) {
            return false;
        }

        return ! Invitation::withoutGlobalScopes()
            ->where('slug', $slug)
            ->when($ignore !== null, fn ($query) => $query->whereKeyNot($ignore))
            ->exists();
    }
}
