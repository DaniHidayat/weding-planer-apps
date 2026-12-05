<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\User;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use App\Models\Wedding;
use Database\Seeders\BudgetScenarioSeeder;
use Database\Seeders\GiftItemTemplateSeeder;
use Database\Seeders\SuperAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_accounts_are_customers_and_cannot_access_admin_panel(): void
    {
        $this->post('/register', [
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertRedirect(route('verification.notice'));

        $customer = User::query()->where('email', 'customer@example.test')->firstOrFail();
        $customer->forceFill(['email_verified_at' => now()])->save();
        $this->assertSame('customer', $customer->role);

        $this->actingAs($customer)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/admin')->assertForbidden();
    }

    public function test_superadmin_is_seeded_and_forced_to_change_the_initial_password(): void
    {
        config([
            'superadmin.email' => 'administrator@example.test',
            'superadmin.password' => 'Temporary-Password-123',
        ]);
        $this->seed(SuperAdminSeeder::class);

        $admin = User::query()->where('email', 'administrator@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->must_change_password);
        $this->assertTrue(Hash::check('Temporary-Password-123', $admin->password));

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/admin')->assertRedirect(route('account.password.edit'));

        $this->put('/account/password', [
            'current_password' => 'Temporary-Password-123',
            'password' => 'New-Secure-Password-456',
            'password_confirmation' => 'New-Secure-Password-456',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertFalse($admin->fresh()->must_change_password);
        $this->assertTrue(Hash::check('New-Secure-Password-456', $admin->fresh()->password));
    }

    public function test_admin_can_manage_catalog_and_customers_see_city_matched_recommendations(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('admin@example.test', 'admin');
        $this->asUser($admin)->post('/admin/master-data/cities', ['name' => 'Jakarta'])
            ->assertRedirect(route('admin.master-data.index', 'cities'));
        $city = City::query()->where('name', 'Jakarta')->firstOrFail();

        $this->post('/admin/master-data/vendor-categories', ['name' => 'Fotografi'])
            ->assertRedirect(route('admin.master-data.index', 'vendor-categories'));
        $category = VendorCategory::query()->where('name', 'Fotografi')->firstOrFail();

        $this->post('/admin/master-data/vendors', [
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Studio Melati',
            'phone' => '081234567890',
            'image' => UploadedFile::fake()->image('studio-melati.jpg'),
            'website_url' => 'https://example.test/vendor',
            'is_active' => '1',
        ])->assertRedirect(route('admin.master-data.index', 'vendors'));
        $recommendation = VendorCatalog::query()->where('name', 'Studio Melati')->firstOrFail();
        Storage::disk('public')->assertExists($recommendation->image_path);
        $emptyCategory = VendorCategory::query()->create(['name' => 'MUA']);

        $customer = $this->makeUser('bride@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'venue_city_id' => $city->id,
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($customer)->getJson('/api/v1/cities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jakarta');

        $this->asUser($customer)->get('/vendors')
            ->assertOk()
            ->assertSee('Studio Melati')
            ->assertSee('https://example.test/vendor')
            ->assertSee('Rekomendasi')
            ->assertSee('Vendor saya')
            ->assertSee('Cari kota rekomendasi')
            ->assertSee('data-city-list-search', false)
            ->assertSee('data-city-option', false)
            ->assertSee('aria-controls="vendor-city-options"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('onchange="this.form.requestSubmit()"', false)
            ->assertSee('Jakarta')
            ->assertSee($recommendation->image_url, false);

        $this->get("/vendors?tab=recommendations&category={$emptyCategory->id}")
            ->assertOk()
            ->assertSee('Tidak ada rekomendasi untuk kategori ini')
            ->assertSee('Lihat semua kategori');

        $this->get('/vendors?tab=mine')
            ->assertOk()
            ->assertSee('Tambah manual')
            ->assertDontSee('REKOMENDASI MASTER VENDOR');

        $this->post("/planner/vendor-recommendations/{$recommendation->id}")
            ->assertRedirect(route('planner.vendors', ['tab' => 'mine', 'city_id' => $city->id]))
            ->assertSessionHas('status', 'Vendor rekomendasi berhasil ditambahkan ke daftar.');

        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $wedding->id,
            'name' => 'Studio Melati',
            'category' => 'Fotografi',
            'website_url' => 'https://example.test/vendor',
        ]);

        $otherCity = City::query()->create(['name' => 'Bandung']);
        $otherCustomer = $this->makeUser('other-bride@example.test');
        $otherWedding = Wedding::query()->create([
            'owner_id' => $otherCustomer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'venue_city_id' => $otherCity->id,
        ]);
        $otherCustomer->weddings()->attach($otherWedding->id, ['role' => 'owner']);
        $this->asUser($otherCustomer)->post("/planner/vendor-recommendations/{$recommendation->id}")
            ->assertRedirect(route('planner.vendors', ['tab' => 'mine', 'city_id' => $city->id]));
        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $otherWedding->id,
            'name' => 'Studio Melati',
        ]);
    }

    public function test_admin_cannot_delete_a_city_used_by_a_wedding(): void
    {
        $admin = $this->makeUser('admin-city@example.test', 'admin');
        $city = City::query()->create(['name' => 'Yogyakarta']);
        $customer = $this->makeUser('customer-city@example.test');
        Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'venue_city_id' => $city->id,
        ]);

        $this->asUser($admin)->delete("/admin/master-data/cities/{$city->id}")
            ->assertRedirect(route('admin.master-data.index', 'cities'))
            ->assertSessionHasErrors('master_data');

        $this->assertDatabaseHas('cities', ['id' => $city->id]);
    }

    public function test_admin_master_data_and_user_pages_render(): void
    {
        $admin = $this->makeUser('admin-views@example.test', 'admin');
        $this->asUser($admin)->get('/admin')->assertOk()->assertSee('Panel administrator');

        foreach ([
            '/admin/users',
            '/admin/master-data/cities',
            '/admin/master-data/vendor-categories',
            '/admin/master-data/vendors',
            '/admin/master-data/gift-templates',
            '/admin/master-data/budget-scenarios',
        ] as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_admin_can_create_update_and_remove_user_accounts(): void
    {
        Notification::fake();
        $admin = $this->makeUser('manage-users@example.test', 'admin');

        $this->asUser($admin)->post('/admin/users', [
            'name' => 'New customer',
            'email' => 'new-customer@example.test',
            'role' => 'customer',
            'password' => 'Temporary-Password-123',
            'password_confirmation' => 'Temporary-Password-123',
        ])->assertRedirect(route('admin.users.index'));

        $managedUser = User::query()->where('email', 'new-customer@example.test')->firstOrFail();
        $this->assertSame('customer', $managedUser->role);
        $this->assertTrue($managedUser->must_change_password);
        $this->assertNull($managedUser->email_verified_at);

        $this->put("/admin/users/{$managedUser->id}", [
            'name' => 'Managed admin',
            'email' => $managedUser->email,
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertSame('admin', $managedUser->fresh()->role);
        $this->delete("/admin/users/{$managedUser->id}")
            ->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $managedUser->id]);
    }

    public function test_admin_can_update_the_donation_link_used_on_customer_dashboard(): void
    {
        $admin = $this->makeUser('donation-admin@example.test', 'admin');
        $donationUrl = 'https://donate.example.test/bismillah';

        $this->asUser($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Tautan donasi')
            ->assertSee('https://www.youtube.com/');

        $this->put('/admin/settings', ['donation_url' => $donationUrl])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Tautan donasi berhasil diperbarui.');

        $this->get('/admin/settings')
            ->assertSee('toast-success', false)
            ->assertSee('Tautan donasi berhasil diperbarui.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'donation_url',
            'value' => $donationUrl,
        ]);

        $customer = $this->makeUser('donation-customer@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($customer)->get('/dashboard')
            ->assertOk()
            ->assertSee('href="'.$donationUrl.'"', false);

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->put('/admin/settings', ['donation_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('donation_url');

        $this->get('/admin/settings')
            ->assertSee('toast-error', false)
            ->assertSee('role="alert"', false);
    }

    public function test_default_master_seeders_do_not_overwrite_admin_edits(): void
    {
        $this->seed([BudgetScenarioSeeder::class, GiftItemTemplateSeeder::class]);
        $scenario = DB::table('budget_scenarios')->orderBy('amount')->first();
        DB::table('budget_scenarios')->where('id', $scenario->id)->update(['name' => 'Custom budget']);
        DB::table('gift_item_templates')->where('name', 'Mukena')->update(['price' => 999_000]);

        $this->seed([BudgetScenarioSeeder::class, GiftItemTemplateSeeder::class]);

        $this->assertDatabaseHas('budget_scenarios', ['id' => $scenario->id, 'name' => 'Custom budget']);
        $this->assertDatabaseHas('gift_item_templates', ['name' => 'Mukena', 'price' => 999_000]);
    }

    public function test_manual_vendor_entry_remains_available_to_customers(): void
    {
        $customer = $this->makeUser('manual-vendor@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($customer)->post('/planner/vendors', [
            'category' => 'Catering',
            'name' => 'Vendor manual',
            'website_url' => 'https://example.test/manual',
            'status' => 'candidate',
        ])->assertRedirect(route('planner.vendors'));

        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $wedding->id,
            'name' => 'Vendor manual',
            'website_url' => 'https://example.test/manual',
        ]);

        $vendorId = DB::table('vendors')->where('wedding_id', $wedding->id)->value('id');
        $this->get('/vendors?tab=mine')
            ->assertOk()
            ->assertSee('vendor-edit-'.$vendorId)
            ->assertSee('data-open-dialog="vendor-edit-'.$vendorId.'"', false)
            ->assertSee('aria-label="Tutup form ubah vendor"', false);
    }

    public function test_changing_venue_city_updates_the_recommended_vendor_list(): void
    {
        $jakarta = City::query()->create(['name' => 'Jakarta']);
        $bandung = City::query()->create(['name' => 'Bandung']);
        $category = VendorCategory::query()->create(['name' => 'Catering']);
        VendorCatalog::query()->create([
            'city_id' => $jakarta->id,
            'vendor_category_id' => $category->id,
            'name' => 'Catering Jakarta',
            'is_active' => true,
        ]);
        $bandungVendor = VendorCatalog::query()->create([
            'city_id' => $bandung->id,
            'vendor_category_id' => $category->id,
            'name' => 'Catering Bandung',
            'is_active' => true,
        ]);

        $customer = $this->makeUser('change-city@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'venue_city_id' => $jakarta->id,
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);
        $this->asUser($customer)->get('/vendors')
            ->assertOk()
            ->assertSee('Catering Jakarta')
            ->assertDontSee('Catering Bandung');

        $this->get("/vendors?city_id={$bandung->id}")
            ->assertOk()
            ->assertSee('Catering Bandung')
            ->assertDontSee('Catering Jakarta');
        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'venue_city_id' => $jakarta->id,
        ]);
        $this->post("/planner/vendor-recommendations/{$bandungVendor->id}")
            ->assertRedirect(route('planner.vendors', ['tab' => 'mine', 'city_id' => $bandung->id]));
        $this->assertDatabaseHas('vendors', [
            'wedding_id' => $wedding->id,
            'name' => 'Catering Bandung',
        ]);

        $this->patch('/planner/wedding', [
            'bride_name' => 'Dina',
            'groom_name' => 'Arif',
            'wedding_date' => $wedding->wedding_date->toDateString(),
            'venue_city_id' => $bandung->id,
            'total_budget' => 0,
            'savings_target' => 0,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('weddings', [
            'id' => $wedding->id,
            'venue_city_id' => $bandung->id,
        ]);
        $this->get('/vendors')
            ->assertOk()
            ->assertSee('Catering Bandung')
            ->assertDontSee('Catering Jakarta');
    }

    public function test_admin_can_replace_and_remove_vendor_catalog_images(): void
    {
        Storage::fake('public');
        $admin = $this->makeUser('vendor-image-admin@example.test', 'admin');
        $city = City::query()->create(['name' => 'Surabaya']);
        $category = VendorCategory::query()->create(['name' => 'Dekorasi']);

        $this->asUser($admin)->post('/admin/master-data/vendors', [
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Dekorasi Mawar',
            'image' => UploadedFile::fake()->image('dekorasi-awal.jpg'),
            'is_active' => '1',
        ])->assertRedirect(route('admin.master-data.index', 'vendors'));

        $vendor = VendorCatalog::query()->where('name', 'Dekorasi Mawar')->firstOrFail();
        $originalImagePath = $vendor->image_path;
        Storage::disk('public')->assertExists($originalImagePath);
        $this->get('/admin/master-data/vendors')
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('name="image"', false)
            ->assertSee('data-image-preview-input', false)
            ->assertSee($vendor->image_url, false)
            ->assertSee('data-open-dialog="catalog-vendor-edit-'.$vendor->id.'"', false)
            ->assertSee('class="app-dialog admin-vendor-dialog"', false);

        $this->put("/admin/master-data/vendors/{$vendor->id}", [
            'image' => UploadedFile::fake()->image('dekorasi-baru.jpg'),
        ])->assertRedirect(route('admin.master-data.index', 'vendors'));

        $replacementImagePath = $vendor->fresh()->image_path;
        $this->assertNotSame($originalImagePath, $replacementImagePath);
        Storage::disk('public')->assertMissing($originalImagePath);
        Storage::disk('public')->assertExists($replacementImagePath);

        $this->delete("/admin/master-data/vendors/{$vendor->id}")
            ->assertRedirect(route('admin.master-data.index', 'vendors'));

        $this->assertDatabaseMissing('vendor_catalog', ['id' => $vendor->id]);
        Storage::disk('public')->assertMissing($replacementImagePath);
    }

    private function makeUser(string $email, string $role = 'customer'): User
    {
        $user = User::query()->create([
            'name' => 'Test User',
            'email' => $email,
            'password' => 'password-123',
            'role' => $role,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    private function asUser(User $user): static
    {
        return $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ]);
    }
}
