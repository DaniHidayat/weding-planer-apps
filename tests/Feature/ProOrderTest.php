<?php

namespace Tests\Feature;

use App\Models\ProOrder;
use App\Models\User;
use App\Models\Wedding;
use App\Support\MidtransSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_pro_can_create_order_with_server_price_and_snap_token(): void
    {
        $owner = $this->makeUser('order-owner@example.test', 'customer', 'Pemilik Order', '081234567890');
        $wedding = $this->makeWedding($owner);
        $this->configurePayment(99_000);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-abc',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token-abc',
            ], 201),
        ]);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders', [
                'amount' => 1,
                'gross_amount' => 1,
                'wedding_id' => (string) Str::uuid(),
            ])
            ->assertCreated()
            ->assertJsonPath('reused', false)
            ->assertJsonPath('order.amount', 99_000)
            ->assertJsonPath('order.mode', 'sandbox')
            ->assertJsonPath('order.status', 'pending')
            ->assertJsonPath('order.snap_token', 'snap-token-abc');

        $orderId = (string) $response->json('order.order_id');
        $this->assertStringStartsWith('PRO-', $orderId);
        $this->assertLessThanOrEqual(50, strlen($orderId));
        $this->assertStringNotContainsString('SB-Mid-server-TEST-1234', (string) $response->getContent());

        $this->assertDatabaseHas('pro_orders', [
            'order_id' => $orderId,
            'wedding_id' => $wedding->id,
            'user_id' => $owner->id,
            'amount' => 99_000,
            'mode' => 'sandbox',
            'status' => 'pending',
            'snap_token' => 'snap-token-abc',
        ]);
        $this->assertDatabaseCount('pro_orders', 1);
        $this->assertFalse($wedding->fresh()->isPro());

        Http::assertSent(function (ClientRequest $request) use ($orderId, $owner): bool {
            $data = $request->data();

            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request->method() === 'POST'
                && $request->hasHeader('Authorization', 'Basic '.base64_encode('SB-Mid-server-TEST-1234:'))
                && ($data['transaction_details']['order_id'] ?? null) === $orderId
                && ($data['transaction_details']['gross_amount'] ?? null) === 99_000
                && ($data['item_details'][0]['price'] ?? null) === 99_000
                && ($data['item_details'][0]['quantity'] ?? null) === 1
                && ($data['customer_details']['email'] ?? null) === $owner->email;
        });
    }

    public function test_partner_reuses_a_recent_pending_order_for_same_amount_and_mode(): void
    {
        $owner = $this->makeUser('reuse-owner@example.test');
        $partner = $this->makeUser('reuse-partner@example.test');
        $wedding = $this->makeWedding($owner, $partner);
        $this->configurePayment(99_000);

        $pending = $this->makeOrder($wedding, $owner, [
            'amount' => 99_000,
            'mode' => 'sandbox',
            'snap_token' => 'existing-snap-token',
        ]);

        Http::fake();

        $this->actingAs($partner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders', ['amount' => 1])
            ->assertOk()
            ->assertJsonPath('reused', true)
            ->assertJsonPath('order.order_id', $pending->order_id)
            ->assertJsonPath('order.amount', 99_000)
            ->assertJsonPath('order.snap_token', 'existing-snap-token');

        Http::assertNothingSent();
        $this->assertDatabaseCount('pro_orders', 1);
    }

    public function test_pending_order_with_different_amount_mode_or_expired_is_not_reused(): void
    {
        $owner = $this->makeUser('no-reuse-owner@example.test');
        $wedding = $this->makeWedding($owner);
        $this->configurePayment(99_000);

        $oldOrders = [
            $this->makeOrder($wedding, $owner, ['amount' => 50_000, 'mode' => 'sandbox']),
            $this->makeOrder($wedding, $owner, ['amount' => 99_000, 'mode' => 'production']),
            $this->makeOrder($wedding, $owner, [
                'amount' => 99_000,
                'mode' => 'sandbox',
                'snap_token' => 'expired-token',
                'created_at' => now()->subHours(24),
            ]),
            $this->makeOrder($wedding, $owner, ['amount' => 99_000, 'mode' => 'sandbox', 'snap_token' => null, 'status' => 'paid']),
        ];
        $oldIds = collect($oldOrders)->pluck('order_id')->all();

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'fresh-token'], 201),
        ]);

        $response = $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertCreated()
            ->assertJsonPath('reused', false)
            ->assertJsonPath('order.amount', 99_000)
            ->assertJsonPath('order.mode', 'sandbox')
            ->assertJsonPath('order.snap_token', 'fresh-token');

        $this->assertNotContains($response->json('order.order_id'), $oldIds);
        $this->assertDatabaseCount('pro_orders', 5);
        Http::assertSentCount(1);
    }

    public function test_pro_wedding_is_rejected_for_owner_and_partner(): void
    {
        $owner = $this->makeUser('pro-order-owner@example.test');
        $partner = $this->makeUser('pro-order-partner@example.test');
        $wedding = $this->makeWedding($owner, $partner);
        $wedding->forceFill(['pro_activated_at' => now()])->save();
        $this->configurePayment(99_000);
        Http::fake();

        foreach ([$owner, $partner] as $member) {
            $this->actingAs($member)
                ->withSession($this->authSession())
                ->postJson('/planner/pro/orders')
                ->assertStatus(409)
                ->assertJsonPath('message', 'Rencana pernikahan ini sudah berstatus Premium.');
        }

        Http::assertNothingSent();
        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_order_is_rejected_when_payment_is_unavailable_or_keys_are_corrupted(): void
    {
        $owner = $this->makeUser('unavailable-order@example.test');
        $this->makeWedding($owner);
        Http::fake();
        $expected = 'Pembayaran otomatis belum tersedia saat ini. Silakan hubungi admin.';

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(422)
            ->assertJsonPath('message', $expected);

        $this->setSetting('pro_report_price', '99000');
        MidtransSettings::persist('sandbox', 'SB-Mid-server-TEST-1234', 'SB-Mid-client-TEST-5678', false);
        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(422)
            ->assertJsonPath('message', $expected);

        MidtransSettings::persist('sandbox', 'SB-Mid-server-TEST-1234', 'SB-Mid-client-TEST-5678', true);
        $this->setSetting('pro_report_price', '500');
        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(422)
            ->assertJsonPath('message', $expected);

        $this->setSetting('pro_report_price', '99000');
        $this->setSetting('midtrans_server_key', 'bukan-ciphertext');
        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(422)
            ->assertJsonPath('message', $expected);

        Http::assertNothingSent();
        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_midtrans_error_response_returns_clear_message_without_leaving_order(): void
    {
        $owner = $this->makeUser('snap-error-owner@example.test');
        $this->makeWedding($owner);
        $this->configurePayment(99_000);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'status_code' => '500',
                'error_messages' => ['Internal server error'],
            ], 500),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Gagal membuat transaksi pembayaran di Midtrans. Silakan coba lagi.');

        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_midtrans_timeout_returns_clear_message_without_leaving_order(): void
    {
        $owner = $this->makeUser('snap-timeout-owner@example.test');
        $this->makeWedding($owner);
        $this->configurePayment(99_000);

        Http::fake(function (): never {
            throw new ConnectionException('cURL error 28: Operation timed out after 15001 milliseconds');
        });

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Layanan pembayaran Midtrans sedang tidak dapat dihubungi atau timeout. Silakan coba lagi.');

        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_midtrans_response_without_token_is_rejected_without_leaving_order(): void
    {
        $owner = $this->makeUser('snap-notoken-owner@example.test');
        $this->makeWedding($owner);
        $this->configurePayment(99_000);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/empty',
            ], 201),
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->postJson('/planner/pro/orders')
            ->assertStatus(502)
            ->assertJsonPath('message', 'Respons Midtrans tidak berisi token pembayaran. Silakan coba lagi.');

        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_guest_cannot_create_order(): void
    {
        Http::fake();

        $this->postJson('/planner/pro/orders')->assertUnauthorized();

        Http::assertNothingSent();
        $this->assertDatabaseCount('pro_orders', 0);
    }

    public function test_admin_manual_activation_and_revocation_clear_order_link(): void
    {
        $admin = $this->makeUser('order-link-admin@example.test', 'admin');
        $owner = $this->makeUser('order-link-owner@example.test');
        $wedding = $this->makeWedding($owner);
        $order = $this->makeOrder($wedding, $owner);

        $wedding->forceFill(['pro_order_id' => $order->id])->save();

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/weddings/'.$wedding->id.'/pro', ['pro_note' => 'Transfer manual'])
            ->assertRedirect(route('admin.weddings.index'));

        $wedding->refresh();
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);

        $wedding->forceFill(['pro_order_id' => $order->id])->save();

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->delete('/admin/weddings/'.$wedding->id.'/pro')
            ->assertRedirect(route('admin.weddings.index'));

        $wedding->refresh();
        $this->assertFalse($wedding->isPro());
        $this->assertNull($wedding->pro_order_id);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeOrder(Wedding $wedding, User $user, array $overrides = []): ProOrder
    {
        $createdAt = $overrides['created_at'] ?? now();
        unset($overrides['created_at']);

        $order = ProOrder::create(array_merge([
            'order_id' => 'PRO-'.Str::uuid()->toString(),
            'wedding_id' => $wedding->id,
            'user_id' => $user->id,
            'amount' => 99_000,
            'mode' => 'sandbox',
            'status' => ProOrder::STATUS_PENDING,
            'snap_token' => 'snap-token-'.Str::lower(Str::random(8)),
        ], $overrides));

        if ($createdAt->notEqualTo(now())) {
            $order->forceFill(['created_at' => $createdAt])->save();
        }

        return $order;
    }

    private function configurePayment(int $price, bool $enabled = true): void
    {
        $this->setSetting('pro_report_price', (string) $price);
        MidtransSettings::persist('sandbox', 'SB-Mid-server-TEST-1234', 'SB-Mid-client-TEST-5678', $enabled);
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeWedding(User $owner, ?User $partner = null, array $overrides = []): Wedding
    {
        $wedding = Wedding::create(array_merge([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
            'gift_template_applied_at' => now(),
        ], $overrides));

        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);

        if ($partner !== null) {
            $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
        }

        return $wedding;
    }

    private function makeUser(
        string $email,
        string $role = 'customer',
        string $name = 'Pengguna',
        ?string $phone = null,
    ): User {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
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
