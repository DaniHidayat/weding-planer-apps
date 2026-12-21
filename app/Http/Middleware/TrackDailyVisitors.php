<?php

namespace App\Http\Middleware;

use App\Support\Country;
use App\Support\Device;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackDailyVisitors
{
    private const COOKIE_NAME = 'bn_visitor_id';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('get') || $request->user() !== null || ! $response->isSuccessful()) {
            return $response;
        }

        $visitorId = $request->cookie(self::COOKIE_NAME);
        if (! is_string($visitorId) || ! Str::isUuid($visitorId)) {
            $visitorId = (string) Str::uuid();
        }

        $referrer = $request->headers->get('referer');
        $referrer = is_string($referrer) && $referrer !== '' ? Str::limit($referrer, 255, '') : null;

        $now = now();
        $visitorHash = hash_hmac('sha256', $visitorId, (string) config('app.key'));
        $source = $this->detectSource($request, $referrer);
        $device = Device::fromRequest($request);
        DB::table('daily_visitors')->insertOrIgnore([
            'visitor_date' => $now->toDateString(),
            'visitor_hash' => $visitorHash,
            'source' => $source,
            'referrer' => $referrer,
            'country' => Country::fromRequest($request),
            'device_type' => $device['type'],
            'device_os' => $device['os'],
            'device_browser' => $device['browser'],
            'device_brand' => $device['brand'],
            'created_at' => $now,
        ]);
        DB::table('visitor_visits')->insert([
            'visited_at' => $now,
            'visitor_date' => $now->toDateString(),
            'visitor_hash' => $visitorHash,
            'source' => $source,
            'device_type' => $device['type'],
            'device_os' => $device['os'],
            'device_browser' => $device['browser'],
            'device_brand' => $device['brand'],
            'created_at' => $now,
        ]);

        $response->headers->setCookie(cookie(
            self::COOKIE_NAME,
            $visitorId,
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $response;
    }

    private function detectSource(Request $request, ?string $referrer): string
    {
        $utmSource = Str::lower(trim((string) $request->query('utm_source', '')));
        $referrerHost = Str::lower((string) parse_url((string) $referrer, PHP_URL_HOST));
        $referrerHost = (string) preg_replace('/^www\./', '', $referrerHost);
        $appHost = (string) preg_replace('/^www\./', '', Str::lower((string) parse_url((string) config('app.url'), PHP_URL_HOST)));

        if (in_array($referrerHost, array_filter([$appHost, 'localhost', '127.0.0.1']), true)) {
            $referrerHost = '';
        }

        if ($utmSource !== '') {
            if (in_array($utmSource, ['direct', 'langsung'], true)) {
                return 'Langsung';
            }

            return match (true) {
                Str::contains($utmSource, 'instagram') || in_array($utmSource, ['ig', 'insta'], true) => 'Instagram',
                Str::contains($utmSource, 'tiktok') => 'TikTok',
                Str::contains($utmSource, 'facebook') || in_array($utmSource, ['fb', 'meta'], true) => 'Facebook',
                Str::contains($utmSource, 'whatsapp') || in_array($utmSource, ['wa', 'waba'], true) => 'WhatsApp',
                Str::contains($utmSource, 'youtube') || $utmSource === 'yt' => 'YouTube',
                Str::contains($utmSource, 'twitter') || in_array($utmSource, ['x', 'xcom'], true) => 'X / Twitter',
                Str::contains($utmSource, 'pinterest') => 'Pinterest',
                Str::contains($utmSource, 'google') => 'Google',
                Str::contains($utmSource, 'bing') => 'Bing',
                Str::contains($utmSource, ['email', 'newsletter', 'mailchimp']) => 'Email',
                default => Str::title(str_replace(['_', '-'], ' ', $utmSource)),
            };
        }

        $appSources = [
            'com.instagram.android' => 'Instagram',
            'com.zhiliaoapp.musically' => 'TikTok',
            'com.ss.android.ugc.trill' => 'TikTok',
            'com.facebook.katana' => 'Facebook',
            'com.facebook.orca' => 'Facebook',
            'com.whatsapp' => 'WhatsApp',
            'com.twitter.android' => 'X / Twitter',
        ];

        foreach ($appSources as $package => $label) {
            if (str_contains(Str::lower((string) $referrer), $package)) {
                return $label;
            }
        }

        if ($referrerHost === '') {
            return 'Langsung';
        }

        $domains = [
            'Google' => ['google.com', 'google.co.id', 'google.co.uk', 'googleapis.com'],
            'TikTok' => ['tiktok.com'],
            'Instagram' => ['instagram.com', 'ig.me'],
            'Facebook' => ['facebook.com', 'fb.com', 'fb.me', 'fb.watch'],
            'WhatsApp' => ['wa.me', 'whatsapp.com'],
            'YouTube' => ['youtube.com', 'youtu.be'],
            'X / Twitter' => ['x.com', 'twitter.com', 't.co'],
            'Pinterest' => ['pinterest.com', 'pin.it'],
            'Bing' => ['bing.com'],
        ];

        foreach ($domains as $label => $hosts) {
            foreach ($hosts as $host) {
                if ($referrerHost === $host || str_ends_with($referrerHost, '.'.$host)) {
                    return $label;
                }
            }
        }

        return $referrerHost;
    }
}
