<?php

namespace App\Support;

use Illuminate\Http\Request;
use Throwable;

class Country
{
    public const LOCAL = 'LOKAL';

    /**
     * Deteksi kode negara dari header CDN/proxy (Cloudflare, Vercel, CloudFront,
     * App Engine) tanpa layanan eksternal. Mengembalikan null bila tidak diketahui.
     */
    public static function fromRequest(Request $request): ?string
    {
        $headers = [
            'CF-IPCountry',
            'X-Vercel-IP-Country',
            'CloudFront-Viewer-Country',
            'X-Appengine-Country',
            'True-Client-IP-Country',
            'X-Country-Code',
        ];

        foreach ($headers as $header) {
            $value = strtoupper(trim((string) $request->headers->get($header, '')));
            if ($value === '' || in_array($value, ['XX', 'T1', 'ZZ'], true)) {
                continue;
            }
            if (preg_match('/^[A-Z]{2}$/', $value) === 1) {
                return $value;
            }
        }

        $ip = (string) $request->ip();
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return self::LOCAL;
        }

        return null;
    }

    public static function label(?string $code): string
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return 'Tidak diketahui';
        }

        if ($code === self::LOCAL) {
            return 'Lokal';
        }

        if (preg_match('/^[A-Z]{2}$/', $code) === 1) {
            try {
                // Argumen pertama adalah locale yang memuat region (mis. "und_ID"),
                // argumen kedua adalah bahasa tampilan. Sebelumnya terbalik:
                // region selalu "id_ID" dan kode negara dipakai sebagai bahasa,
                // sehingga "NL" tampil sebagai "Indonesië", "PL" -> "Indonezja", dst.
                $name = \Locale::getDisplayRegion('und_'.$code, 'id_ID');
                if (is_string($name) && $name !== '' && strtoupper($name) !== $code) {
                    return $name;
                }
            } catch (Throwable) {
                // Abaikan bila ekstensi intl tidak tersedia.
            }
        }

        return $code;
    }
}
