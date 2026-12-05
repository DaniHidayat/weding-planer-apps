<?php

namespace App\Services;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HttpOtpSender implements OtpSender
{
    public function send(string $phone, string $code): void
    {
        $endpoint = (string) config('services.otp.endpoint');
        $token = (string) config('services.otp.token');

        if ($endpoint === '' || $token === '') {
            throw new RuntimeException('OTP_ENDPOINT and OTP_API_TOKEN must be configured for the HTTP OTP driver.');
        }

        Http::withToken($token)
            ->timeout(10)
            ->post($endpoint, [
                'to' => $phone,
                'message' => "Kode verifikasi Bismillah Nikah: {$code}. Kode berlaku 5 menit.",
            ])
            ->throw();
    }
}
