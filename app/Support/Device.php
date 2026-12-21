<?php

namespace App\Support;

use Illuminate\Http\Request;

class Device
{
    /**
     * Deteksi jenis perangkat, sistem operasi, browser, dan merek dari User-Agent.
     *
     * @return array{type: ?string, os: ?string, browser: ?string, brand: ?string}
     */
    public static function fromRequest(Request $request): array
    {
        return self::parse($request->userAgent());
    }

    /**
     * @return array{type: ?string, os: ?string, browser: ?string, brand: ?string}
     */
    public static function parse(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);

        if ($ua === '') {
            return ['type' => null, 'os' => null, 'browser' => null, 'brand' => null];
        }

        if (self::isBot($ua)) {
            return ['type' => 'bot', 'os' => null, 'browser' => null, 'brand' => null];
        }

        return [
            'type' => self::detectType($ua),
            'os' => self::detectOs($ua),
            'browser' => self::detectBrowser($ua),
            'brand' => self::detectBrand($ua),
        ];
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            'mobile' => 'Mobile',
            'tablet' => 'Tablet',
            'desktop' => 'Desktop',
            'bot' => 'Bot / Crawler',
            default => 'Tidak diketahui',
        };
    }

    public static function osLabel(?string $os): string
    {
        return match ($os) {
            'android' => 'Android',
            'ios' => 'iOS',
            'windows' => 'Windows',
            'macos' => 'macOS',
            'chromeos' => 'ChromeOS',
            'linux' => 'Linux',
            default => 'Tidak diketahui',
        };
    }

    public static function browserLabel(?string $browser): string
    {
        return match ($browser) {
            'chrome' => 'Google Chrome',
            'safari' => 'Safari',
            'edge' => 'Microsoft Edge',
            'firefox' => 'Mozilla Firefox',
            'samsung' => 'Samsung Internet',
            'opera' => 'Opera',
            'instagram' => 'Instagram',
            'facebook' => 'Facebook',
            'whatsapp' => 'WhatsApp',
            'tiktok' => 'TikTok',
            'line' => 'LINE',
            'webview' => 'WebView',
            default => 'Tidak diketahui',
        };
    }

    public static function brandLabel(?string $brand): string
    {
        return match ($brand) {
            'apple' => 'Apple',
            'samsung' => 'Samsung',
            'xiaomi' => 'Xiaomi',
            'oppo' => 'OPPO',
            'vivo' => 'vivo',
            'realme' => 'realme',
            'huawei' => 'Huawei',
            'honor' => 'Honor',
            'oneplus' => 'OnePlus',
            'google' => 'Google',
            'motorola' => 'Motorola',
            'nokia' => 'Nokia',
            'sony' => 'Sony',
            'asus' => 'ASUS',
            'lenovo' => 'Lenovo',
            'infinix' => 'Infinix',
            'tecno' => 'TECNO',
            'itel' => 'itel',
            default => 'Tidak diketahui',
        };
    }

    private static function isBot(string $ua): bool
    {
        return preg_match(
            '/(googlebot|bingbot|yandexbot|duckduckbot|baiduspider|applebot|ahrefsbot|semrushbot|mj12bot|dotbot|petalbot|bytespider|facebookexternalhit|facebot|twitterbot|linkedinbot|embedly|slackbot|telegrambot|discordbot|crawler|spider|slurp|curl\/|wget\/|python-requests|go-http-client|okhttp|axios\/|headlesschrome|phantomjs|lighthouse|pagespeed|pingdom|uptimerobot)/i',
            $ua,
        ) === 1;
    }

    private static function detectType(string $ua): ?string
    {
        $isAndroid = preg_match('/android/i', $ua) === 1;
        $hasMobileToken = preg_match('/mobile|mobi|iphone|ipod|windows phone|iemobile|opera mini|blackberry|bb10|webos/i', $ua) === 1;

        if (preg_match('/ipad|tablet|playbook|silk|kindle|nexus (7|9|10)|sm-[tx]\d|lenovo tab|\btab\d/i', $ua) === 1) {
            return 'tablet';
        }

        if ($hasMobileToken || ($isAndroid && preg_match('/android.*mobile/i', $ua) === 1)) {
            return 'mobile';
        }

        if ($isAndroid) {
            return 'tablet';
        }

        if (preg_match('/windows nt|macintosh|mac os x|x11|linux|cros|freebsd|openbsd|sunos/i', $ua) === 1) {
            return 'desktop';
        }

        return null;
    }

    private static function detectOs(string $ua): ?string
    {
        return match (true) {
            preg_match('/iphone|ipad|ipod|cpu os \d/i', $ua) === 1 => 'ios',
            preg_match('/android/i', $ua) === 1 => 'android',
            preg_match('/cros/i', $ua) === 1 => 'chromeos',
            preg_match('/windows nt|windows phone/i', $ua) === 1 => 'windows',
            preg_match('/macintosh|mac os x/i', $ua) === 1 => 'macos',
            preg_match('/linux|x11|ubuntu|fedora|debian/i', $ua) === 1 => 'linux',
            default => null,
        };
    }

    private static function detectBrowser(string $ua): ?string
    {
        return match (true) {
            preg_match('/instagram/i', $ua) === 1 => 'instagram',
            preg_match('/\bFBAN|\bFBAV|FB_IAB|FBIOS/i', $ua) === 1 => 'facebook',
            preg_match('/whatsapp/i', $ua) === 1 => 'whatsapp',
            preg_match('/musical_ly|bytedancewebview|tiktok|trill/i', $ua) === 1 => 'tiktok',
            preg_match('/\bLine\//i', $ua) === 1 => 'line',
            preg_match('/EdgA?\/|EdgiOS\/|Edge\//i', $ua) === 1 => 'edge',
            preg_match('/OPR\/|Opera/i', $ua) === 1 => 'opera',
            preg_match('/SamsungBrowser/i', $ua) === 1 => 'samsung',
            preg_match('/Firefox\/|FxiOS\//i', $ua) === 1 => 'firefox',
            preg_match('/CriOS\/|Chrome\/|Chromium\//i', $ua) === 1 => 'chrome',
            preg_match('/Safari\//i', $ua) === 1 => 'safari',
            preg_match('/; wv\)/i', $ua) === 1 => 'webview',
            default => null,
        };
    }

    private static function detectBrand(string $ua): ?string
    {
        return match (true) {
            preg_match('/iphone|ipad|ipod|macintosh|mac os x/i', $ua) === 1 => 'apple',
            preg_match('/samsung|sm-[a-z]\d/i', $ua) === 1 => 'samsung',
            preg_match('/xiaomi|redmi|poco|\bmi \d|\bmi note|\bmi play|\bmi max|\bmi a\d/i', $ua) === 1 => 'xiaomi',
            preg_match('/\boppo\b|CPH\d+/i', $ua) === 1 => 'oppo',
            preg_match('/\bvivo\b/i', $ua) === 1 => 'vivo',
            preg_match('/realme/i', $ua) === 1 => 'realme',
            preg_match('/honor/i', $ua) === 1 => 'honor',
            preg_match('/huawei/i', $ua) === 1 => 'huawei',
            preg_match('/oneplus/i', $ua) === 1 => 'oneplus',
            preg_match('/pixel/i', $ua) === 1 => 'google',
            preg_match('/motorola|\bmoto\b|\bXT\d{4}/i', $ua) === 1 => 'motorola',
            preg_match('/\bnokia\b/i', $ua) === 1 => 'nokia',
            preg_match('/sony|xperia/i', $ua) === 1 => 'sony',
            preg_match('/asus|zenfone|ROG Phone/i', $ua) === 1 => 'asus',
            preg_match('/lenovo|\bTB-\d|\bYT-\d/i', $ua) === 1 => 'lenovo',
            preg_match('/infinix/i', $ua) === 1 => 'infinix',
            preg_match('/tecno/i', $ua) === 1 => 'tecno',
            preg_match('/\bitel\b/i', $ua) === 1 => 'itel',
            default => null,
        };
    }
}
