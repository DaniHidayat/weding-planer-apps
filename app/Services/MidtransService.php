<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\ProOrder;
use App\Support\MidtransSettings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MidtransService
{
    public function createSnapTransaction(ProOrder $order): string
    {
        $serverKey = MidtransSettings::serverKeyForMode($order->mode);
        if ($serverKey === null) {
            throw new MidtransException('Konfigurasi Midtrans belum lengkap. Silakan hubungi admin.', 422);
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_id,
                'gross_amount' => $order->amount,
            ],
            'item_details' => [
                [
                    'id' => 'pro-report',
                    'price' => $order->amount,
                    'quantity' => 1,
                    'name' => 'Laporan Pernikahan PDF (Premium)',
                ],
            ],
        ];

        $customer = $order->user()->first();
        if ($customer !== null) {
            $customerDetails = array_filter([
                'first_name' => trim((string) $customer->name),
                'email' => trim((string) $customer->email),
                'phone' => trim((string) $customer->phone),
            ], fn (string $value): bool => $value !== '');

            if ($customerDetails !== []) {
                $payload['customer_details'] = $customerDetails;
            }
        }

        try {
            $response = Http::baseUrl($this->snapBaseUrl($order->mode))
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('/snap/v1/transactions', $payload);
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Snap tidak dapat dihubungi.', [
                'order_id' => $order->order_id,
                'error' => $exception::class,
            ]);

            throw new MidtransException(
                'Layanan pembayaran Midtrans sedang tidak dapat dihubungi atau timeout. Silakan coba lagi.',
                502,
            );
        }

        if ($response->failed()) {
            Log::warning('Midtrans Snap menolak permintaan token.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Gagal membuat transaksi pembayaran di Midtrans. Silakan coba lagi.',
                502,
            );
        }

        $token = $response->json('token');
        if (! is_string($token) || trim($token) === '') {
            Log::warning('Respons Midtrans Snap tidak berisi token.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Respons Midtrans tidak berisi token pembayaran. Silakan coba lagi.',
                502,
            );
        }

        return trim($token);
    }

    /**
     * @return array<string, mixed>
     */
    public function fetchTransactionStatus(ProOrder $order): array
    {
        $serverKey = MidtransSettings::serverKeyForMode($order->mode);
        if ($serverKey === null) {
            throw new MidtransException('Konfigurasi Midtrans belum lengkap. Silakan hubungi admin.', 422);
        }

        try {
            $response = Http::baseUrl($this->apiBaseUrl($order->mode))
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->get('/v2/'.rawurlencode($order->order_id).'/status');
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Status API tidak dapat dihubungi.', [
                'order_id' => $order->order_id,
                'error' => $exception::class,
            ]);

            throw new MidtransException(
                'Layanan status pembayaran Midtrans sedang tidak dapat dihubungi atau timeout. Silakan coba lagi.',
                502,
            );
        }

        if ($response->failed()) {
            Log::warning('Midtrans Status API menolak permintaan.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Gagal memeriksa status pembayaran di Midtrans. Silakan coba lagi.',
                502,
            );
        }

        $data = $response->json();
        if (! is_array($data)) {
            Log::warning('Respons Midtrans Status API bukan JSON yang valid.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Respons status pembayaran Midtrans tidak valid. Silakan coba lagi.',
                502,
            );
        }

        return $data;
    }

    /**
     * Batalkan transaksi pending di Midtrans (Core API Cancel).
     * Respons error berstatus JSON tetap dikembalikan agar pemanggil bisa
     * memeriksa status_code (mis. 404/412) dan merekonsiliasi status.
     *
     * @return array<string, mixed>
     */
    public function cancelTransaction(ProOrder $order): array
    {
        $serverKey = MidtransSettings::serverKeyForMode($order->mode);
        if ($serverKey === null) {
            throw new MidtransException('Konfigurasi Midtrans belum lengkap. Silakan hubungi admin.', 422);
        }

        try {
            $response = Http::baseUrl($this->apiBaseUrl($order->mode))
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->asJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post('/v2/'.rawurlencode($order->order_id).'/cancel');
        } catch (ConnectionException $exception) {
            Log::warning('Midtrans Cancel API tidak dapat dihubungi.', [
                'order_id' => $order->order_id,
                'error' => $exception::class,
            ]);

            throw new MidtransException(
                'Layanan pembayaran Midtrans sedang tidak dapat dihubungi atau timeout. Silakan coba lagi.',
                502,
            );
        }

        $data = $response->json();
        if (! is_array($data)) {
            Log::warning('Respons Midtrans Cancel API bukan JSON yang valid.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Respons pembatalan Midtrans tidak valid. Silakan coba lagi.',
                502,
            );
        }

        if ($response->failed() && ! isset($data['status_code'])) {
            Log::warning('Midtrans Cancel API menolak permintaan.', [
                'order_id' => $order->order_id,
                'http_status' => $response->status(),
            ]);

            throw new MidtransException(
                'Gagal membatalkan pembayaran di Midtrans. Silakan coba lagi.',
                502,
            );
        }

        return $data;
    }

    private function snapBaseUrl(string $mode): string
    {
        return $mode === MidtransSettings::MODE_PRODUCTION
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';
    }

    private function apiBaseUrl(string $mode): string
    {
        return $mode === MidtransSettings::MODE_PRODUCTION
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';
    }
}
