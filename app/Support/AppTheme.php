<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

class AppTheme
{
    protected static ?string $resolvedKey = null;

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function themes(): array
    {
        return (array) config('app_themes.themes', []);
    }

    public static function defaultKey(): string
    {
        $fallback = (string) config('app_themes.default', 'second');

        return array_key_exists($fallback, self::themes()) ? $fallback : (string) array_key_first(self::themes());
    }

    public static function currentKey(): string
    {
        if (self::$resolvedKey !== null) {
            return self::$resolvedKey;
        }

        try {
            $value = DB::table('app_settings')->where('key', 'app_theme')->value('value');
        } catch (Throwable) {
            $value = null;
        }

        $themes = self::themes();
        $key = is_string($value) && array_key_exists($value, $themes) ? $value : self::defaultKey();

        return self::$resolvedKey = $key;
    }

    /**
     * @return array<string, mixed>
     */
    public static function current(): array
    {
        $key = self::currentKey();
        $themes = self::themes();

        return ['key' => $key] + $themes[$key];
    }

    /**
     * Variabel CSS untuk palet terpilih, termasuk pemetaan ke variabel lama
     * (--sage, --cream, dan lainnya) agar seluruh halaman ikut berubah.
     *
     * @return array<string, string>
     */
    public static function cssVariables(?string $key = null): array
    {
        $themes = self::themes();
        $key ??= self::currentKey();
        $theme = $themes[$key] ?? $themes[self::defaultKey()];
        $palette = $theme['palette'] ?? [];

        $variables = [];

        foreach (($palette['primary'] ?? []) as $shade => $hex) {
            $variables['--theme-primary-'.$shade] = $hex;
        }

        foreach (($palette['accent'] ?? []) as $accent) {
            $variables['--theme-accent-'.strtolower((string) ($accent['name'] ?? 'accent'))] = (string) ($accent['hex'] ?? '');
        }

        $neutralKeys = [
            'Background' => 'bg',
            'Surface' => 'surface',
            'Border' => 'border',
            'Teks sekunder' => 'text-secondary',
            'Teks utama' => 'text-primary',
        ];

        foreach (($palette['neutral'] ?? []) as $neutral) {
            $name = (string) ($neutral['name'] ?? '');
            if (isset($neutralKeys[$name])) {
                $variables['--theme-'.$neutralKeys[$name]] = (string) ($neutral['hex'] ?? '');
            }
        }

        $statusKeys = [
            'Sukses' => 'success',
            'Peringatan' => 'warning',
            'Error' => 'error',
            'Info' => 'info',
        ];

        foreach (($palette['status'] ?? []) as $status) {
            $name = (string) ($status['name'] ?? '');
            if (isset($statusKeys[$name])) {
                $variables['--theme-'.$statusKeys[$name]] = (string) ($status['hex'] ?? '');
            }
        }

        foreach (($theme['css_variables'] ?? []) as $name => $value) {
            $variables[$name] = (string) $value;
        }

        return $variables;
    }

    public static function flush(): void
    {
        self::$resolvedKey = null;
    }
}
