<?php

namespace Tests\Feature;

use App\Models\ProOrder;
use App\Models\User;
use App\Models\Wedding;
use App\Support\MidtransSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class MidtransNotificationTest extends TestCase
{
    use RefreshDatabase;

    private const SANDBOX_SERVER_KEY = 'SB-Mid-server-TEST-1234';

    public function test_invalid_signature_is_rejected_with_forbidden(): void
    {
        [$owner, $wedding, $order] = $this->createPendingOrder('bad-signature@example.test');
        $this->configurePayment();
        Http::fake();

        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY, [
            'signature_key' => 'signature-palsu',
        ]);

        $this->postJson('/payments/midtrans/notification', $payload)->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertFalse($wedding->fresh()->isPro());
        $this->assertNull($owner->fresh()->currentWedding()->pro_activated_at);
    }

    public function test_signature_uses_raw_gross_amount_string(): void
    {
        [, , $order] = $this->createPendingOrder('raw-gross-amount@example.test');
        $this->configurePayment();
        Http::fake();

        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY);
        $payload['gross_amount'] = '99000.00';
        $payload['signature_key'] = $this->signature($order->order_id, '200', '99000', self::SANDBOX_SERVER_KEY);

        $this->postJson('/payments/midtrans/notification', $payload)->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_amount_mismatch_is_rejected_without_confirming_status(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('amount-mismatch@example.test');
        $this->configurePayment();
        Http::fake();

        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY, [
            'gross_amount' => '98000.00',
        ]);

        $this->postJson('/payments/midtrans/notification', $payload)->assertStatus(422);

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_unknown_order_returns_ok_and_is_logged(): void
    {
        $this->configurePayment();
        Http::fake();
        Log::spy();

        $orderId = 'PRO-'.Str::uuid()->toString();
        $payload = [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '99000.00',
            'transaction_status' => 'settlement',
            'signature_key' => $this->signature($orderId, '200', '99000.00', self::SANDBOX_SERVER_KEY),
        ];

        $this->postJson('/payments/midtrans/notification', $payload)->assertOk();

        Http::assertNothingSent();
        Log::shouldHaveReceived('warning')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $context['order_id'] === $orderId);
    }

    public function test_settlement_marks_order_paid_and_activates_pro(): void
    {
        [$owner, $wedding, $order] = $this->createPendingOrder('settlement-success@example.test');
        $this->configurePayment();

        $statusPayload = $this->statusPayload($order, [
            'transaction_status' => 'SETTLEMENT',
            'fraud_status' => 'ACCEPT',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'trx-from-status-api',
        ]);
        $this->fakeStatusApi('sandbox', $order->order_id, $statusPayload);

        $notification = $this->notificationFor($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'settlement',
            'status_code' => '200',
            'payment_type' => 'credit_card',
            'transaction_id' => 'trx-from-notification',
        ]);

        $this->postJson('/payments/midtrans/notification', $notification)->assertOk();

        $order->refresh();
        $wedding->refresh();

        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('bank_transfer', $order->payment_type);
        $this->assertSame('trx-from-status-api', $order->transaction_id);
        $this->assertSame('settlement', $order->raw_notification['transaction_status']);
        $this->assertSame('trx-from-notification', $order->raw_notification['transaction_id']);
        $this->assertTrue($wedding->isPro());
        $this->assertNotNull($wedding->pro_activated_at);
        $this->assertNull($wedding->pro_activated_by);
        $this->assertSame($order->id, $wedding->pro_order_id);
        $this->assertNull($wedding->pro_note);
        $this->assertSame($order->id, $owner->fresh()->currentWedding()->pro_order_id);

        Http::assertSent(function (ClientRequest $request) use ($order): bool {
            return $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status'
                && $request->method() === 'GET'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SANDBOX_SERVER_KEY.':'))
                && $request->body() === '';
        });
        Http::assertSentCount(1);
    }

    public function test_capture_with_accepted_fraud_status_marks_order_paid(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('capture-accept@example.test');
        $this->configurePayment();

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'capture',
            'fraud_status' => 'accept',
        ])->assertOk();

        $this->assertSame(ProOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertTrue($wedding->fresh()->isPro());
    }

    public function test_settlement_with_fraud_not_accept_does_not_mark_paid_or_activate_pro(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('fraud-challenge@example.test');
        $this->configurePayment();

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ], [
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ])->assertOk();

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertSame('capture', $order->raw_notification['transaction_status']);
        $this->assertSame('challenge', $order->raw_notification['fraud_status']);
        $this->assertFalse($wedding->fresh()->isPro());
        $this->assertNull($wedding->fresh()->pro_order_id);
    }

    public function test_settlement_with_status_code_other_than_200_does_not_mark_paid(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('settlement-201@example.test');
        $this->configurePayment();

        $this->sendNotification(
            $order,
            self::SANDBOX_SERVER_KEY,
            ['transaction_status' => 'settlement', 'status_code' => '201'],
            ['transaction_status' => 'settlement', 'status_code' => '201'],
        )->assertOk();

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_duplicate_settlement_does_not_change_paid_at_or_reactivate_pro(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('duplicate-settlement@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $oldTimestamp = now()->subDay()->startOfSecond();
        DB::table('pro_orders')->where('id', $order->id)->update(['paid_at' => $oldTimestamp]);
        DB::table('weddings')->where('id', $wedding->id)->update(['pro_activated_at' => $oldTimestamp]);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertSame($oldTimestamp->toDateTimeString(), $order->paid_at?->toDateTimeString());
        $this->assertSame($oldTimestamp->toDateTimeString(), $wedding->pro_activated_at?->toDateTimeString());
        $this->assertSame($order->id, $wedding->pro_order_id);
        $this->assertTrue($wedding->isPro());
    }

    public function test_pending_notification_after_settlement_does_not_downgrade_paid_order(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('out-of-order-pending@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $paidAt = $order->fresh()->paid_at?->toDateTimeString();
        $activatedAt = $wedding->fresh()->pro_activated_at?->toDateTimeString();

        $this->sendNotification(
            $order,
            self::SANDBOX_SERVER_KEY,
            ['transaction_status' => 'pending', 'status_code' => '201', 'fraud_status' => 'accept'],
            ['transaction_status' => 'pending', 'status_code' => '201'],
        )->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertSame($paidAt, $order->paid_at?->toDateTimeString());
        $this->assertSame($activatedAt, $wedding->pro_activated_at?->toDateTimeString());
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);
    }

    public function test_paid_order_ignores_later_failure_and_expire_notifications(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('paid-out-of-order-failure@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'failure',
        ], [
            'transaction_status' => 'failure',
        ])->assertOk();
        $this->assertSame(ProOrder::STATUS_PAID, $order->fresh()->status);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'expire',
            'status_code' => '407',
        ], [
            'transaction_status' => 'expire',
            'status_code' => '407',
        ])->assertOk();

        $this->assertSame(ProOrder::STATUS_PAID, $order->fresh()->status);
        $this->assertTrue($wedding->fresh()->isPro());
        $this->assertSame($order->id, $wedding->fresh()->pro_order_id);
    }

    public function test_deny_cancel_and_failure_mark_pending_order_failed(): void
    {
        $this->configurePayment();

        foreach (['deny', 'cancel', 'failure'] as $midtransStatus) {
            [, $wedding, $order] = $this->createPendingOrder('failed-'.$midtransStatus.'@example.test');

            $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
                'transaction_status' => $midtransStatus,
            ], [
                'transaction_status' => $midtransStatus,
            ])->assertOk();

            $order->refresh();
            $this->assertSame(ProOrder::STATUS_FAILED, $order->status, $midtransStatus);
            $this->assertNull($order->paid_at);
            $this->assertFalse($wedding->fresh()->isPro());
            $this->assertNull($wedding->fresh()->pro_order_id);
        }
    }

    public function test_expire_marks_pending_order_expired(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('expire-order@example.test');
        $this->configurePayment();

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'expire',
            'status_code' => '407',
        ], [
            'transaction_status' => 'expire',
            'status_code' => '407',
        ])->assertOk();

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_EXPIRED, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertFalse($wedding->fresh()->isPro());
        $this->assertNull($wedding->fresh()->pro_order_id);
    }

    public function test_refund_marks_paid_order_refunded_and_revokes_order_originated_pro(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('refund-order@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $paidAt = $order->fresh()->paid_at?->toDateTimeString();
        $this->assertTrue($wedding->fresh()->isPro());
        $this->assertSame($order->id, $wedding->fresh()->pro_order_id);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'refund',
        ], [
            'transaction_status' => 'refund',
        ])->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_REFUNDED, $order->status);
        $this->assertSame($paidAt, $order->paid_at?->toDateTimeString());
        $this->assertSame('refund', $order->raw_notification['transaction_status']);
        $this->assertFalse($wedding->isPro());
        $this->assertNull($wedding->pro_activated_at);
        $this->assertNull($wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
        $this->assertNull($wedding->pro_note);
    }

    public function test_duplicate_refund_is_idempotent(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('duplicate-refund@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'refund',
        ], [
            'transaction_status' => 'refund',
        ])->assertOk();

        $paidAt = $order->fresh()->paid_at?->toDateTimeString();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'refund',
        ], [
            'transaction_status' => 'refund',
        ])->assertOk();

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_REFUNDED, $order->status);
        $this->assertSame($paidAt, $order->paid_at?->toDateTimeString());
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_partial_refund_is_only_recorded_for_admin_review(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('partial-refund@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $paidAt = $order->fresh()->paid_at?->toDateTimeString();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'partial_refund',
        ], [
            'transaction_status' => 'partial_refund',
        ])->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertSame($paidAt, $order->paid_at?->toDateTimeString());
        $this->assertSame('partial_refund', $order->raw_notification['transaction_status']);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);
    }

    public function test_refund_does_not_revoke_pro_activated_manually_before_payment(): void
    {
        $admin = $this->makeUser('manual-before-pay-admin@example.test', 'admin');
        [, $wedding, $order] = $this->createPendingOrder('manual-before-pay-owner@example.test');
        $this->configurePayment();

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/weddings/'.$wedding->id.'/pro', ['pro_note' => 'Transfer manual'])
            ->assertRedirect(route('admin.weddings.index'));

        $this->assertTrue($wedding->fresh()->isPro());
        $this->assertNull($wedding->fresh()->pro_order_id);
        $this->assertSame($admin->id, $wedding->fresh()->pro_activated_by);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
        $this->assertSame('Transfer manual', $wedding->pro_note);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'refund',
        ], [
            'transaction_status' => 'refund',
        ])->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_REFUNDED, $order->status);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
        $this->assertSame('Transfer manual', $wedding->pro_note);
    }

    public function test_admin_can_convert_automatic_pro_to_manual_so_refund_does_not_revoke_it(): void
    {
        $admin = $this->makeUser('convert-manual-admin@example.test', 'admin');
        [, $wedding, $order] = $this->createPendingOrder('convert-manual-owner@example.test');
        $this->configurePayment();
        $this->sendNotification($order, self::SANDBOX_SERVER_KEY)->assertOk();

        $this->assertSame($order->id, $wedding->fresh()->pro_order_id);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/weddings/'.$wedding->id.'/pro', ['pro_note' => 'Dikonfirmasi manual'])
            ->assertRedirect(route('admin.weddings.index'));

        $wedding->refresh();
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
        $this->assertSame('Dikonfirmasi manual', $wedding->pro_note);

        $this->sendNotification($order, self::SANDBOX_SERVER_KEY, [
            'transaction_status' => 'refund',
        ], [
            'transaction_status' => 'refund',
        ])->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_REFUNDED, $order->status);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
    }

    public function test_status_from_status_api_wins_over_notification(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('status-api-source@example.test');
        $this->configurePayment();

        $this->sendNotification(
            $order,
            self::SANDBOX_SERVER_KEY,
            ['transaction_status' => 'pending', 'status_code' => '201'],
            ['transaction_status' => 'settlement', 'status_code' => '200'],
        )->assertOk();

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertSame('settlement', $order->raw_notification['transaction_status']);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_status_api_failure_returns_non_200_for_retry_and_leaves_order_pending(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('status-api-failure@example.test');
        $this->configurePayment();

        $this->fakeStatusApi('sandbox', $order->order_id, ['status_code' => '500'], 500);
        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY);

        $this->postJson('/payments/midtrans/notification', $payload)->assertStatus(502);

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_status_api_timeout_returns_non_200_for_retry_and_leaves_order_pending(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('status-api-timeout@example.test');
        $this->configurePayment();
        Http::fake(function (): never {
            throw new ConnectionException('cURL error 28: Operation timed out');
        });

        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY);

        $this->postJson('/payments/midtrans/notification', $payload)->assertStatus(502);

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_status_api_response_with_mismatched_order_or_amount_is_rejected(): void
    {
        [, , $order] = $this->createPendingOrder('status-api-mismatch@example.test');
        $this->configurePayment();

        $this->fakeStatusApi('sandbox', $order->order_id, $this->statusPayload($order, [
            'gross_amount' => '98000.00',
        ]));
        $this->postJson('/payments/midtrans/notification', $this->notificationFor($order, self::SANDBOX_SERVER_KEY))
            ->assertStatus(502);
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);

        $this->fakeStatusApi('sandbox', $order->order_id, $this->statusPayload($order, [
            'order_id' => 'PRO-ORDER-LAIN',
        ]));
        $this->postJson('/payments/midtrans/notification', $this->notificationFor($order, self::SANDBOX_SERVER_KEY))
            ->assertStatus(502);
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_production_order_uses_production_endpoints_and_server_key(): void
    {
        [$owner, $wedding, $order] = $this->createPendingOrder('production-order@example.test', 'production');
        $this->configurePayment('production');
        $serverKey = $this->serverKey('production');

        $statusPayload = $this->statusPayload($order);
        $this->fakeStatusApi('production', $order->order_id, $statusPayload);

        $payload = $this->notificationFor($order, $serverKey);

        $this->postJson('/payments/midtrans/notification', $payload)->assertOk();

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);
        $this->assertNull($owner->fresh()->currentWedding()->pro_activated_by);

        Http::assertSent(function (ClientRequest $request) use ($order, $serverKey): bool {
            return $request->url() === 'https://api.midtrans.com/v2/'.$order->order_id.'/status'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode($serverKey.':'));
        });
        Http::assertNotSent(fn (ClientRequest $request): bool => str_contains($request->url(), 'sandbox'));
    }

    public function test_notification_for_order_mode_without_matching_server_key_returns_non_200(): void
    {
        [, $wedding, $order] = $this->createPendingOrder('missing-mode-key@example.test', 'production');
        $this->configurePayment('sandbox');
        Http::fake();

        $payload = $this->notificationFor($order, self::SANDBOX_SERVER_KEY);

        $this->postJson('/payments/midtrans/notification', $payload)->assertStatus(503);

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_incomplete_notification_payload_is_rejected(): void
    {
        $this->configurePayment();
        Http::fake();

        $this->postJson('/payments/midtrans/notification', [
            'order_id' => 'PRO-TANPA-SIGNATURE',
            'status_code' => '200',
            'gross_amount' => '99000.00',
        ])->assertStatus(422);

        Http::assertNothingSent();
    }

    /**
     * @param  array<string, mixed>  $statusOverrides
     * @param  array<string, mixed>  $notificationOverrides
     */
    private function sendNotification(
        ProOrder $order,
        string $serverKey,
        array $statusOverrides = [],
        array $notificationOverrides = [],
    ): TestResponse {
        $this->fakeStatusApi($order->mode, $order->order_id, $this->statusPayload($order, $statusOverrides));

        return $this->postJson(
            '/payments/midtrans/notification',
            $this->notificationFor($order, $serverKey, $notificationOverrides),
        );
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function statusPayload(ProOrder $order, array $overrides = []): array
    {
        return array_merge([
            'status_code' => '200',
            'status_message' => 'midtrans payment notification',
            'transaction_id' => 'trx-'.$order->order_id,
            'order_id' => $order->order_id,
            'gross_amount' => number_format($order->amount, 2, '.', ''),
            'payment_type' => 'bank_transfer',
            'transaction_time' => '2026-12-29 10:00:00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'currency' => 'IDR',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function notificationFor(ProOrder $order, string $serverKey, array $overrides = []): array
    {
        $payload = array_merge([
            'order_id' => $order->order_id,
            'status_code' => '200',
            'gross_amount' => number_format($order->amount, 2, '.', ''),
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
            'transaction_id' => 'trx-notification-'.$order->order_id,
        ], $overrides);

        if (! array_key_exists('signature_key', $overrides)) {
            $payload['signature_key'] = $this->signature(
                (string) $payload['order_id'],
                (string) $payload['status_code'],
                (string) $payload['gross_amount'],
                $serverKey,
            );
        }

        return $payload;
    }

    private function signature(string $orderId, string $statusCode, string $grossAmount, string $serverKey): string
    {
        return hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function fakeStatusApi(string $mode, string $orderId, array $payload, int $httpStatus = 200): void
    {
        $baseUrl = $mode === 'production'
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        // Factory::fake() menumpuk stub, jadi ganti factory agar skenario status API terbaru yang dipakai.
        Http::swap(new HttpFactory);
        Http::fake([
            $baseUrl.'/v2/'.$orderId.'/status' => Http::response($payload, $httpStatus),
        ]);
    }

    /**
     * @return array{0: User, 1: Wedding, 2: ProOrder}
     */
    private function createPendingOrder(string $email, string $mode = 'sandbox', int $amount = 99_000): array
    {
        $owner = $this->makeUser($email);
        $wedding = $this->makeWedding($owner);
        $order = ProOrder::create([
            'order_id' => 'PRO-'.Str::uuid()->toString(),
            'wedding_id' => $wedding->id,
            'user_id' => $owner->id,
            'amount' => $amount,
            'mode' => $mode,
            'status' => ProOrder::STATUS_PENDING,
            'snap_token' => 'snap-token-'.Str::lower(Str::random(8)),
        ]);

        return [$owner, $wedding, $order];
    }

    private function configurePayment(string $mode = 'sandbox', int $price = 99_000): void
    {
        $this->setSetting('pro_report_price', (string) $price);
        MidtransSettings::persist($mode, $this->serverKey($mode), $this->clientKey($mode), true);
    }

    private function serverKey(string $mode): string
    {
        return $mode === 'production' ? 'Mid-server-PROD-1234' : self::SANDBOX_SERVER_KEY;
    }

    private function clientKey(string $mode): string
    {
        return $mode === 'production' ? 'Mid-client-PROD-5678' : 'SB-Mid-client-TEST-5678';
    }

    private function setSetting(string $key, string $value): void
    {
        $now = now();
        $exists = DB::table('app_settings')->where('key', $key)->exists();

        if ($exists) {
            DB::table('app_settings')->where('key', $key)->update([
                'value' => $value,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('app_settings')->insert([
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function makeWedding(User $owner): Wedding
    {
        $wedding = Wedding::create([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ]);
        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);

        return $wedding;
    }

    private function makeUser(string $email, string $role = 'customer'): User
    {
        $user = User::create([
            'name' => 'Pengguna',
            'email' => $email,
            'password' => 'password-123',
            'role' => $role,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * @return array<string, int>
     */
    private function authSession(): array
    {
        return ['auth_absolute_expires_at' => now()->addDay()->timestamp];
    }
}
