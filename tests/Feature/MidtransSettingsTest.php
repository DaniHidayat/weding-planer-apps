<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Wedding;
use App\Support\MidtransSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MidtransSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_defaults_are_sandbox_and_disabled(): void
    {
        $admin = $this->makeUser('midtrans-default-admin@example.test', 'admin');

        $this->assertSame([
            'mode' => 'sandbox',
            'keys_mode' => null,
            'client_key' => '',
            'server_key_set' => false,
            'server_key_readable' => false,
            'server_key_last_four' => null,
            'payment_enabled' => false,
            'configured' => false,
        ], MidtransSettings::current());
        $this->assertFalse(MidtransSettings::isConfigured());
        $this->assertFalse(MidtransSettings::isPaymentEnabled());
        $this->assertFalse(MidtransSettings::isPurchaseAvailable());
        $this->assertSame('sandbox', MidtransSettings::keysMode());
        $this->assertNull(MidtransSettings::serverKeyForMode('sandbox'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Pembayaran Otomatis (Midtrans)')
            ->assertSee('Sandbox (uji coba)')
            ->assertSee('name="midtrans_mode"', false)
            ->assertSee('name="midtrans_server_key"', false)
            ->assertSee('name="midtrans_client_key"', false)
            ->assertSee('name="midtrans_payment_enabled"', false);
    }

    public function test_customer_cannot_update_midtrans_settings(): void
    {
        $owner = $this->makeUser('midtrans-forbidden@example.test');
        $this->makeWedding($owner);

        $this->actingAs($owner)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => 'SB-Mid-server-FORBIDDEN-1234',
                'midtrans_client_key' => 'SB-Mid-client-FORBIDDEN-5678',
                'midtrans_payment_enabled' => '1',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_mode']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_server_key']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_client_key']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_payment_enabled']);
    }

    public function test_admin_can_save_midtrans_settings_and_server_key_is_never_exposed(): void
    {
        $admin = $this->makeUser('midtrans-save-admin@example.test', 'admin');
        $serverKey = 'SB-Mid-server-SECRET-1234';
        $clientKey = 'SB-Mid-client-PUBLIC-5678';

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '99000'])
            ->assertRedirect(route('admin.settings'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => $serverKey,
                'midtrans_client_key' => $clientKey,
                'midtrans_payment_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Pengaturan pembayaran Midtrans berhasil disimpan.');

        $encrypted = $this->setting('midtrans_server_key');
        $this->assertNotNull($encrypted);
        $this->assertNotSame($serverKey, $encrypted);
        $this->assertStringNotContainsString($serverKey, $encrypted);
        $this->assertSame($serverKey, Crypt::decryptString($encrypted));
        $this->assertSame('sandbox', $this->setting('midtrans_mode'));
        $this->assertSame('sandbox', $this->setting('midtrans_keys_mode'));
        $this->assertSame($clientKey, $this->setting('midtrans_client_key'));
        $this->assertSame('1', $this->setting('midtrans_payment_enabled'));

        $current = MidtransSettings::current();
        $this->assertSame('sandbox', $current['mode']);
        $this->assertSame('sandbox', $current['keys_mode']);
        $this->assertTrue($current['configured']);
        $this->assertTrue($current['server_key_set']);
        $this->assertTrue($current['server_key_readable']);
        $this->assertSame('1234', $current['server_key_last_four']);
        $this->assertTrue($current['payment_enabled']);
        $this->assertArrayNotHasKey('server_key', $current);
        $this->assertArrayNotHasKey('midtrans_server_key', $current);
        $this->assertStringNotContainsString($serverKey, json_encode($current, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString($encrypted, json_encode($current, JSON_THROW_ON_ERROR));

        $this->assertTrue(MidtransSettings::isConfigured());
        $this->assertTrue(MidtransSettings::isPaymentEnabled());
        $this->assertTrue(MidtransSettings::isPurchaseAvailable());
        $this->assertSame($serverKey, MidtransSettings::serverKeyForMode('sandbox'));
        $this->assertNull(MidtransSettings::serverKeyForMode('production'));
        $this->assertSame($clientKey, MidtransSettings::clientKey());

        $response = $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('Pembayaran Otomatis (Midtrans)')
            ->assertSee('SB-Mid-client-PUBLIC-5678')
            ->assertSee('1234')
            ->assertSee('key lengkap dan dapat didekripsi')
            ->assertDontSee($serverKey);

        $this->assertStringNotContainsString($serverKey, (string) $response->getContent());
        $this->assertStringNotContainsString($encrypted, (string) $response->getContent());
    }

    public function test_blank_server_key_keeps_existing_key_and_corrupted_key_is_reported(): void
    {
        $admin = $this->makeUser('midtrans-keep-admin@example.test', 'admin');
        $serverKey = 'SB-Mid-server-KEEP-4321';

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => $serverKey,
                'midtrans_client_key' => 'SB-Mid-client-FIRST-1111',
                'midtrans_payment_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings'));

        $encryptedBefore = $this->setting('midtrans_server_key');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => '',
                'midtrans_client_key' => 'SB-Mid-client-SECOND-2222',
                'midtrans_payment_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame($encryptedBefore, $this->setting('midtrans_server_key'));
        $this->assertSame('SB-Mid-client-SECOND-2222', $this->setting('midtrans_client_key'));
        $this->assertSame($serverKey, MidtransSettings::serverKeyForMode('sandbox'));
        $this->assertTrue(MidtransSettings::isConfigured());

        DB::table('app_settings')
            ->where('key', 'midtrans_server_key')
            ->update(['value' => 'bukan-ciphertext-yang-valid']);

        $current = MidtransSettings::current();
        $this->assertTrue($current['server_key_set']);
        $this->assertFalse($current['server_key_readable']);
        $this->assertNull($current['server_key_last_four']);
        $this->assertFalse($current['configured']);
        $this->assertFalse(MidtransSettings::isConfigured());
        $this->assertNull(MidtransSettings::serverKeyForMode('sandbox'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->get('/admin/settings')
            ->assertOk()
            ->assertSee('gagal didekripsi')
            ->assertSee('key belum lengkap atau tidak dapat didekripsi');
    }

    public function test_changing_mode_requires_reentering_both_keys(): void
    {
        $admin = $this->makeUser('midtrans-mode-admin@example.test', 'admin');
        $sandboxServerKey = 'SB-Mid-server-SANDBOX-1111';
        $sandboxClientKey = 'SB-Mid-client-SANDBOX-2222';

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '99000'])
            ->assertRedirect(route('admin.settings'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'sandbox',
                'midtrans_server_key' => $sandboxServerKey,
                'midtrans_client_key' => $sandboxClientKey,
                'midtrans_payment_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings'));

        $encryptedSandbox = $this->setting('midtrans_server_key');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'production',
                'midtrans_server_key' => '',
                'midtrans_client_key' => '',
                'midtrans_payment_enabled' => '0',
            ])
            ->assertSessionHasErrors(['midtrans_server_key', 'midtrans_client_key']);

        $this->assertSame('sandbox', $this->setting('midtrans_mode'));
        $this->assertSame('sandbox', $this->setting('midtrans_keys_mode'));
        $this->assertSame($encryptedSandbox, $this->setting('midtrans_server_key'));
        $this->assertSame($sandboxClientKey, $this->setting('midtrans_client_key'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'production',
                'midtrans_server_key' => 'Mid-server-PRODUCTION-9999',
                'midtrans_client_key' => $sandboxClientKey,
                'midtrans_payment_enabled' => '0',
            ])
            ->assertSessionHasErrors('midtrans_client_key')
            ->assertSessionDoesntHaveErrors('midtrans_server_key');

        $this->assertSame('sandbox', $this->setting('midtrans_mode'));
        $this->assertSame($encryptedSandbox, $this->setting('midtrans_server_key'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'production',
                'midtrans_server_key' => 'Mid-server-PRODUCTION-9999',
                'midtrans_client_key' => 'Mid-client-PRODUCTION-0000',
                'midtrans_payment_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('production', $this->setting('midtrans_mode'));
        $this->assertSame('production', $this->setting('midtrans_keys_mode'));
        $this->assertSame('Mid-client-PRODUCTION-0000', $this->setting('midtrans_client_key'));
        $this->assertSame('1', $this->setting('midtrans_payment_enabled'));
        $this->assertSame(
            'Mid-server-PRODUCTION-9999',
            Crypt::decryptString((string) $this->setting('midtrans_server_key')),
        );
        $this->assertSame('Mid-server-PRODUCTION-9999', MidtransSettings::serverKeyForMode('production'));
        $this->assertNull(MidtransSettings::serverKeyForMode('sandbox'));
        $this->assertTrue(MidtransSettings::isConfigured());
        $this->assertTrue(MidtransSettings::isPurchaseAvailable());
    }

    public function test_enabling_and_using_payment_requires_price_of_at_least_1000(): void
    {
        $admin = $this->makeUser('midtrans-price-admin@example.test', 'admin');
        $payload = [
            'midtrans_mode' => 'sandbox',
            'midtrans_server_key' => 'SB-Mid-server-PRICE-1234',
            'midtrans_client_key' => 'SB-Mid-client-PRICE-5678',
            'midtrans_payment_enabled' => '1',
        ];

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', $payload)
            ->assertSessionHasErrors('midtrans_payment_enabled');

        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_mode']);
        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_server_key']);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '500'])
            ->assertSessionHasErrors('pro_report_price');

        $this->assertDatabaseMissing('app_settings', ['key' => 'pro_report_price']);

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '1000'])
            ->assertRedirect(route('admin.settings'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', $payload)
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('1', $this->setting('midtrans_payment_enabled'));
        $this->assertTrue(MidtransSettings::isPurchaseAvailable());

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '0'])
            ->assertSessionHasErrors('pro_report_price');

        $this->assertSame('1000', $this->setting('pro_report_price'));

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                ...$payload,
                'midtrans_server_key' => '',
                'midtrans_payment_enabled' => '0',
            ])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('0', $this->setting('midtrans_payment_enabled'));
        $this->assertFalse(MidtransSettings::isPurchaseAvailable());

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/pro-report', ['pro_report_price' => '0'])
            ->assertRedirect(route('admin.settings'));

        $this->assertSame('', $this->setting('pro_report_price'));
    }

    public function test_midtrans_settings_validation_rejects_invalid_values(): void
    {
        $admin = $this->makeUser('midtrans-validation-admin@example.test', 'admin');

        $this->actingAs($admin)
            ->withSession($this->authSession())
            ->put('/admin/settings/midtrans', [
                'midtrans_mode' => 'staging',
                'midtrans_server_key' => str_repeat('a', 256),
                'midtrans_client_key' => str_repeat('b', 256),
                'midtrans_payment_enabled' => 'maybe',
            ])
            ->assertSessionHasErrors([
                'midtrans_mode',
                'midtrans_server_key',
                'midtrans_client_key',
                'midtrans_payment_enabled',
            ]);

        $this->assertDatabaseMissing('app_settings', ['key' => 'midtrans_mode']);
    }

    private function setting(string $key): ?string
    {
        $value = DB::table('app_settings')->where('key', $key)->value('value');

        return $value === null ? null : (string) $value;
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
