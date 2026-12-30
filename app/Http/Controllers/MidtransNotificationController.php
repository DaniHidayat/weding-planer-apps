<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Models\ProOrder;
use App\Services\MidtransService;
use App\Services\ProOrderPaymentService;
use App\Support\MidtransSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MidtransNotificationController extends Controller
{
    public function handle(
        Request $request,
        MidtransService $midtrans,
        ProOrderPaymentService $payments,
    ): JsonResponse {
        $payload = $request->all();

        $orderId = is_string($payload['order_id'] ?? null) ? $payload['order_id'] : '';
        $statusCode = is_scalar($payload['status_code'] ?? null) ? (string) $payload['status_code'] : '';
        $grossAmountValue = $payload['gross_amount'] ?? null;
        $grossAmount = is_string($grossAmountValue) || is_int($grossAmountValue) || is_float($grossAmountValue)
            ? (string) $grossAmountValue
            : '';
        $signature = is_string($payload['signature_key'] ?? null) ? trim($payload['signature_key']) : '';

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signature === '') {
            return response()->json(['message' => 'Payload notifikasi Midtrans tidak lengkap.'], 422);
        }

        $order = ProOrder::query()->where('order_id', $orderId)->first();
        if (! $order instanceof ProOrder) {
            Log::warning('Notifikasi Midtrans untuk order tidak dikenal diterima.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'OK']);
        }

        $serverKey = MidtransSettings::serverKeyForMode($order->mode);
        if ($serverKey === null) {
            Log::error('Server Key Midtrans untuk mode order tidak tersedia.', [
                'order_id' => $orderId,
                'mode' => $order->mode,
            ]);

            return response()->json(['message' => 'Konfigurasi Midtrans belum tersedia.'], 503);
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expectedSignature, $signature)) {
            Log::warning('Signature notifikasi Midtrans tidak valid.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Signature notifikasi tidak valid.'], 403);
        }

        if (! ProOrderPaymentService::amountMatches($payload['gross_amount'], $order->amount)) {
            Log::warning('Nominal notifikasi Midtrans tidak sesuai dengan order.', [
                'order_id' => $orderId,
            ]);

            return response()->json(['message' => 'Nominal notifikasi tidak sesuai dengan order.'], 422);
        }

        try {
            $statusPayload = $midtrans->fetchTransactionStatus($order);
            $payments->confirmAndApply($order, $statusPayload, $payload);
        } catch (MidtransException $exception) {
            Log::warning('Gagal mengonfirmasi status pembayaran Midtrans.', [
                'order_id' => $orderId,
                'error' => $exception->getMessage(),
            ]);

            $httpStatus = $exception->httpStatus >= 400 ? $exception->httpStatus : 502;

            return response()->json(['message' => 'Gagal mengonfirmasi status pembayaran.'], $httpStatus);
        }

        return response()->json(['message' => 'OK']);
    }
}
