<?php

namespace App\Http\Controllers;

use App\Exceptions\MidtransException;
use App\Models\ProOrder;
use App\Models\Wedding;
use App\Services\MidtransService;
use App\Services\ProOrderPaymentService;
use App\Support\MidtransSettings;
use App\Support\ProReportSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProOrderController extends Controller
{
    /**
     * Snap token berlaku 24 jam; order pending hanya dipakai ulang dalam 23 jam terakhir.
     */
    private const PENDING_REUSE_HOURS = 23;

    public function store(Request $request, MidtransService $midtrans): JsonResponse
    {
        $user = $request->user();
        $wedding = $user?->currentWedding();

        if (! $wedding instanceof Wedding) {
            return response()->json([
                'message' => 'Lengkapi profil pernikahan terlebih dahulu.',
            ], 409);
        }

        $price = (int) ProReportSettings::current()['price'];
        if ($price < 1000 || ! MidtransSettings::isPurchaseAvailable()) {
            return response()->json([
                'message' => 'Pembayaran otomatis belum tersedia saat ini. Silakan hubungi admin.',
            ], 422);
        }

        $mode = MidtransSettings::mode();

        $result = DB::transaction(function () use ($wedding, $user, $price, $mode): array {
            $lockedWedding = Wedding::query()->lockForUpdate()->find($wedding->id);
            if (! $lockedWedding instanceof Wedding) {
                return ['missing' => true];
            }

            if ($lockedWedding->isPro()) {
                return ['already_pro' => true];
            }

            $existing = ProOrder::query()
                ->where('wedding_id', $lockedWedding->id)
                ->where('status', ProOrder::STATUS_PENDING)
                ->where('amount', $price)
                ->where('mode', $mode)
                ->whereNotNull('snap_token')
                ->where('snap_token', '!=', '')
                ->where('created_at', '>=', now()->subHours(self::PENDING_REUSE_HOURS))
                ->latest('created_at')
                ->first();

            if ($existing instanceof ProOrder) {
                return ['order' => $existing, 'reused' => true];
            }

            $order = ProOrder::create([
                'order_id' => 'PRO-'.Str::uuid()->toString(),
                'wedding_id' => $lockedWedding->id,
                'user_id' => $user->id,
                'amount' => $price,
                'mode' => $mode,
                'status' => ProOrder::STATUS_PENDING,
            ]);

            return ['order' => $order, 'reused' => false];
        });

        if (isset($result['missing'])) {
            return response()->json([
                'message' => 'Lengkapi profil pernikahan terlebih dahulu.',
            ], 409);
        }

        if (isset($result['already_pro'])) {
            return response()->json([
                'message' => 'Rencana pernikahan ini sudah berstatus Premium.',
            ], 409);
        }

        $order = $result['order'];
        if ($result['reused']) {
            return response()->json($this->payload($order, true), 200);
        }

        try {
            $token = $midtrans->createSnapTransaction($order);
        } catch (MidtransException $exception) {
            $order->delete();

            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        }

        $order->forceFill(['snap_token' => $token])->save();

        return response()->json($this->payload($order, false), 201);
    }

    public function checkStatus(
        Request $request,
        MidtransService $midtrans,
        ProOrderPaymentService $payments,
    ): JsonResponse {
        $user = $request->user();
        $wedding = $user?->currentWedding();

        if (! $wedding instanceof Wedding) {
            return response()->json([
                'message' => 'Lengkapi profil pernikahan terlebih dahulu.',
            ], 409);
        }

        if ($wedding->isPro()) {
            return response()->json([
                'message' => 'Rencana pernikahan ini sudah berstatus Premium.',
                'is_pro' => true,
                'order' => null,
            ]);
        }

        $order = ProOrder::query()
            ->where('wedding_id', $wedding->id)
            ->where('status', ProOrder::STATUS_PENDING)
            ->where('mode', MidtransSettings::mode())
            ->latest('created_at')
            ->first();

        if (! $order instanceof ProOrder) {
            return response()->json([
                'message' => 'Tidak ada pembayaran pending untuk diperiksa. Silakan klik "Beli Premium" untuk membuat pembayaran.',
            ], 404);
        }

        try {
            $statusPayload = $midtrans->fetchTransactionStatus($order);
            $order = $payments->confirmAndApply($order, $statusPayload);
        } catch (MidtransException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], $exception->httpStatus);
        }

        $wedding->refresh();

        return response()->json([
            'message' => $this->checkStatusMessage($order->status, $wedding->isPro()),
            'is_pro' => $wedding->isPro(),
            'order' => $this->orderPayload($order),
        ]);
    }

    public function cancel(
        Request $request,
        MidtransService $midtrans,
        ProOrderPaymentService $payments,
    ): JsonResponse {
        $user = $request->user();
        $wedding = $user?->currentWedding();

        if (! $wedding instanceof Wedding) {
            return response()->json([
                'message' => 'Lengkapi profil pernikahan terlebih dahulu.',
            ], 409);
        }

        if ($wedding->isPro()) {
            return response()->json([
                'message' => 'Rencana pernikahan ini sudah berstatus Premium.',
                'is_pro' => true,
                'order' => null,
            ]);
        }

        $order = ProOrder::query()
            ->where('wedding_id', $wedding->id)
            ->where('status', ProOrder::STATUS_PENDING)
            ->where('mode', MidtransSettings::mode())
            ->latest('created_at')
            ->first();

        if (! $order instanceof ProOrder) {
            return response()->json([
                'message' => 'Tidak ada pembayaran pending untuk dibatalkan.',
            ], 404);
        }

        $cancelPayload = null;
        $errorMessage = null;
        $errorStatus = 502;

        try {
            $cancelPayload = $midtrans->cancelTransaction($order);
        } catch (MidtransException $exception) {
            $errorMessage = $exception->getMessage();
            $errorStatus = $exception->httpStatus;
        }

        if (is_array($cancelPayload)) {
            $cancelCode = trim((string) ($cancelPayload['status_code'] ?? ''));
            $cancelStatus = strtolower(trim((string) ($cancelPayload['transaction_status'] ?? '')));

            if ($cancelCode === '200' && $cancelStatus === 'cancel') {
                $order = $payments->confirmAndApply($order, $cancelPayload);
            } elseif ($cancelCode === '404') {
                // Transaksi belum sempat tercatat di Midtrans (belum ada metode dipilih).
                $order = $payments->confirmAndApply($order, [
                    'status_code' => '200',
                    'status_message' => 'Transaksi belum tercatat di Midtrans; order ditutup.',
                    'transaction_status' => 'cancel',
                    'order_id' => $order->order_id,
                    'gross_amount' => $order->amount,
                ]);
            } else {
                $errorStatus = $cancelCode === '412' ? 409 : 502;
                $errorMessage = $cancelCode === '412'
                    ? 'Pembayaran tidak dapat dibatalkan saat ini. Silakan coba lagi.'
                    : 'Gagal membatalkan pembayaran di Midtrans. Silakan coba lagi.';
            }
        }

        if ($order->status === ProOrder::STATUS_PENDING) {
            // Pembatalan ditolak/gagal: cek status terbaru agar transaksi yang
            // ternyata sudah dibayar atau kedaluwarsa tetap tercatat benar.
            try {
                $statusPayload = $midtrans->fetchTransactionStatus($order);
                $order = $payments->confirmAndApply($order, $statusPayload);
            } catch (MidtransException $statusException) {
                return response()->json([
                    'message' => $errorMessage ?? 'Gagal membatalkan pembayaran di Midtrans. Silakan coba lagi.',
                ], $errorMessage !== null ? $errorStatus : $statusException->httpStatus);
            }

            if ($order->status === ProOrder::STATUS_PENDING) {
                return response()->json([
                    'message' => $errorMessage ?? 'Pembayaran tidak dapat dibatalkan saat ini. Silakan coba lagi.',
                ], $errorMessage !== null ? $errorStatus : 409);
            }
        }

        $wedding->refresh();

        return response()->json([
            'message' => $this->cancelMessage($order->status, $wedding->isPro()),
            'is_pro' => $wedding->isPro(),
            'order' => $this->orderPayload($order),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(ProOrder $order, bool $reused): array
    {
        return [
            'order' => $this->orderPayload($order),
            'reused' => $reused,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function orderPayload(ProOrder $order): array
    {
        return [
            'order_id' => $order->order_id,
            'amount' => $order->amount,
            'mode' => $order->mode,
            'status' => $order->status,
            'snap_token' => $order->snap_token,
        ];
    }

    private function checkStatusMessage(string $status, bool $isPro): string
    {
        if ($isPro) {
            return 'Pembayaran berhasil dikonfirmasi. Status Premium sudah aktif.';
        }

        return match ($status) {
            ProOrder::STATUS_PAID => 'Pembayaran sudah tercatat, tetapi status Premium belum aktif. Silakan hubungi admin.',
            ProOrder::STATUS_FAILED => 'Pembayaran gagal. Silakan coba lagi.',
            ProOrder::STATUS_EXPIRED => 'Pembayaran kedaluwarsa. Silakan buat pembayaran baru.',
            ProOrder::STATUS_REFUNDED => 'Pembayaran telah dikembalikan.',
            default => 'Pembayaran masih menunggu penyelesaian.',
        };
    }

    private function cancelMessage(string $status, bool $isPro): string
    {
        if ($isPro) {
            return 'Pembayaran sudah berhasil dikonfirmasi. Status Premium sudah aktif.';
        }

        return match ($status) {
            ProOrder::STATUS_FAILED => 'Pembayaran dibatalkan. Silakan pilih metode pembayaran baru.',
            ProOrder::STATUS_EXPIRED => 'Pembayaran sudah kedaluwarsa. Silakan buat pembayaran baru.',
            ProOrder::STATUS_REFUNDED => 'Pembayaran telah dikembalikan.',
            ProOrder::STATUS_PAID => 'Pembayaran sudah tercatat. Silakan cek status pembayaran.',
            default => 'Pembayaran masih menunggu penyelesaian.',
        };
    }
}
