<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MidtransSettings
{
    public const MODE_SANDBOX = 'sandbox';

    public const MODE_PRODUCTION = 'production';

    public const MODES = [
        self::MODE_SANDBOX,
        self::MODE_PRODUCTION,
    ];

    public const KEYS = [
        'midtrans_mode',
        'midtrans_server_key',
        'midtrans_client_key',
        'midtrans_keys_mode',
        'midtrans_payment_enabled',
    ];

    /**
     * Safe settings for the admin page and public props. Never includes the Server Key.
     *
     * @return array{
     *     mode: string,
     *     keys_mode: string|null,
     *     client_key: string,
     *     server_key_set: bool,
     *     server_key_readable: bool,
     *     server_key_last_four: string|null,
     *     payment_enabled: bool,
     *     configured: bool
     * }
     */
    public static function current(): array
    {
        $raw = self::raw();
        $serverKey = self::decryptServerKey($raw['server_key']);
        $configured = $serverKey !== null
            && $raw['client_key'] !== ''
            && $raw['keys_mode'] === $raw['mode'];

        return [
            'mode' => $raw['mode'],
            'keys_mode' => $raw['keys_mode'],
            'client_key' => $raw['client_key'],
            'server_key_set' => $raw['server_key'] !== '',
            'server_key_readable' => $serverKey !== null,
            'server_key_last_four' => $serverKey !== null ? substr($serverKey, -4) : null,
            'payment_enabled' => $raw['payment_enabled'],
            'configured' => $configured,
        ];
    }

    public static function mode(): string
    {
        return self::raw()['mode'];
    }

    public static function keysMode(): string
    {
        $raw = self::raw();

        return $raw['keys_mode'] ?? $raw['mode'];
    }

    public static function isPaymentEnabled(): bool
    {
        return self::raw()['payment_enabled'];
    }

    public static function isConfigured(): bool
    {
        return self::current()['configured'];
    }

    public static function isPurchaseAvailable(): bool
    {
        return self::isConfigured()
            && self::isPaymentEnabled()
            && ProReportSettings::current()['price'] >= 1000;
    }

    /**
     * Safe browser-facing Midtrans config. Never includes the Server Key.
     *
     * @return array{available: bool, mode: string, client_key: string, snap_js_url: string}
     */
    public static function publicConfig(): array
    {
        $available = self::isPurchaseAvailable();
        $mode = self::mode();

        return [
            'available' => $available,
            'mode' => $mode,
            'client_key' => $available ? self::clientKey() : '',
            'snap_js_url' => self::snapJsUrl($mode),
        ];
    }

    public static function snapJsUrl(?string $mode = null): string
    {
        $mode ??= self::mode();

        return $mode === self::MODE_PRODUCTION
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    public static function serverKeyForMode(string $mode): ?string
    {
        if (! in_array($mode, self::MODES, true)) {
            return null;
        }

        $raw = self::raw();
        if ($raw['keys_mode'] !== $mode) {
            return null;
        }

        return self::decryptServerKey($raw['server_key']);
    }

    public static function clientKey(): string
    {
        $raw = self::raw();

        return $raw['keys_mode'] === $raw['mode'] ? $raw['client_key'] : '';
    }

    public static function encryptServerKey(string $serverKey): string
    {
        return Crypt::encryptString(trim($serverKey));
    }

    public static function persist(string $mode, ?string $serverKey, string $clientKey, bool $paymentEnabled): void
    {
        if (! in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('Mode Midtrans tidak valid.');
        }

        $raw = self::raw();
        $modeChanged = self::keysMode() !== $mode;

        if ($modeChanged && ($serverKey === null || trim($serverKey) === '' || trim($clientKey) === '')) {
            throw new InvalidArgumentException('Kedua key wajib diisi ulang saat mode berubah.');
        }

        $storedServerKey = $raw['server_key'];
        if ($serverKey !== null && trim($serverKey) !== '') {
            $storedServerKey = self::encryptServerKey($serverKey);
        }

        $now = now();
        $values = [
            'midtrans_mode' => $mode,
            'midtrans_server_key' => $storedServerKey,
            'midtrans_client_key' => trim($clientKey),
            'midtrans_keys_mode' => $mode,
            'midtrans_payment_enabled' => $paymentEnabled ? '1' : '0',
        ];

        $rows = collect($values)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();

        DB::table('app_settings')->upsert($rows, ['key'], ['value', 'updated_at']);
    }

    /**
     * @return array{
     *     mode: string,
     *     server_key: string,
     *     client_key: string,
     *     keys_mode: string|null,
     *     payment_enabled: bool
     * }
     */
    private static function raw(): array
    {
        $settings = DB::table('app_settings')
            ->whereIn('key', self::KEYS)
            ->pluck('value', 'key');

        $mode = (string) $settings->get('midtrans_mode', self::MODE_SANDBOX);
        if (! in_array($mode, self::MODES, true)) {
            $mode = self::MODE_SANDBOX;
        }

        $keysMode = (string) $settings->get('midtrans_keys_mode', '');
        if (! in_array($keysMode, self::MODES, true)) {
            $keysMode = null;
        }

        return [
            'mode' => $mode,
            'server_key' => trim((string) $settings->get('midtrans_server_key', '')),
            'client_key' => trim((string) $settings->get('midtrans_client_key', '')),
            'keys_mode' => $keysMode,
            'payment_enabled' => (string) $settings->get('midtrans_payment_enabled', '0') === '1',
        ];
    }

    private static function decryptServerKey(string $encrypted): ?string
    {
        $encrypted = trim($encrypted);
        if ($encrypted === '') {
            return null;
        }

        try {
            $plain = trim(Crypt::decryptString($encrypted));
        } catch (DecryptException) {
            return null;
        }

        return $plain === '' ? null : $plain;
    }
}
