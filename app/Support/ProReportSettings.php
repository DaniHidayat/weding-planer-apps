<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class ProReportSettings
{
    public const KEYS = [
        'pro_report_price',
        'pro_report_payment_instructions',
        'pro_report_whatsapp_number',
    ];

    /**
     * @return array{price: int, payment_instructions: string, whatsapp_number: string}
     */
    public static function current(): array
    {
        $settings = DB::table('app_settings')
            ->whereIn('key', self::KEYS)
            ->pluck('value', 'key');

        $priceDigits = preg_replace('/\D+/', '', (string) $settings->get('pro_report_price', '')) ?? '';

        return [
            'price' => $priceDigits === '' ? 0 : (int) $priceDigits,
            'payment_instructions' => trim((string) $settings->get('pro_report_payment_instructions', '')),
            'whatsapp_number' => trim((string) $settings->get('pro_report_whatsapp_number', '')),
        ];
    }

    public static function whatsappUrl(string $number, string $message): string
    {
        $digits = preg_replace('/\D+/', '', trim($number)) ?? '';

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (strlen($digits) < 9) {
            return '';
        }

        return 'https://wa.me/'.$digits.'?text='.rawurlencode($message);
    }

    public static function priceLabel(int $price): ?string
    {
        return $price > 0
            ? 'Rp '.number_format($price, 0, ',', '.')
            : null;
    }
}
