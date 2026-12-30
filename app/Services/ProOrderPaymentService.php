<?php

namespace App\Services;

use App\Exceptions\MidtransException;
use App\Models\ProOrder;
use App\Models\Wedding;
use Illuminate\Support\Facades\DB;

class ProOrderPaymentService
{
    /**
     * Apply a status response that has been fetched from Midtrans Status API.
     *
     * @param  array<string, mixed>  $statusPayload
     * @param  array<string, mixed>  $notification
     */
    public function confirmAndApply(ProOrder $order, array $statusPayload, array $notification = []): ProOrder
    {
        $this->assertStatusMatchesOrder($order, $statusPayload);

        return $this->applyConfirmedStatus($order, $statusPayload, $notification);
    }

    /**
     * The status payload must already be confirmed by Midtrans Status API.
     *
     * @param  array<string, mixed>  $statusPayload
     * @param  array<string, mixed>  $notification
     */
    public function applyConfirmedStatus(ProOrder $order, array $statusPayload, array $notification = []): ProOrder
    {
        $weddingId = ProOrder::query()->whereKey($order->id)->value('wedding_id');

        return DB::transaction(function () use ($order, $statusPayload, $notification, $weddingId): ProOrder {
            $lockedWedding = $weddingId !== null
                ? Wedding::query()->lockForUpdate()->find($weddingId)
                : null;
            $lockedOrder = ProOrder::query()->lockForUpdate()->findOrFail($order->id);

            $currentStatus = $lockedOrder->status;
            $newStatus = $currentStatus;
            $paidAt = null;
            $activatePro = false;
            $revokePro = false;

            $midtransStatus = strtolower(trim((string) ($statusPayload['transaction_status'] ?? '')));
            $statusCode = trim((string) ($statusPayload['status_code'] ?? ''));
            $fraudStatus = array_key_exists('fraud_status', $statusPayload)
                ? strtolower(trim((string) ($statusPayload['fraud_status'] ?? '')))
                : null;

            if (in_array($midtransStatus, ['settlement', 'capture'], true)) {
                $successfulPayment = $statusCode === '200'
                    && ($fraudStatus === null || $fraudStatus === 'accept');

                if ($successfulPayment && ! in_array($currentStatus, [ProOrder::STATUS_PAID, ProOrder::STATUS_REFUNDED], true)) {
                    $newStatus = ProOrder::STATUS_PAID;
                    $paidAt = now();
                    $activatePro = true;
                }
            } elseif ($midtransStatus === 'pending') {
                // Status tetap pending; status API adalah sumber kebenaran.
            } elseif (in_array($midtransStatus, ['deny', 'cancel', 'failure'], true)) {
                if ($currentStatus === ProOrder::STATUS_PENDING) {
                    $newStatus = ProOrder::STATUS_FAILED;
                }
            } elseif ($midtransStatus === 'expire') {
                if ($currentStatus === ProOrder::STATUS_PENDING) {
                    $newStatus = ProOrder::STATUS_EXPIRED;
                }
            } elseif ($midtransStatus === 'refund') {
                if ($currentStatus !== ProOrder::STATUS_REFUNDED) {
                    $newStatus = ProOrder::STATUS_REFUNDED;
                }
                $revokePro = true;
            } elseif ($midtransStatus === 'partial_refund') {
                // Catat saja untuk ditinjau admin; status order tidak berubah.
            }

            $rawNotification = $notification !== [] ? $notification : $statusPayload;
            $paymentType = $this->stringOrNull($statusPayload['payment_type'] ?? null)
                ?? $this->stringOrNull($notification['payment_type'] ?? null);
            $transactionId = $this->stringOrNull($statusPayload['transaction_id'] ?? null)
                ?? $this->stringOrNull($notification['transaction_id'] ?? null);

            $updates = [
                'status' => $newStatus,
                'raw_notification' => $rawNotification,
            ];

            if ($paidAt !== null) {
                $updates['paid_at'] = $paidAt;
            }

            if ($paymentType !== null) {
                $updates['payment_type'] = $paymentType;
            }

            if ($transactionId !== null) {
                $updates['transaction_id'] = $transactionId;
            }

            $lockedOrder->forceFill($updates)->save();

            if ($activatePro && $lockedWedding instanceof Wedding && ! $lockedWedding->isPro()) {
                $lockedWedding->forceFill([
                    'pro_activated_at' => now(),
                    'pro_activated_by' => null,
                    'pro_order_id' => $lockedOrder->id,
                    'pro_note' => null,
                ])->save();
            }

            if ($revokePro && $lockedWedding instanceof Wedding && $lockedWedding->pro_order_id === $lockedOrder->id) {
                $lockedWedding->forceFill([
                    'pro_activated_at' => null,
                    'pro_activated_by' => null,
                    'pro_order_id' => null,
                    'pro_note' => null,
                ])->save();
            }

            return $lockedOrder->refresh();
        });
    }

    public static function amountMatches(mixed $rawAmount, int $expectedAmount): bool
    {
        if (is_int($rawAmount)) {
            return $rawAmount === $expectedAmount;
        }

        if (is_float($rawAmount)) {
            return abs($rawAmount - $expectedAmount) < 0.005;
        }

        if (! is_string($rawAmount)) {
            return false;
        }

        $rawAmount = trim($rawAmount);
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $rawAmount, $matches)) {
            return false;
        }

        $fraction = str_pad($matches[2] ?? '', 2, '0');

        return (int) $matches[1] === $expectedAmount && (int) $fraction === 0;
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     */
    private function assertStatusMatchesOrder(ProOrder $order, array $statusPayload): void
    {
        $transactionStatus = $statusPayload['transaction_status'] ?? null;
        if (! is_string($transactionStatus) || trim($transactionStatus) === '') {
            throw new MidtransException('Respons status pembayaran Midtrans tidak memuat transaction_status.', 502);
        }

        if (! array_key_exists('status_code', $statusPayload) || trim((string) $statusPayload['status_code']) === '') {
            throw new MidtransException('Respons status pembayaran Midtrans tidak memuat status_code.', 502);
        }

        if (isset($statusPayload['order_id']) && trim((string) $statusPayload['order_id']) !== '') {
            if (trim((string) $statusPayload['order_id']) !== $order->order_id) {
                throw new MidtransException('Respons status Midtrans tidak cocok dengan order.', 502);
            }
        }

        if (isset($statusPayload['gross_amount']) && ! self::amountMatches($statusPayload['gross_amount'], $order->amount)) {
            throw new MidtransException('Nominal status Midtrans tidak cocok dengan order.', 502);
        }
    }

    private function stringOrNull(mixed $value): ?string
    {
        if (! is_string($value) && ! is_int($value)) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
