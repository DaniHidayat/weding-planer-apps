<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class FirebaseConfig
{
    private const SETTING_KEYS = [
        'firebase_api_key',
        'firebase_auth_domain',
        'firebase_project_id',
        'firebase_messaging_sender_id',
        'firebase_app_id',
        'firebase_vapid_key',
        'firebase_service_account_json',
        'firebase_server_key',
    ];

    public static function settings(): array
    {
        return DB::table('app_settings')
            ->whereIn('key', self::SETTING_KEYS)
            ->pluck('value', 'key')
            ->all();
    }

    public static function webConfig(array $settings = []): ?array
    {
        $settings = $settings ?: self::settings();
        $config = [
            'apiKey' => trim((string) ($settings['firebase_api_key'] ?? '')),
            'authDomain' => trim((string) ($settings['firebase_auth_domain'] ?? '')),
            'projectId' => trim((string) ($settings['firebase_project_id'] ?? '')),
            'messagingSenderId' => trim((string) ($settings['firebase_messaging_sender_id'] ?? '')),
            'appId' => trim((string) ($settings['firebase_app_id'] ?? '')),
            'vapidKey' => trim((string) ($settings['firebase_vapid_key'] ?? '')),
        ];

        foreach (['apiKey', 'projectId', 'messagingSenderId', 'appId', 'vapidKey'] as $required) {
            if ($config[$required] === '') {
                return null;
            }
        }

        return $config;
    }

    public static function serviceAccount(array $settings = []): ?array
    {
        $settings = $settings ?: self::settings();
        $raw = trim((string) ($settings['firebase_service_account_json'] ?? ''));
        if ($raw === '') {
            return null;
        }
        $decoded = json_decode($raw, true);

        if (! is_array($decoded)
            || blank($decoded['client_email'] ?? null)
            || blank($decoded['private_key'] ?? null)
            || blank($decoded['project_id'] ?? null)) {
            return null;
        }

        return $decoded;
    }

    public static function serverKey(array $settings = []): string
    {
        $settings = $settings ?: self::settings();

        return trim((string) ($settings['firebase_server_key'] ?? ''));
    }

    public static function configured(): bool
    {
        $settings = self::settings();

        return self::serviceAccount($settings) !== null || self::serverKey($settings) !== '';
    }

    public static function adminSettings(): array
    {
        $settings = self::settings();

        return [
            'api_key' => (string) ($settings['firebase_api_key'] ?? ''),
            'auth_domain' => (string) ($settings['firebase_auth_domain'] ?? ''),
            'project_id' => (string) ($settings['firebase_project_id'] ?? ''),
            'messaging_sender_id' => (string) ($settings['firebase_messaging_sender_id'] ?? ''),
            'app_id' => (string) ($settings['firebase_app_id'] ?? ''),
            'vapid_key' => (string) ($settings['firebase_vapid_key'] ?? ''),
            'service_account_json' => (string) ($settings['firebase_service_account_json'] ?? ''),
            'server_key' => (string) ($settings['firebase_server_key'] ?? ''),
        ];
    }
}
