<?php

namespace Tests\Feature;

use App\Models\ProOrder;
use App\Models\User;
use App\Models\Wedding;
use App\Support\MidtransSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProPaymentUiTest extends TestCase
{
    use RefreshDatabase;

    private const SANDBOX_SERVER_KEY = 'SB-Mid-server-UI-SECRET-1234';

    private const SANDBOX_CLIENT_KEY = 'SB-Mid-client-UI-PUBLIC-5678';

    public function test_non_pro_report_page_exposes_safe_midtrans_config_and_never_server_key(): void
    {
        [$owner] = $this->createOwnerWithWedding('report-safe@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Pro/Index')
                ->where('isPro', false)
                ->where('pricing.price', 99_000)
                ->where('pricing.coming_soon', false)
                ->where('payment.available', true)
                ->where('payment.mode', 'sandbox')
                ->where('payment.client_key', self::SANDBOX_CLIENT_KEY)
                ->where('payment.snap_js_url', 'https://app.sandbox.midtrans.com/snap/snap.js')
                ->where('payment.order_url', route('planner.pro.orders.store'))
                ->where('payment.check_url', route('planner.pro.orders.check'))
                ->where('payment.cancel_url', route('planner.pro.orders.cancel'))
                ->where('payment.pending_order', null));

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString(self::SANDBOX_SERVER_KEY, $content);
        $this->assertStringNotContainsString('midtrans_server_key', $content);
    }

    public function test_production_mode_exposes_production_snap_url_and_client_key_without_server_key(): void
    {
        [$owner] = $this->createOwnerWithWedding('report-production@example.test');
        $this->configureMidtrans('production', true, 99_000);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Pro/Index')
                ->where('isPro', false)
                ->where('payment.available', true)
                ->where('payment.mode', 'production')
                ->where('payment.client_key', 'Mid-client-UI-PUBLIC-9012')
                ->where('payment.snap_js_url', 'https://app.midtrans.com/snap/snap.js'));

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('Mid-server-UI-SECRET-5678', $content);
        $this->assertStringNotContainsString('Mid-server-UI-SECRET-5678', json_encode(
            $response->viewData('page')['props']['payment'] ?? [],
            JSON_THROW_ON_ERROR,
        ));
    }

    public function test_buy_config_is_unavailable_when_disabled_incomplete_corrupted_or_price_too_low(): void
    {
        [$owner] = $this->createOwnerWithWedding('report-unavailable@example.test');
        $this->setSetting('pro_report_price', '99000');

        $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.available', false)
                ->where('payment.client_key', ''));

        MidtransSettings::persist('sandbox', self::SANDBOX_SERVER_KEY, self::SANDBOX_CLIENT_KEY, false);
        $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.available', false)
                ->where('payment.client_key', ''));

        MidtransSettings::persist('sandbox', self::SANDBOX_SERVER_KEY, self::SANDBOX_CLIENT_KEY, true);
        $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.available', true)
                ->where('payment.client_key', self::SANDBOX_CLIENT_KEY));

        $this->setSetting('pro_report_price', '500');
        $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.available', false)
                ->where('payment.client_key', ''));

        $this->setSetting('pro_report_price', '99000');
        DB::table('app_settings')
            ->where('key', 'midtrans_server_key')
            ->update(['value' => 'ciphertext-rusak']);
        $response = $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.available', false)
                ->where('payment.client_key', ''));

        $this->assertStringNotContainsString(self::SANDBOX_SERVER_KEY, (string) $response->getContent());
        $this->assertStringNotContainsString('ciphertext-rusak', (string) $response->getContent());
    }

    public function test_pending_order_for_owner_and_partner_is_exposed_and_other_weddings_are_not(): void
    {
        $owner = $this->makeUser('report-pending-owner@example.test', 'customer', 'Pemilik');
        $partner = $this->makeUser('report-pending-partner@example.test', 'customer', 'Pasangan');
        $wedding = $this->makeWedding($owner, $partner);
        $otherOwner = $this->makeUser('report-pending-other@example.test');
        $otherWedding = $this->makeWedding($otherOwner);
        $this->configureMidtrans('sandbox', true, 99_000);

        $order = $this->makeOrder($wedding, $owner);
        $this->makeOrder($otherWedding, $otherOwner);
        $otherModeOrder = $this->makeOrder($wedding, $owner, ['mode' => 'production']);

        foreach ([$owner, $partner] as $member) {
            $this->actingAs($member)->withSession($this->authSession())->get('/paket-berbayar')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('payment.pending_order.order_id', $order->order_id)
                    ->where('payment.pending_order.amount', 99_000)
                    ->where('payment.pending_order.status', 'pending'));
        }

        $this->assertNotSame($order->order_id, $otherModeOrder->order_id);
        $this->actingAs($owner)->withSession($this->authSession())->get('/paket-berbayar')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('payment.pending_order.order_id', fn (string $orderId): bool => $orderId !== $otherModeOrder->order_id));
    }

    public function test_check_status_endpoint_confirms_payment_with_same_logic_as_webhook(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('check-success@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '200',
                'status_message' => 'midtrans payment notification',
                'transaction_id' => 'trx-check-success',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertOk()
            ->assertJsonPath('is_pro', true)
            ->assertJsonPath('order.status', 'paid')
            ->assertJsonPath('order.order_id', $order->order_id)
            ->assertJsonPath('message', 'Pembayaran berhasil dikonfirmasi. Status Premium sudah aktif.');

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('settlement', $order->raw_notification['transaction_status']);
        $this->assertSame('trx-check-success', $order->transaction_id);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);
        $this->assertNull($wedding->pro_activated_by);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SANDBOX_SERVER_KEY.':')));
    }

    public function test_check_status_endpoint_keeps_pending_order_pending_and_reports_message(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('check-pending@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '201',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'transaction_status' => 'PENDING',
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertOk()
            ->assertJsonPath('is_pro', false)
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonPath('message', 'Pembayaran masih menunggu penyelesaian.');

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_check_status_endpoint_returns_error_when_status_api_fails(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('check-failure@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '500',
            ], 500),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Gagal memeriksa status pembayaran di Midtrans. Silakan coba lagi.');

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_check_status_endpoint_without_pending_order_and_for_other_wedding_returns_not_found(): void
    {
        [$owner] = $this->createOwnerWithWedding('check-none-owner@example.test');
        [$otherOwner] = $this->createOwnerWithWedding('check-none-other@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        Http::fake();

        $this->actingAs($otherOwner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertNotFound()
            ->assertJsonPath('message', 'Tidak ada pembayaran pending untuk diperiksa. Silakan klik "Beli Premium" untuk membuat pembayaran.');

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_check_status_endpoint_for_other_wedding_does_not_touch_another_weddings_order(): void
    {
        [$owner, $ownerWedding] = $this->createOwnerWithWedding('check-isolation-owner@example.test');
        [$otherOwner] = $this->createOwnerWithWedding('check-isolation-other@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($ownerWedding, $owner);
        Http::fake();

        $this->actingAs($otherOwner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/check')
            ->assertNotFound();

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($ownerWedding->fresh()->isPro());
    }

    public function test_cancel_pending_order_calls_midtrans_cancel_and_marks_order_failed(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-success@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is canceled',
                'transaction_id' => 'trx-cancel-success',
                'order_id' => $order->order_id,
                'payment_type' => 'qris',
                'transaction_status' => 'cancel',
                'gross_amount' => '99000.00',
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertOk()
            ->assertJsonPath('is_pro', false)
            ->assertJsonPath('order.status', 'failed')
            ->assertJsonPath('order.order_id', $order->order_id)
            ->assertJsonPath('message', 'Pembayaran dibatalkan. Silakan pilih metode pembayaran baru.');

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_FAILED, $order->status);
        $this->assertNull($order->paid_at);
        $this->assertSame('cancel', $order->raw_notification['transaction_status']);
        $this->assertSame('trx-cancel-success', $order->transaction_id);
        $this->assertSame('qris', $order->payment_type);
        $this->assertFalse($wedding->isPro());
        $this->assertNull($wedding->pro_order_id);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel'
            && $request->method() === 'POST'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SANDBOX_SERVER_KEY.':')));

        // Setelah dibatalkan, order baru berikutnya memakai order_id baru (bukan order gagal).
        Http::swap(new Factory);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-after-cancel',
            ], 201),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertCreated()
            ->assertJsonPath('reused', false)
            ->assertJsonPath('order.snap_token', 'snap-token-after-cancel');

        $this->assertSame(2, ProOrder::query()->where('wedding_id', $wedding->id)->count());
    }

    public function test_cancel_marks_order_failed_when_midtrans_transaction_not_found(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-not-found@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel' => Http::response([
                'status_code' => '404',
                'status_message' => "Transaction doesn't exist.",
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertOk()
            ->assertJsonPath('is_pro', false)
            ->assertJsonPath('order.status', 'failed')
            ->assertJsonPath('message', 'Pembayaran dibatalkan. Silakan pilih metode pembayaran baru.');

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_FAILED, $order->status);
        $this->assertSame('cancel', $order->raw_notification['transaction_status']);
        $this->assertFalse($wedding->fresh()->isPro());

        Http::assertNotSent(fn (ClientRequest $request): bool => str_contains($request->url(), '/status'));
    }

    public function test_cancel_reconciles_paid_status_when_midtrans_rejects_cancel(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-reconcile-paid@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel' => Http::response([
                'status_code' => '412',
                'status_message' => 'Merchant cannot modify the status of the transaction',
            ]),
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '200',
                'status_message' => 'midtrans payment notification',
                'transaction_id' => 'trx-cancel-reconcile-paid',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertOk()
            ->assertJsonPath('is_pro', true)
            ->assertJsonPath('order.status', 'paid')
            ->assertJsonPath('message', 'Pembayaran sudah berhasil dikonfirmasi. Status Premium sudah aktif.');

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('settlement', $order->raw_notification['transaction_status']);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel'
            && $request->method() === 'POST');
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status'
            && $request->method() === 'GET');
    }

    public function test_cancel_returns_conflict_when_midtrans_rejects_and_order_is_still_pending(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-reject-pending@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/cancel' => Http::response([
                'status_code' => '412',
                'status_message' => 'Merchant cannot modify the status of the transaction',
            ]),
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '201',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'transaction_status' => 'pending',
            ]),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertStatus(409)
            ->assertJsonPath('message', 'Pembayaran tidak dapat dibatalkan saat ini. Silakan coba lagi.');

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_cancel_returns_clear_error_when_midtrans_is_unreachable(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-unreachable@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);

        Http::fake(function (): never {
            throw new ConnectionException('cURL error 28: Operation timed out after 15001 milliseconds');
        });

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Layanan pembayaran Midtrans sedang tidak dapat dihubungi atau timeout. Silakan coba lagi.');

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_cancel_without_pending_order_including_other_wedding_returns_not_found(): void
    {
        [$owner, $wedding] = $this->createOwnerWithWedding('cancel-none-owner@example.test');
        [$otherOwner] = $this->createOwnerWithWedding('cancel-none-other@example.test');
        $this->configureMidtrans('sandbox', true, 99_000);
        $order = $this->makeOrder($wedding, $owner);
        Http::fake();

        $this->actingAs($otherOwner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders/cancel')
            ->assertNotFound()
            ->assertJsonPath('message', 'Tidak ada pembayaran pending untuk dibatalkan.');

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_guest_cannot_check_status_or_create_order(): void
    {
        Http::fake();

        $this->postJson('/planner/pro/orders')->assertUnauthorized();
        $this->postJson('/planner/pro/orders/check')->assertUnauthorized();
        $this->postJson('/planner/pro/orders/cancel')->assertUnauthorized();

        Http::assertNothingSent();
    }

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function createOwnerWithWedding(string $email): array
    {
        $owner = $this->makeUser($email);
        $wedding = $this->makeWedding($owner);

        return [$owner, $wedding];
    }

    private function configureMidtrans(string $mode, bool $enabled, int $price): void
    {
        $this->setSetting('pro_report_price', (string) $price);
        MidtransSettings::persist($mode, $this->serverKey($mode), $this->clientKey($mode), $enabled);
    }

    private function serverKey(string $mode): string
    {
        return $mode === 'production' ? 'Mid-server-UI-SECRET-5678' : self::SANDBOX_SERVER_KEY;
    }

    private function clientKey(string $mode): string
    {
        return $mode === 'production' ? 'Mid-client-UI-PUBLIC-9012' : self::SANDBOX_CLIENT_KEY;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(Wedding $wedding, User $user, array $overrides = []): ProOrder
    {
        return ProOrder::create(array_merge([
            'order_id' => 'PRO-'.Str::uuid()->toString(),
            'wedding_id' => $wedding->id,
            'user_id' => $user->id,
            'amount' => 99_000,
            'mode' => 'sandbox',
            'status' => ProOrder::STATUS_PENDING,
            'snap_token' => 'snap-token-'.Str::lower(Str::random(8)),
        ], $overrides));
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

    private function makeWedding(User $owner, ?User $partner = null): Wedding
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

        if ($partner !== null) {
            $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
        }

        return $wedding;
    }

    private function makeUser(string $email, string $role = 'customer', string $name = 'Pengguna'): User
    {
        $user = User::create([
            'name' => $name,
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
