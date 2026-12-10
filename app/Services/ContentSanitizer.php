<?php

namespace App\Services;

class ContentSanitizer
{
    /**
     * Keys that must contain an absolute HTTPS URL.
     */
    private const URL_KEYS = [
        'url', 'map_url', 'livestream_url', 'purchase_url', 'reference_url',
    ];

    /**
     * Maximum length per known text key. Unknown text keys fall back to 600.
     */
    private const LIMITS = [
        'language' => 5,
        'religion' => 30,
        'nickname' => 80,
        'full_name' => 120,
        'child_order' => 60,
        'father' => 120,
        'mother' => 120,
        'greeting' => 160,
        'text' => 600,
        'source' => 120,
        'title' => 100,
        'date_label' => 40,
        'venue' => 120,
        'address' => 300,
        'note' => 200,
        'timezone' => 40,
        'bank' => 60,
        'holder' => 120,
        'name' => 80,
        'shipping_address' => 300,
        'signature' => 160,
        'message' => 300,
        'deadline' => 10,
    ];

    /**
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function sanitizeContent(array $content): array
    {
        /** @var array<string, mixed> $sanitized */
        $sanitized = $this->sanitizeValue($content);

        return $sanitized;
    }

    /**
     * Restore the string shape of optional text fields after Laravel converts
     * empty request values to null. Nullable non-text fields remain null.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public function normalizeEmptyTextFields(array $content): array
    {
        /** @var array<string, mixed> $normalized */
        $normalized = $this->normalizeEmptyTextValue($content);

        return $normalized;
    }

    public function sanitizeText(?string $value, int $maxLength = 600): string
    {
        $clean = strip_tags((string) $value);
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $clean) ?? '';
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? '';
        $clean = trim($clean);

        return mb_substr($clean, 0, $maxLength);
    }

    public function sanitizeUrl(?string $value): string
    {
        $url = trim((string) $value);

        if ($url === '' || preg_match('#^https://#i', $url) !== 1) {
            return '';
        }

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return '';
        }

        return mb_substr($url, 0, 2048);
    }

    public function sanitizeAccountNumber(?string $value): string
    {
        $number = preg_replace('/[^0-9\- ]/', '', (string) $value) ?? '';

        return trim(mb_substr($number, 0, 40));
    }

    private function sanitizeValue(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $childKey => $childValue) {
                $result[$childKey] = $this->sanitizeValue(
                    $childValue,
                    is_string($childKey) ? $childKey : null,
                );
            }

            return $result;
        }

        if (! is_string($value)) {
            return $value;
        }

        if ($key !== null && in_array($key, self::URL_KEYS, true)) {
            return $this->sanitizeUrl($value);
        }

        if ($key === 'number') {
            return $this->sanitizeAccountNumber($value);
        }

        return $this->sanitizeText($value, self::LIMITS[$key] ?? 600);
    }

    private function normalizeEmptyTextValue(mixed $value, ?string $key = null): mixed
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $childKey => $childValue) {
                $result[$childKey] = $this->normalizeEmptyTextValue(
                    $childValue,
                    is_string($childKey) ? $childKey : null,
                );
            }

            return $result;
        }

        if ($value === null && $key !== null && (
            (array_key_exists($key, self::LIMITS) && $key !== 'deadline')
            || in_array($key, self::URL_KEYS, true)
            || in_array($key, ['date', 'start_time', 'end_time'], true)
        )) {
            return '';
        }

        return $value;
    }
}
