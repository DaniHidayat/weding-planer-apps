<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use App\Models\Wedding;
use Database\Seeders\GiftItemTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingProStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_navigation_exposes_status_pro_link(): void
    {
        $admin = $this->makeUser('admin-pro-nav@example.test', 'admin', 'Admin Pro');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('urls.weddings', route('admin.weddings.index')));
    }

    public function test_admin_can_find_weddings_by_member_email_or_phone_and_manage_pro_status(): void
    {
        $admin = $this->makeUser('admin-pro@example.test', 'admin', 'Admin Pro');
        $owner = $this->makeUser('owner-pro@example.test', 'customer', 'Pemilik Pro', '+628111111111');
        $partner = $this->makeUser('partner-pro@example.test', 'customer', 'Pasangan Pro', '+628222222222');
        $wedding = $this->makeWedding($owner, [
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
        ], $partner);
        $otherOwner = $this->makeUser('other-pro@example.test', 'customer', 'Pemilik Lain', '+628333333333');
        $otherWedding = $this->makeWedding($otherOwner, [
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
        ]);
        $session = $this->authSession();

        $this->actingAs($admin)
            ->withSession($session)
            ->get('/admin/weddings')
            ->assertOk()
            ->assertSee('Status Premium')
            ->assertSee('Naufal &amp; Naura', false)
            ->assertSee('Pemilik')
            ->assertSee('Pasangan')
            ->assertSee($owner->email)
            ->assertSee($partner->email)
            ->assertSee($partner->phone)
            ->assertSee('Aktifkan Premium');

        $this->get('/admin/weddings?q='.urlencode($partner->email))
            ->assertOk()
            ->assertSee('Naufal &amp; Naura', false)
            ->assertDontSee($otherOwner->email);

        $this->get('/admin/weddings?q='.urlencode('0811-1111-111'))
            ->assertOk()
            ->assertSee('Naufal &amp; Naura', false)
            ->assertDontSee($otherOwner->email);

        $this->get('/admin/weddings?q='.urlencode('0822 2222 222'))
            ->assertOk()
            ->assertSee('Naufal &amp; Naura', false)
            ->assertDontSee($otherOwner->email);

        $this->get('/admin/weddings?q='.urlencode('tidak-ada@example.test'))
            ->assertOk()
            ->assertSee('Rencana tidak ditemukan')
            ->assertDontSee($owner->email);

        $this->put(route('admin.weddings.pro.activate', $wedding), [
            'pro_note' => 'Transfer BCA 12 Jan 2026, ref 123456',
        ])
            ->assertRedirect(route('admin.weddings.index'))
            ->assertSessionHas('status', 'Status Premium berhasil diaktifkan untuk rencana pernikahan ini.');

        $wedding->refresh();
        $this->assertTrue($wedding->isPro());
        $this->assertSame($admin->id, $wedding->pro_activated_by);
        $this->assertNotNull($wedding->pro_activated_at);
        $this->assertSame('Transfer BCA 12 Jan 2026, ref 123456', $wedding->pro_note);
        $this->assertFalse($otherWedding->fresh()->isPro());
        $this->assertNull($otherWedding->fresh()->pro_activated_at);

        $this->get('/admin/weddings?q='.urlencode($partner->email))
            ->assertOk()
            ->assertSee('status-badge pro', false)
            ->assertSee('Transfer BCA 12 Jan 2026, ref 123456')
            ->assertSee('Diaktifkan oleh Admin Pro')
            ->assertSee('Cabut Premium')
            ->assertSee('data-confirm-title="Cabut status Premium?"', false)
            ->assertSee('data-confirm-button="Ya, cabut Premium"', false)
            ->assertDontSee('Aktifkan Premium');

        $this->put(route('admin.weddings.pro.activate', $wedding), ['pro_note' => 'Catatan baru'])
            ->assertRedirect(route('admin.weddings.index'))
            ->assertSessionHas('status', 'Rencana pernikahan ini sudah berstatus Premium.');
        $this->assertSame('Transfer BCA 12 Jan 2026, ref 123456', $wedding->fresh()->pro_note);

        $this->delete(route('admin.weddings.pro.revoke', $wedding))
            ->assertRedirect(route('admin.weddings.index'))
            ->assertSessionHas('status', 'Status Premium berhasil dicabut dari rencana pernikahan ini.');

        $wedding->refresh();
        $this->assertFalse($wedding->isPro());
        $this->assertNull($wedding->pro_activated_at);
        $this->assertNull($wedding->pro_activated_by);
        $this->assertNull($wedding->pro_note);

        $this->get('/admin/weddings?q='.urlencode($partner->email))
            ->assertOk()
            ->assertSee('Non-Premium')
            ->assertSee('Aktifkan Premium')
            ->assertDontSee('Cabut Premium');

        $this->delete(route('admin.weddings.pro.revoke', $wedding))
            ->assertRedirect(route('admin.weddings.index'))
            ->assertSessionHas('status', 'Rencana pernikahan ini belum berstatus Premium.');
    }

    public function test_customer_cannot_access_pro_management_or_change_status(): void
    {
        $owner = $this->makeUser('owner-forbidden@example.test');
        $wedding = $this->makeWedding($owner);
        $session = $this->authSession();

        $this->actingAs($owner)->withSession($session)->get('/admin/weddings')->assertForbidden();
        $this->put(route('admin.weddings.pro.activate', $wedding), ['pro_note' => 'Aktivasi mandiri'])
            ->assertForbidden();
        $this->assertFalse($wedding->fresh()->isPro());
        $this->assertNull($wedding->fresh()->pro_note);

        $wedding->forceFill([
            'pro_activated_at' => now(),
            'pro_activated_by' => $owner->id,
            'pro_note' => 'Aktif sebelumnya',
        ])->save();

        $this->delete(route('admin.weddings.pro.revoke', $wedding))->assertForbidden();
        $this->assertTrue($wedding->fresh()->isPro());
        $this->assertSame('Aktif sebelumnya', $wedding->fresh()->pro_note);
    }

    public function test_pro_fields_cannot_be_filled_through_web_or_api_wedding_requests(): void
    {
        $city = City::create(['name' => 'Jakarta']);
        $this->seed(GiftItemTemplateSeeder::class);
        $session = $this->authSession();

        $webUser = $this->makeUser('web-pro-attempt@example.test');
        $this->actingAs($webUser)
            ->withSession($session)
            ->post('/onboarding', [
                'bride_name' => 'Naura',
                'groom_name' => 'Naufal',
                'wedding_date' => now()->addMonths(6)->toDateString(),
                'venue_city_id' => $city->id,
                'total_budget' => 10_000_000,
                'savings_target' => 5_000_000,
                'pro_activated_at' => now()->toDateTimeString(),
                'pro_activated_by' => $webUser->id,
                'pro_note' => 'Coba aktifkan lewat web',
            ])
            ->assertRedirect(route('dashboard'));

        $webWedding = $webUser->fresh()->currentWedding();
        $this->assertFalse($webWedding->isPro());
        $this->assertNull($webWedding->pro_activated_at);
        $this->assertNull($webWedding->pro_activated_by);
        $this->assertNull($webWedding->pro_note);

        $this->patch('/planner/wedding', [
            'groom_name' => 'Naufal Diubah',
            'pro_activated_at' => now()->toDateTimeString(),
            'pro_activated_by' => $webUser->id,
            'pro_note' => 'Coba aktifkan lewat pembaruan web',
        ])->assertRedirect(route('dashboard'));

        $webWedding->refresh();
        $this->assertSame('Naufal Diubah', $webWedding->groom_name);
        $this->assertFalse($webWedding->isPro());
        $this->assertNull($webWedding->pro_activated_by);
        $this->assertNull($webWedding->pro_note);

        $apiUser = $this->makeUser('api-pro-attempt@example.test');
        $this->actingAs($apiUser)
            ->withSession($session)
            ->postJson('/api/v1/wedding', [
                'bride_name' => 'Alya',
                'groom_name' => 'Fikri',
                'wedding_date' => now()->addMonths(6)->toDateString(),
                'venue_city_id' => $city->id,
                'total_budget' => 12_000_000,
                'savings_target' => 6_000_000,
                'pro_activated_at' => now()->toDateTimeString(),
                'pro_activated_by' => $apiUser->id,
                'pro_note' => 'Coba aktifkan lewat API',
            ])
            ->assertCreated();

        $apiWedding = $apiUser->fresh()->currentWedding();
        $this->assertFalse($apiWedding->isPro());
        $this->assertNull($apiWedding->pro_activated_at);
        $this->assertNull($apiWedding->pro_activated_by);
        $this->assertNull($apiWedding->pro_note);

        $this->patchJson('/api/v1/wedding', [
            'bride_name' => 'Alya Diubah',
            'pro_activated_at' => now()->toDateTimeString(),
            'pro_activated_by' => $apiUser->id,
            'pro_note' => 'Coba aktifkan lewat pembaruan API',
        ])->assertOk();

        $apiWedding->refresh();
        $this->assertSame('Alya Diubah', $apiWedding->bride_name);
        $this->assertFalse($apiWedding->isPro());
        $this->assertNull($apiWedding->pro_activated_by);
        $this->assertNull($apiWedding->pro_note);
    }

    public function test_pro_fields_are_not_mass_assignable_on_the_wedding_model(): void
    {
        $owner = $this->makeUser('mass-assignment-pro@example.test');

        $wedding = Wedding::create([
            'owner_id' => $owner->id,
            'groom_name' => 'Naufal',
            'bride_name' => 'Naura',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'pro_activated_at' => now(),
            'pro_activated_by' => $owner->id,
            'pro_order_id' => '00000000-0000-0000-0000-000000000001',
            'pro_note' => 'Tidak boleh tersimpan',
        ]);

        $wedding->refresh();
        $this->assertFalse($wedding->isPro());
        $this->assertNull($wedding->pro_activated_at);
        $this->assertNull($wedding->pro_activated_by);
        $this->assertNull($wedding->pro_order_id);
        $this->assertNull($wedding->pro_note);

        $wedding->forceFill([
            'pro_activated_at' => now(),
            'pro_activated_by' => $owner->id,
            'pro_note' => 'Diaktifkan admin',
        ])->save();

        $this->assertTrue($wedding->fresh()->isPro());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeWedding(User $owner, array $overrides = [], ?User $partner = null): Wedding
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

    private function authSession(): array
    {
        return ['auth_absolute_expires_at' => now()->addDay()->timestamp];
    }
}
