<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use App\Support\ProReportSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WeddingReportPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_page_shows_coming_soon_and_hides_price_when_settings_are_empty(): void
    {
        $owner = $this->makeUser('report-page-empty@example.test');
        $wedding = $this->makeWedding($owner, false);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/report')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Report/Index')
                ->where('activePage', 'report')
                ->where('isPro', false)
                ->where('wedding.bride_name', 'Naura')
                ->where('wedding.groom_name', 'Naufal')
                ->where('pdfUrl', route('planner.report.pdf'))
                ->where('pricing.price', 0)
                ->where('pricing.price_label', null)
                ->where('pricing.payment_instructions', '')
                ->where('pricing.whatsapp_url', '')
                ->where('pricing.coming_soon', true));

        $this->assertFalse($wedding->fresh()->isPro());
    }

    public function test_pro_owner_and_partner_receive_pro_report_page_state(): void
    {
        $owner = $this->makeUser('report-page-pro-owner@example.test');
        $partner = $this->makeUser('report-page-pro-partner@example.test');
        $wedding = $this->makeWedding($owner, true, $partner);

        foreach ([$owner, $partner] as $member) {
            $this->actingAs($member)
                ->withSession($this->authSession())
                ->get('/report')
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Planner/Report/Index')
                    ->where('isPro', true)
                    ->where('pdfUrl', route('planner.report.pdf')));
        }

        $this->assertTrue($wedding->fresh()->isPro());
    }

    public function test_admin_is_redirected_from_report_page_to_admin_dashboard(): void
    {
        $admin = $this->makeUser('report-page-admin@example.test', 'admin');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/report')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_can_configure_pro_report_price_instructions_and_whatsapp(): void
    {
        $admin = $this->makeUser('report-settings-admin@example.test', 'admin');
        $owner = $this->makeUser('report-settings-owner@example.test');
        $this->makeWedding($owner, false);
        $instructions = "Transfer ke BCA 1234567890 a.n. Bismillah Nikah\nKirim bukti transfer via WhatsApp.";

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Laporan Pernikahan PDF Pro')
            ->assertSee('name="pro_report_price"', false)
            ->assertSee('name="pro_report_payment_instructions"', false)
            ->assertSee('name="pro_report_whatsapp_number"', false);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', [
                'pro_report_price' => '99000',
                'pro_report_payment_instructions' => $instructions,
                'pro_report_whatsapp_number' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Pengaturan Laporan PDF Pro berhasil disimpan.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'pro_report_price',
            'value' => '99000',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'pro_report_payment_instructions',
            'value' => $instructions,
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'pro_report_whatsapp_number',
            'value' => '0812-3456-7890',
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/report')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Report/Index')
                ->where('isPro', false)
                ->where('pricing.price', 99000)
                ->where('pricing.price_label', 'Rp 99.000')
                ->where('pricing.payment_instructions', $instructions)
                ->where('pricing.coming_soon', false)
                ->where('pricing.whatsapp_url', fn (string $url): bool => str_starts_with(
                    $url,
                    'https://wa.me/6281234567890?text=',
                ) && str_contains(
                    rawurldecode($url),
                    'Laporan Pernikahan PDF (Pro) untuk rencana pernikahan Naufal & Naura.',
                )));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', [
                'pro_report_price' => '0',
                'pro_report_payment_instructions' => $instructions,
                'pro_report_whatsapp_number' => '0812-3456-7890',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('app_settings', [
            'key' => 'pro_report_price',
            'value' => '',
        ]);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->get('/report')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Report/Index')
                ->where('pricing.price', 0)
                ->where('pricing.price_label', null)
                ->where('pricing.coming_soon', true)
                ->where('pricing.whatsapp_url', ''));
    }

    public function test_pro_report_settings_validation_rejects_invalid_values(): void
    {
        $admin = $this->makeUser('report-settings-validation@example.test', 'admin');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', [
                'pro_report_price' => '99.000',
                'pro_report_payment_instructions' => str_repeat('a', 2001),
                'pro_report_whatsapp_number' => '12345',
            ])
            ->assertSessionHasErrors([
                'pro_report_price',
                'pro_report_payment_instructions',
                'pro_report_whatsapp_number',
            ]);

        $this->assertDatabaseMissing('app_settings', ['key' => 'pro_report_price']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'pro_report_payment_instructions']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'pro_report_whatsapp_number']);
    }

    public function test_customer_cannot_update_pro_report_settings(): void
    {
        $owner = $this->makeUser('report-settings-forbidden@example.test');
        $this->makeWedding($owner, false);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', [
                'pro_report_price' => '1000',
                'pro_report_payment_instructions' => 'Aktifkan sendiri',
                'pro_report_whatsapp_number' => '081234567890',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('app_settings', ['key' => 'pro_report_price']);
    }

    public function test_pro_report_settings_helpers_normalize_whatsapp_and_format_price(): void
    {
        $message = 'Halo Admin, mohon aktifkan Laporan PDF.';

        $this->assertSame(
            'https://wa.me/6281234567890?text='.rawurlencode($message),
            ProReportSettings::whatsappUrl('0812-3456-7890', $message),
        );
        $this->assertSame(
            'https://wa.me/6281234567890?text='.rawurlencode($message),
            ProReportSettings::whatsappUrl('+62 812 3456 7890', $message),
        );
        $this->assertSame(
            'https://wa.me/6281234567890?text='.rawurlencode($message),
            ProReportSettings::whatsappUrl('81234567890', $message),
        );
        $this->assertSame('', ProReportSettings::whatsappUrl('12345', $message));
        $this->assertSame('', ProReportSettings::whatsappUrl('', $message));
        $this->assertSame('Rp 99.000', ProReportSettings::priceLabel(99_000));
        $this->assertNull(ProReportSettings::priceLabel(0));
    }

    private function makeWedding(User $owner, bool $isPro, ?User $partner = null): Wedding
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

        if ($isPro) {
            $wedding->forceFill([
                'pro_activated_at' => now(),
                'pro_activated_by' => $owner->id,
                'pro_note' => 'Transfer terverifikasi',
            ])->save();
        }

        $owner->weddings()->attach($wedding->id, ['role' => 'owner']);

        if ($partner !== null) {
            $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
        }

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
