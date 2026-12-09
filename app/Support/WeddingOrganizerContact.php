<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class WeddingOrganizerContact
{
    public static function current(): array
    {
        $settings = DB::table('app_settings')
            ->whereIn('key', [
                'organizer_contact_name',
                'organizer_contact_email',
                'organizer_whatsapp_number',
                'organizer_notification_email',
            ])
            ->pluck('value', 'key');

        $phone = trim((string) $settings->get('organizer_whatsapp_number', ''));
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        $contactEmail = trim((string) $settings->get('organizer_contact_email', ''));
        $contactName = trim((string) $settings->get('organizer_contact_name', ''));

        return [
            'name' => $contactName,
            'email' => $contactEmail,
            'notificationEmail' => trim((string) $settings->get('organizer_notification_email', '')) ?: $contactEmail,
            'whatsappUrl' => strlen($digits) >= 9
                ? 'https://wa.me/'.$digits.'?text='.rawurlencode('Halo, saya ingin bertanya tentang lisensi Wedding Organizer Bismillah Nikah.')
                : '',
            'ready' => $contactName !== ''
                && filter_var($contactEmail, FILTER_VALIDATE_EMAIL) !== false,
        ];
    }
}
