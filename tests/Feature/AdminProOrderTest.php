<?php

namespace Tests\Feature;

use App\Models\ProOrder;
use App\Models\User;
use App\Models\Wedding;
use App\Support\MidtransSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminProOrderTest extends TestCase
{
    use RefreshDatabase;

    private const SANDBOX_SERVER_KEY = 'SB-Mid-server-ADMIN-ORDER-1234';

    public function test_customer_cannot_access_admin_pro_orders_or_recheck(): void
    {
        $owner = $this->makeUser('admin-order-forbidden@example.test');
        $wedding = $this->makeWedding($owner);
        $order = $this->makeOrder($wedding, $owner);
        Http::fake();

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/admin/pro-orders')
            ->assertForbidden();

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->post('/admin/pro-orders/'.$order->id.'/recheck')
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
    }

    public function test_admin_can_see_orders_statuses_partial_refund_review_and_recheck_button(): void
    {
        $admin = $this->makeUser('admin-order-list@example.test', 'admin', 'Admin Order');
        $owner = $this->makeUser('admin-order-owner@example.test', 'customer', 'Pemilik Order');
        $wedding = $this->makeWedding($owner);
        $pending = $this->makeOrder($wedding, $owner);
        $paid = $this->makeOrder($wedding, $owner, [
            'status' => ProOrder::STATUS_PAID,
            'paid_at' => now(),
            'transaction_id' => 'trx-paid-list',
            'payment_type' => 'bank_transfer',
            'raw_notification' => [
                'transaction_status' => 'partial_refund',
                'status_code' => '200',
                'order_id' => 'raw-order-id',
            ],
        ]);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/pro-orders')
            ->assertOk()
            ->assertSee('Order Premium')
            ->assertSee($pending->order_id)
            ->assertSee($paid->order_id)
            ->assertSee('Naufal')
            ->assertSee('Naura')
            ->assertSee('admin-order-owner@example.test')
            ->assertSee('Rp 99.000')
            ->assertSee('Pending')
            ->assertSee('Paid')
            ->assertSee('Partial refund tercatat')
            ->assertSee('Lihat notifikasi terakhir')
            ->assertSee('Cek ulang')
            ->assertSee(route('admin.pro-orders.recheck', $pending), false)
            ->assertSee(route('admin.pro-orders.index'), false);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/pro-orders?status=paid')
            ->assertOk()
            ->assertSee($paid->order_id)
            ->assertDontSee($pending->order_id);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/pro-orders?q=trx-paid-list')
            ->assertOk()
            ->assertSee($paid->order_id)
            ->assertDontSee($pending->order_id);
    }

    public function test_admin_dashboard_vue_navigation_exposes_pro_orders_link(): void
    {
        $admin = $this->makeUser('admin-order-nav@example.test', 'admin', 'Admin Nav');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('urls.proOrders', route('admin.pro-orders.index')));
    }

    public function test_admin_recheck_uses_status_api_and_activates_pro(): void
    {
        $admin = $this->makeUser('admin-recheck-success@example.test', 'admin', 'Admin Recheck');
        $owner = $this->makeUser('admin-recheck-owner@example.test');
        $wedding = $this->makeWedding($owner);
        $this->configureMidtrans();
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '200',
                'status_message' => 'midtrans payment notification',
                'transaction_id' => 'trx-admin-recheck',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'payment_type' => 'bank_transfer',
                'transaction_status' => 'settlement',
                'fraud_status' => 'accept',
            ]),
        ]);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->post('/admin/pro-orders/'.$order->id.'/recheck')
            ->assertRedirect(route('admin.pro-orders.index'))
            ->assertSessionHas('status', 'Status order diperbarui: pembayaran berhasil dikonfirmasi.');

        $order->refresh();
        $wedding->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertNotNull($order->paid_at);
        $this->assertSame('settlement', $order->raw_notification['transaction_status']);
        $this->assertTrue($wedding->isPro());
        $this->assertSame($order->id, $wedding->pro_order_id);
        $this->assertNull($wedding->pro_activated_by);

        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status'
            && $request->method() === 'GET'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode(self::SANDBOX_SERVER_KEY.':')));
    }

    public function test_admin_recheck_records_partial_refund_without_changing_paid_status(): void
    {
        $admin = $this->makeUser('admin-recheck-partial@example.test', 'admin', 'Admin Partial');
        $owner = $this->makeUser('admin-recheck-partial-owner@example.test');
        $wedding = $this->makeWedding($owner);
        $this->configureMidtrans();
        $order = $this->makeOrder($wedding, $owner, [
            'status' => ProOrder::STATUS_PAID,
            'paid_at' => now(),
        ]);
        $wedding->forceFill([
            'pro_activated_at' => now(),
            'pro_order_id' => $order->id,
        ])->save();
        $paidAt = $order->paid_at?->toDateTimeString();

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '200',
                'order_id' => $order->order_id,
                'gross_amount' => '99000.00',
                'transaction_status' => 'partial_refund',
            ]),
        ]);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->post('/admin/pro-orders/'.$order->id.'/recheck')
            ->assertRedirect(route('admin.pro-orders.index'))
            ->assertSessionHas('status', 'Status order diperbarui: partial refund tercatat untuk ditinjau.');

        $order->refresh();
        $this->assertSame(ProOrder::STATUS_PAID, $order->status);
        $this->assertSame($paidAt, $order->paid_at?->toDateTimeString());
        $this->assertSame('partial_refund', $order->raw_notification['transaction_status']);
        $this->assertTrue($wedding->fresh()->isPro());
        $this->assertSame($order->id, $wedding->fresh()->pro_order_id);
    }

    public function test_admin_recheck_shows_error_when_status_api_fails(): void
    {
        $admin = $this->makeUser('admin-recheck-fail@example.test', 'admin', 'Admin Fail');
        $owner = $this->makeUser('admin-recheck-fail-owner@example.test');
        $wedding = $this->makeWedding($owner);
        $this->configureMidtrans();
        $order = $this->makeOrder($wedding, $owner);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/'.$order->order_id.'/status' => Http::response([
                'status_code' => '500',
            ], 500),
        ]);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->post('/admin/pro-orders/'.$order->id.'/recheck')
            ->assertRedirect(route('admin.pro-orders.index'))
            ->assertSessionHasErrors('recheck');

        $this->assertSame(ProOrder::STATUS_PENDING, $order->fresh()->status);
        $this->assertNull($order->fresh()->paid_at);
        $this->assertFalse($wedding->fresh()->isPro());
        $this->assertNull($wedding->fresh()->pro_order_id);
    }

    private function configureMidtrans(): void
    {
        $now = now();
        $priceExists = DB::table('app_settings')->where('key', 'pro_report_price')->exists();
        if ($priceExists) {
            DB::table('app_settings')->where('key', 'pro_report_price')->update([
                'value' => '99000',
                'updated_at' => $now,
            ]);
        } else {
            DB::table('app_settings')->insert([
                'id' => (string) Str::uuid(),
                'key' => 'pro_report_price',
                'value' => '99000',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        MidtransSettings::persist('sandbox', self::SANDBOX_SERVER_KEY, 'SB-Mid-client-ADMIN-ORDER-5678', true);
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
