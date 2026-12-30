<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\GiftItemTemplate;
use App\Models\User;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use App\Models\Wedding;
use Database\Seeders\BudgetScenarioSeeder;
use Database\Seeders\CityCoordinateSeeder;
use Database\Seeders\GiftItemTemplateSeeder;
use Database\Seeders\SuperAdminSeeder;
use Database\Seeders\VendorCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_registered_accounts_are_customers_and_cannot_access_admin_panel(): void
    {
        $this->get('/register')->assertOk();
        $initialSessionId = $this->app['session']->getId();

        $this->post('/register', [
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => 'customer-password',
            'password_confirmation' => 'customer-password',
        ])->assertRedirect(route('verification.notice'));
        $this->assertSame('registration', session('ad_tracking_event'));

        $this->assertNotSame($initialSessionId, $this->app['session']->getId());
        $sessionExpiresAt = $this->app['session']->get('auth_absolute_expires_at');
        $this->assertGreaterThanOrEqual(now()->addDays(6)->timestamp, $sessionExpiresAt);
        $this->assertLessThanOrEqual(now()->addDays(8)->timestamp, $sessionExpiresAt);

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

        $this->get(route('account.password.edit'))
            ->assertOk()
            ->assertSee('Amankan akun administrator')
            ->assertSee('Kata sandi sementara saat ini')
            ->assertSee('Simpan &amp; masuk ke panel admin', false)
            ->assertSee('first-login-note', false);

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
            'price_min' => '2500000',
            'price_max' => '4500000',
            'price_unit' => 'paket',
            'phone' => '081234567890',
            'whatsapp' => '628123456789',
            'pic' => 'Dina',
            'image' => UploadedFile::fake()->image('studio-melati.jpg'),
            'website_url' => 'https://example.test/vendor',
            'is_active' => '1',
            'is_featured' => '1',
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'recommendations')
                ->where('recommendationCity.name', 'Jakarta')
                ->where('recommendedVendorCount', 1)
                ->where('recommendedVendors.data.0.name', 'Studio Melati')
                ->where('recommendedVendors.data.0.category', 'Fotografi')
                ->where('recommendedVendors.data.0.city', 'Jakarta')
                ->where('recommendedVendors.data.0.image_url', $recommendation->image_url)
                ->where('recommendedVendors.data.0.price_min', 2_500_000)
                ->where('recommendedVendors.data.0.price_max', 4_500_000)
                ->where('recommendedVendors.data.0.price_unit', 'paket')
                ->where('recommendedVendors.data.0.whatsapp', '628123456789')
                ->where('recommendedVendors.data.0.pic', 'Dina')
                ->has('cities')
                ->has('vendorCategories'));

        $this->get("/vendors?tab=recommendations&category={$emptyCategory->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'recommendations')
                ->where('filters.category', $emptyCategory->id)
                ->where('recommendedVendorCount', 0)
                ->has('recommendedVendors.data', 0));

        $this->get('/vendors?tab=mine')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'mine')
                ->where('myVendorsTotal', 0)
                ->has('myVendors.data', 0));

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

    public function test_admin_can_publish_a_structured_vendor_for_recommendations(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $admin = $this->makeUser('structured-vendor-admin@example.test', 'admin');
        $city = City::query()->create(['name' => 'Semarang']);
        $category = VendorCategory::query()->where('slug', 'venue')->firstOrFail();

        $this->asUser($admin)->get('/admin/master-data/vendors')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MasterData/Vendors/Index')
                ->has('cities', 1)
                ->where('cities.0.name', 'Semarang')
                ->has('categories')
                ->has('vendors', 0));

        $this->post('/admin/master-data/vendors', [
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Balai Puspa',
            'tagline' => 'Ballroom hangat untuk hari istimewa.',
            'price_min' => 25000000,
            'price_unit' => 'paket',
            'whatsapp' => '6281234567890',
            'status' => 'published',
            'is_verified' => '1',
            'is_featured' => '1',
            'attributes' => [
                'venue_type' => 'Ballroom hotel',
                'capacity_max' => '500',
                'in_house_catering' => '1',
            ],
        ])->assertRedirect(route('admin.master-data.index', 'vendors'));

        $vendor = VendorCatalog::query()->where('name', 'Balai Puspa')->firstOrFail();
        $this->assertSame('published', $vendor->status);
        $this->assertTrue($vendor->is_verified);
        $this->assertTrue($vendor->is_featured);
        $this->assertSame('500', (string) $vendor->categoryAttributes()['capacity_max']);
        VendorCatalog::query()->create([
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Venue Draft',
            'status' => 'draft',
            'is_active' => false,
        ]);

        $customer = $this->makeUser('structured-vendor-customer@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'venue_city_id' => $city->id,
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($customer)->get('/vendors')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('recommendedVendorCount', 1)
                ->where('recommendedVendors.data.0.name', 'Balai Puspa')
                ->where('recommendedVendors.data.0.tagline', 'Ballroom hangat untuk hari istimewa.')
                ->where('recommendedVendors.data.0.price_min', 25_000_000)
                ->where('recommendedVendors.data.0.card_details.1.value', '500 tamu')
                ->where('recommendedVendors.data.0.is_verified', true)
                ->where('recommendedVendors.data.0.is_featured', true));
    }

    public function test_vendor_category_master_data_seeds_the_ten_standard_categories_in_order(): void
    {
        $this->seed(VendorCategorySeeder::class);
        $expectedCategories = [
            'Venue',
            'Decoration',
            'Wedding Organizer',
            'MUA',
            'Catering',
            'Photography',
            'Attire',
            'Hand Bouquet',
            'MC',
            'Entertainment',
        ];

        $this->assertSame(
            $expectedCategories,
            VendorCategory::query()->orderBy('sort_order')->pluck('name')->all(),
        );

        $admin = $this->makeUser('vendor-categories-admin@example.test', 'admin');
        $this->asUser($admin)->get('/admin/master-data/vendor-categories')
            ->assertOk()
            ->assertSee('Sepuluh kategori standar')
            ->assertSee('vendor-categories-table')
            ->assertSee('wedding-organizer')
            ->assertSee('hand-bouquet')
            ->assertSee('Field khusus');

        $venue = VendorCategory::query()->where('slug', 'venue')->firstOrFail();
        $this->delete("/admin/master-data/vendor-categories/{$venue->id}")
            ->assertRedirect(route('admin.master-data.index', 'vendor-categories'))
            ->assertSessionHasErrors();

        $this->assertDatabaseHas('vendor_categories', ['id' => $venue->id, 'name' => 'Venue']);
    }

    public function test_city_coordinate_seeder_imports_records_without_replacing_existing_city_ids(): void
    {
        $existingCity = City::query()->create(['name' => 'Yogyakarta']);
        $existingId = $existingCity->id;

        $this->seed(CityCoordinateSeeder::class);
        $importedCity = City::query()->where('name', 'Yogyakarta')->firstOrFail();
        $this->assertSame($existingId, $importedCity->id);
        $this->assertNotNull($importedCity->latitude);
        $this->assertNotNull($importedCity->longitude);

        $cityCount = City::query()->count();
        $this->seed(CityCoordinateSeeder::class);

        $this->assertSame($cityCount, City::query()->count());
        $this->assertSame($existingId, City::query()->where('name', 'Yogyakarta')->value('id'));
    }

    public function test_admin_can_manage_city_coordinates_and_city_api_exposes_them(): void
    {
        $admin = $this->makeUser('city-coordinates-admin@example.test', 'admin');
        $this->asUser($admin)->post('/admin/master-data/cities', [
            'name' => 'Jakarta',
            'latitude' => '-6.2',
            'longitude' => '106.8',
        ])->assertRedirect(route('admin.master-data.index', 'cities'));

        $city = City::query()->where('name', 'Jakarta')->firstOrFail();
        $this->assertSame(-6.2, $city->latitude);
        $this->assertSame(106.8, $city->longitude);

        $this->get('/admin/master-data/cities')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MasterData/Cities/Index')
                ->where('cities.0.name', 'Jakarta')
                ->where('cities.0.latitude', -6.2)
                ->where('cities.0.longitude', 106.8));

        $this->getJson('/api/v1/cities')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Jakarta')
            ->assertJsonPath('data.0.latitude', -6.2)
            ->assertJsonPath('data.0.longitude', 106.8);

        $this->put(route('admin.master-data.update', ['cities', $city->id]), [
            'name' => 'Jakarta',
            'latitude' => '-6.3',
            'longitude' => '106.9',
        ])->assertRedirect(route('admin.master-data.index', 'cities'));

        $this->assertSame(-6.3, $city->fresh()->latitude);
        $this->assertSame(106.9, $city->fresh()->longitude);
    }

    public function test_admin_cannot_save_out_of_range_city_coordinates(): void
    {
        $admin = $this->makeUser('invalid-city-coordinates-admin@example.test', 'admin');

        $this->asUser($admin)
            ->from('/admin/master-data/cities')
            ->post('/admin/master-data/cities', [
                'name' => 'Invalid Coordinates City',
                'latitude' => '91',
                'longitude' => '181',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);

        $this->assertDatabaseMissing('cities', ['name' => 'Invalid Coordinates City']);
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
        $this->seed(GiftItemTemplateSeeder::class);
        $admin = $this->makeUser('admin-views@example.test', 'admin');
        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('userName', 'Test User')
                ->has('counts')
                ->has('analytics.stats')
                ->has('analytics.growth', 6)
                ->has('analytics.upcoming_months', 6)
                ->has('sections', 5));

        foreach ([
            '/admin/users',
            '/admin/master-data/cities',
            '/admin/master-data/vendor-categories',
            '/admin/master-data/vendors',
            '/admin/master-data/gift-templates',
            '/admin/master-data/budget-scenarios',
        ] as $path) {
            $response = $this->get($path)->assertOk();
            if ($path === '/admin/master-data/vendors') {
                $response->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/MasterData/Vendors/Index'));
            } elseif ($path === '/admin/master-data/cities') {
                $response->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/MasterData/Cities/Index')
                    ->has('cities', 0)
                    ->has('sections', 5));
            } elseif ($path === '/admin/master-data/budget-scenarios') {
                $response->assertInertia(fn (Assert $page) => $page
                    ->component('Admin/MasterData/BudgetScenarios/Index')
                    ->has('scenarios', 0)
                    ->has('sections', 5));
            } elseif (str_starts_with($path, '/admin/master-data/')) {
                $response->assertSee('data-table-search', false)
                    ->assertSee('table-empty-state-icon', false);
            }
            if ($path === '/admin/master-data/gift-templates') {
                $response->assertSee('data-add-purchase-link', false)
                    ->assertSee('purchase_urls[]', false)
                    ->assertSee('admin-gift-template-dialog', false)
                    ->assertSee('data-close-dialog', false);
            }
        }

        $this->get('/admin/master-data/cities')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MasterData/Cities/Index')
                ->has('cities', 0));
    }

    public function test_admin_dashboard_displays_analytics_for_accounts_and_weddings(): void
    {
        $admin = $this->makeUser('analytics-admin@example.test', 'admin');
        $customer = $this->makeUser('analytics-customer@example.test');
        $city = City::query()->create(['name' => 'Bandung']);

        Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Dani',
            'bride_name' => 'Alya',
            'wedding_date' => now()->addDays(30)->toDateString(),
            'venue_city_id' => $city->id,
        ]);
        DB::table('daily_visitors')->insert([
            [
                'visitor_date' => now()->subDay()->toDateString(),
                'visitor_hash' => hash('sha256', 'yesterday-visitor'),
                'source' => 'Google',
                'created_at' => now()->subDay(),
            ],
            [
                'visitor_date' => now()->toDateString(),
                'visitor_hash' => hash('sha256', 'today-visitor-1'),
                'source' => 'Instagram',
                'created_at' => now(),
            ],
            [
                'visitor_date' => now()->toDateString(),
                'visitor_hash' => hash('sha256', 'today-visitor-2'),
                'source' => 'Google',
                'created_at' => now(),
            ],
        ]);

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.stats.weddings', 1)
                ->where('analytics.stats.dated_weddings', 1)
                ->has('analytics.growth', 6)
                ->where('analytics.growth.5.customers', 1)
                ->where('analytics.growth.5.weddings', 1)
                ->has('analytics.upcoming_months', 6)
                ->has('analytics.top_cities', 1)
                ->where('analytics.top_cities.0.name', 'Bandung')
                ->where('analytics.top_cities.0.wedding_count', 1)
                ->has('analytics.daily_visitors', 30)
                ->where('analytics.daily_visitors.28.count', 1)
                ->where('analytics.daily_visitors.29.count', 2)
                ->where('analytics.traffic_total', 3)
                ->has('analytics.traffic_sources', 2)
                ->where('analytics.traffic_sources.0.source', 'Google')
                ->where('analytics.traffic_sources.0.count', 2)
                ->where('analytics.traffic_sources.0.percent', 66.7)
                ->where('analytics.traffic_sources.1.source', 'Instagram')
                ->where('analytics.traffic_sources.1.percent', 33.3)
                ->has('analytics.daily_traffic_sources', 30)
                ->where('analytics.daily_traffic_sources.28.total', 1)
                ->where('analytics.daily_traffic_sources.28.sources.0.source', 'Google')
                ->where('analytics.daily_traffic_sources.28.sources.0.count', 1)
                ->where('analytics.daily_traffic_sources.29.total', 2)
                ->has('analytics.daily_traffic_sources.29.sources', 2)
                ->has('analytics.hourly_visitors', 24));
    }

    public function test_dashboard_user_growth_chart_shows_daily_data_and_filters_by_date_range(): void
    {
        $admin = $this->makeUser('growth-admin@example.test', 'admin');
        DB::table('users')->where('id', $admin->id)->update([
            'created_at' => now()->subDays(60)->setTime(9, 0),
        ]);

        $oldCustomer = $this->makeUser('growth-old@example.test');
        DB::table('users')->where('id', $oldCustomer->id)->update([
            'created_at' => now()->subDays(40)->setTime(12, 0),
        ]);

        foreach (['growth-first@example.test', 'growth-second@example.test'] as $email) {
            $customer = $this->makeUser($email);
            DB::table('users')->where('id', $customer->id)->update([
                'created_at' => now()->subDays(2)->setTime(15, 0),
            ]);
        }

        $defaultStart = now()->subDays(29)->toDateString();
        $defaultEnd = now()->toDateString();

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.user_growth.period.start', $defaultStart)
                ->where('analytics.user_growth.period.end', $defaultEnd)
                ->where('analytics.user_growth.period.days', 30)
                ->where('analytics.user_growth.period.is_default', true)
                ->has('analytics.user_growth.daily', 30)
                ->where('analytics.user_growth.daily.27.date', now()->subDays(2)->toDateString())
                ->where('analytics.user_growth.daily.27.count', 2)
                ->where('analytics.user_growth.daily.27.total_accounts', 4)
                ->where('analytics.user_growth.daily.29.count', 0)
                ->where('analytics.user_growth.daily.29.total_accounts', 4)
                ->where('analytics.user_growth.summary.new_accounts', 2)
                ->where('analytics.user_growth.summary.total_accounts', 4)
                ->where('analytics.user_growth.summary.average_per_day', 0.1)
                ->where('analytics.user_growth.summary.peak_count', 2));

        $rangeStart = now()->subDays(45)->toDateString();
        $rangeEnd = now()->subDays(39)->toDateString();

        $this->asUser($admin)->get("/admin?growth_start={$rangeStart}&growth_end={$rangeEnd}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.user_growth.period.start', $rangeStart)
                ->where('analytics.user_growth.period.end', $rangeEnd)
                ->where('analytics.user_growth.period.days', 7)
                ->where('analytics.user_growth.period.is_default', false)
                ->has('analytics.user_growth.daily', 7)
                ->where('analytics.user_growth.daily.0.total_accounts', 1)
                ->where('analytics.user_growth.daily.5.date', now()->subDays(40)->toDateString())
                ->where('analytics.user_growth.daily.5.count', 1)
                ->where('analytics.user_growth.daily.5.total_accounts', 2)
                ->where('analytics.user_growth.summary.new_accounts', 1)
                ->where('analytics.user_growth.summary.total_accounts', 2)
                ->where('analytics.user_growth.summary.average_per_day', 0.1)
                ->where('analytics.user_growth.summary.peak_count', 1));

        $this->asUser($admin)->get("/admin?growth_start={$rangeEnd}&growth_end={$rangeStart}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.user_growth.period.start', $rangeStart)
                ->where('analytics.user_growth.period.end', $rangeEnd)
                ->where('analytics.user_growth.period.days', 7));

        $this->asUser($admin)->get('/admin?growth_start=2026-02-31&growth_end=invalid')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.user_growth.period.start', $defaultStart)
                ->where('analytics.user_growth.period.end', $defaultEnd)
                ->where('analytics.user_growth.period.is_default', true));

        $this->asUser($admin)->get('/admin?growth_start='.now()->subDays(500)->toDateString().'&growth_end='.$defaultEnd)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.user_growth.period.start', now()->subDays(365)->toDateString())
                ->where('analytics.user_growth.period.end', $defaultEnd)
                ->where('analytics.user_growth.period.days', 366));
    }

    public function test_dashboard_traffic_period_filter_groups_daily_weekly_and_monthly(): void
    {
        $admin = $this->makeUser('period-admin@example.test', 'admin');

        DB::table('daily_visitors')->insert([
            [
                'visitor_date' => now()->toDateString(),
                'visitor_hash' => hash('sha256', 'period-today'),
                'source' => 'Google',
                'country' => 'LOKAL',
                'created_at' => now(),
            ],
            [
                'visitor_date' => now()->subDays(2)->toDateString(),
                'visitor_hash' => hash('sha256', 'period-2-days'),
                'source' => 'Instagram',
                'country' => 'LOKAL',
                'created_at' => now()->subDays(2),
            ],
            [
                'visitor_date' => now()->subDays(40)->toDateString(),
                'visitor_hash' => hash('sha256', 'period-40-days'),
                'source' => 'TikTok',
                'country' => '',
                'created_at' => now()->subDays(40),
            ],
        ]);

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.period.key', 'daily')
                ->where('analytics.period.range_label', '30 hari terakhir')
                ->has('analytics.daily_visitors', 30)
                ->has('analytics.daily_traffic_sources', 30)
                ->where('analytics.traffic_total', 2)
                ->has('analytics.traffic_sources', 2)
                ->where('analytics.country_total', 2)
                ->has('analytics.traffic_countries', 2)
                ->where('analytics.traffic_countries.0.country', 'Indonesia')
                ->where('analytics.traffic_countries.0.count', 0)
                ->where('analytics.traffic_countries.0.highlight', true)
                ->where('analytics.traffic_countries.1.country', 'Lokal')
                ->where('analytics.traffic_countries.1.count', 2)
                ->where('analytics.device_total', 2)
                ->has('analytics.device_types', 1)
                ->where('analytics.device_types.0.key', 'unknown')
                ->where('analytics.device_types.0.count', 2)
                ->where('analytics.device_operating_systems.0.label', 'Tidak diketahui')
                ->where('analytics.device_browsers.0.label', 'Tidak diketahui')
                ->where('analytics.device_brands.0.label', 'Tidak diketahui'));

        $this->asUser($admin)->get('/admin?period=weekly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.period.key', 'weekly')
                ->where('analytics.period.range_label', '12 minggu terakhir')
                ->has('analytics.daily_visitors', 12)
                ->has('analytics.daily_traffic_sources', 12)
                ->where('analytics.traffic_total', 3)
                ->has('analytics.traffic_sources', 3)
                ->where('analytics.country_total', 2)
                ->where('analytics.country_period.key', '30d')
                ->has('analytics.traffic_countries', 2)
                ->where('analytics.traffic_countries.0.country', 'Indonesia')
                ->where('analytics.traffic_countries.0.count', 0)
                ->where('analytics.traffic_countries.1.country', 'Lokal')
                ->where('analytics.traffic_countries.1.count', 2)
                ->where('analytics.device_period.key', '30d')
                ->where('analytics.device_total', 2)
                ->where('analytics.device_types.0.key', 'unknown')
                ->where('analytics.device_types.0.count', 2));

        $this->asUser($admin)->get('/admin?period=monthly')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.period.key', 'monthly')
                ->where('analytics.period.range_label', '12 bulan terakhir')
                ->has('analytics.daily_visitors', 12)
                ->has('analytics.daily_traffic_sources', 12)
                ->where('analytics.traffic_total', 3)
                ->has('analytics.traffic_sources', 3)
                ->where('analytics.country_total', 3));

        $this->asUser($admin)->get('/admin?period=unknown')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.period.key', 'daily')
                ->has('analytics.daily_visitors', 30));
    }

    public function test_dashboard_pins_indonesia_as_primary_country(): void
    {
        $admin = $this->makeUser('country-focus-admin@example.test', 'admin');

        $countries = ['ID', 'US', 'US', 'US', 'US', 'SG', 'SG', 'SG', 'MY', 'MY', 'AU', 'NL', 'DE'];
        $rows = [];
        foreach ($countries as $index => $country) {
            $rows[] = [
                'visitor_date' => now()->toDateString(),
                'visitor_hash' => hash('sha256', 'focus-'.$index),
                'source' => 'Langsung',
                'country' => $country,
                'created_at' => now(),
            ];
        }
        DB::table('daily_visitors')->insert($rows);

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.country_total', 13)
                ->has('analytics.traffic_countries', 6)
                ->where('analytics.traffic_countries.0.country', 'Indonesia')
                ->where('analytics.traffic_countries.0.count', 1)
                ->where('analytics.traffic_countries.0.highlight', true)
                ->where('analytics.traffic_countries.1.country', 'Amerika Serikat')
                ->where('analytics.traffic_countries.1.count', 4)
                ->where('analytics.traffic_countries.5.country', 'Lainnya'));
    }

    public function test_dashboard_country_period_filter_supports_today_7d_and_30d(): void
    {
        $admin = $this->makeUser('country-period-admin@example.test', 'admin');

        DB::table('daily_visitors')->insert([
            ['visitor_date' => now()->toDateString(), 'visitor_hash' => hash('sha256', 'country-today'), 'source' => 'Langsung', 'country' => 'US', 'created_at' => now()],
            ['visitor_date' => now()->subDays(3)->toDateString(), 'visitor_hash' => hash('sha256', 'country-3d'), 'source' => 'Langsung', 'country' => 'SG', 'created_at' => now()->subDays(3)],
            ['visitor_date' => now()->subDays(3)->toDateString(), 'visitor_hash' => hash('sha256', 'country-3d-2'), 'source' => 'Langsung', 'country' => 'SG', 'created_at' => now()->subDays(3)],
            ['visitor_date' => now()->subDays(20)->toDateString(), 'visitor_hash' => hash('sha256', 'country-20d'), 'source' => 'Langsung', 'country' => 'MY', 'created_at' => now()->subDays(20)],
        ]);

        $this->asUser($admin)->get('/admin?country_range=today')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.country_period.key', 'today')
                ->where('analytics.country_total', 1)
                ->where('analytics.traffic_countries.0.country', 'Indonesia')
                ->where('analytics.traffic_countries.0.count', 0)
                ->where('analytics.traffic_countries.1.country', 'Amerika Serikat')
                ->where('analytics.traffic_countries.1.count', 1));

        $this->asUser($admin)->get('/admin?country_range=7d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.country_period.key', '7d')
                ->where('analytics.country_total', 3)
                ->where('analytics.traffic_countries.1.country', 'Singapura')
                ->where('analytics.traffic_countries.1.count', 2)
                ->where('analytics.traffic_countries.2.country', 'Amerika Serikat'));

        $this->asUser($admin)->get('/admin?country_range=30d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.country_period.key', '30d')
                ->where('analytics.country_total', 4));

        $this->asUser($admin)->get('/admin?country_range=invalid')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.country_period.key', '30d'));
    }

    public function test_homepage_visits_are_recorded_per_hour_and_shown_in_dashboard(): void
    {
        $admin = $this->makeUser('hourly-admin@example.test', 'admin');
        $visitorId = (string) Str::uuid();
        $otherVisitorId = (string) Str::uuid();

        $this->travelTo(now()->setTime(9, 15));
        $this->withCookie('bn_visitor_id', $visitorId)->get('/')->assertOk();
        $this->withCookie('bn_visitor_id', $visitorId)->get('/')->assertOk();
        $this->withCookie('bn_visitor_id', $otherVisitorId)->get('/')->assertOk();

        $this->travelTo(now()->setTime(14, 30));
        $this->withCookie('bn_visitor_id', $visitorId)->get('/')->assertOk();

        $this->assertDatabaseCount('daily_visitors', 2);
        $this->assertDatabaseCount('visitor_visits', 4);

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->has('analytics.hourly_visitors', 24)
                ->where('analytics.hourly_visitors.9.count', 3)
                ->where('analytics.hourly_visitors.9.unique', 2)
                ->where('analytics.hourly_visitors.14.count', 1)
                ->where('analytics.hourly_visitors.14.unique', 1)
                ->where('analytics.hourly_total', 4)
                ->where('analytics.hourly_unique_total', 2)
                ->has('analytics.daily_traffic_sources', 30)
                ->where('analytics.daily_traffic_sources.29.total', 2)
                ->has('analytics.daily_traffic_sources.29.sources', 1)
                ->where('analytics.daily_traffic_sources.29.sources.0.source', 'Langsung')
                ->where('analytics.daily_traffic_sources.29.sources.0.count', 2)
                ->where('analytics.daily_traffic_sources.29.sources.0.percent', 100));

        $this->travelBack();
    }

    public function test_homepage_visits_record_device_source_and_show_in_dashboard(): void
    {
        $admin = $this->makeUser('device-admin@example.test', 'admin');
        $android = 'Mozilla/5.0 (Linux; Android 14; SM-S918B) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Mobile Safari/537.36';
        $iphone = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';
        $windows = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36 Edg/131.0.0.0';

        $this->travelTo(now()->setTime(10, 0));
        $this->withHeader('User-Agent', $android)->get('/')->assertOk();
        $this->withHeader('User-Agent', $iphone)->get('/')->assertOk();
        $this->withHeader('User-Agent', $windows)->get('/')->assertOk();

        $this->assertDatabaseCount('daily_visitors', 3);
        $this->assertDatabaseCount('visitor_visits', 3);
        $this->assertDatabaseHas('daily_visitors', [
            'device_type' => 'mobile',
            'device_os' => 'android',
            'device_browser' => 'chrome',
            'device_brand' => 'samsung',
        ]);
        $this->assertDatabaseHas('daily_visitors', [
            'device_type' => 'mobile',
            'device_os' => 'ios',
            'device_browser' => 'safari',
            'device_brand' => 'apple',
        ]);
        $this->assertDatabaseHas('daily_visitors', [
            'device_type' => 'desktop',
            'device_os' => 'windows',
            'device_browser' => 'edge',
            'device_brand' => null,
        ]);
        $this->assertDatabaseHas('visitor_visits', [
            'device_type' => 'desktop',
            'device_os' => 'windows',
            'device_browser' => 'edge',
        ]);

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.device_total', 3)
                ->has('analytics.device_types', 2)
                ->where('analytics.device_types.0.key', 'mobile')
                ->where('analytics.device_types.0.count', 2)
                ->where('analytics.device_types.0.percent', 66.7)
                ->where('analytics.device_types.1.key', 'desktop')
                ->where('analytics.device_types.1.count', 1)
                ->where('analytics.device_types.1.percent', 33.3)
                ->has('analytics.device_operating_systems', 3)
                ->where('analytics.device_operating_systems.0.label', 'Android')
                ->where('analytics.device_operating_systems.1.label', 'Windows')
                ->where('analytics.device_operating_systems.2.label', 'iOS')
                ->has('analytics.device_browsers', 3)
                ->where('analytics.device_browsers.0.label', 'Google Chrome')
                ->where('analytics.device_browsers.1.label', 'Microsoft Edge')
                ->where('analytics.device_browsers.2.label', 'Safari')
                ->has('analytics.device_brands', 3)
                ->where('analytics.device_brands.0.label', 'Apple')
                ->where('analytics.device_brands.1.label', 'Samsung')
                ->where('analytics.device_brands.2.label', 'Tidak diketahui'));

        $this->travelBack();
    }

    public function test_device_source_filter_supports_today_7_days_and_30_days(): void
    {
        $admin = $this->makeUser('device-range-admin@example.test', 'admin');
        $now = now();

        DB::table('daily_visitors')->insert([
            [
                'visitor_date' => $now->toDateString(),
                'visitor_hash' => hash('sha256', 'device-range-today-1'),
                'source' => 'Google',
                'device_type' => 'mobile',
                'device_os' => 'android',
                'device_browser' => 'chrome',
                'device_brand' => 'samsung',
                'created_at' => $now,
            ],
            [
                'visitor_date' => $now->toDateString(),
                'visitor_hash' => hash('sha256', 'device-range-today-2'),
                'source' => 'Instagram',
                'device_type' => 'mobile',
                'device_os' => 'ios',
                'device_browser' => 'safari',
                'device_brand' => 'apple',
                'created_at' => $now,
            ],
            [
                'visitor_date' => $now->copy()->subDays(3)->toDateString(),
                'visitor_hash' => hash('sha256', 'device-range-3-days'),
                'source' => 'Google',
                'device_type' => 'mobile',
                'device_os' => 'android',
                'device_browser' => 'chrome',
                'device_brand' => 'xiaomi',
                'created_at' => $now->copy()->subDays(3),
            ],
            [
                'visitor_date' => $now->copy()->subDays(10)->toDateString(),
                'visitor_hash' => hash('sha256', 'device-range-10-days'),
                'source' => 'Langsung',
                'device_type' => 'desktop',
                'device_os' => 'windows',
                'device_browser' => 'edge',
                'device_brand' => null,
                'created_at' => $now->copy()->subDays(10),
            ],
            [
                'visitor_date' => $now->copy()->subDays(40)->toDateString(),
                'visitor_hash' => hash('sha256', 'device-range-40-days'),
                'source' => 'Google',
                'device_type' => 'tablet',
                'device_os' => 'android',
                'device_browser' => 'chrome',
                'device_brand' => 'samsung',
                'created_at' => $now->copy()->subDays(40),
            ],
        ]);

        $this->asUser($admin)->get('/admin?device_range=today')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.device_period.key', 'today')
                ->where('analytics.device_period.label', 'Hari ini')
                ->where('analytics.device_period.days', 1)
                ->where('analytics.device_total', 2)
                ->has('analytics.device_types', 1)
                ->where('analytics.device_types.0.key', 'mobile')
                ->where('analytics.device_types.0.count', 2)
                ->has('analytics.device_operating_systems', 2)
                ->where('analytics.device_operating_systems.0.label', 'Android')
                ->where('analytics.device_operating_systems.1.label', 'iOS'));

        $this->asUser($admin)->get('/admin?device_range=7d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.device_period.key', '7d')
                ->where('analytics.device_period.label', '7 hari')
                ->where('analytics.device_period.days', 7)
                ->where('analytics.device_total', 3)
                ->has('analytics.device_types', 1)
                ->where('analytics.device_types.0.key', 'mobile')
                ->where('analytics.device_types.0.count', 3)
                ->where('analytics.device_operating_systems.0.label', 'Android')
                ->where('analytics.device_operating_systems.0.count', 2)
                ->where('analytics.device_browsers.0.label', 'Google Chrome')
                ->where('analytics.device_browsers.0.count', 2));

        $this->asUser($admin)->get('/admin?device_range=30d')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.device_period.key', '30d')
                ->where('analytics.device_period.label', '30 hari')
                ->where('analytics.device_period.days', 30)
                ->where('analytics.device_total', 4)
                ->has('analytics.device_types', 2)
                ->where('analytics.device_types.0.key', 'mobile')
                ->where('analytics.device_types.0.count', 3)
                ->where('analytics.device_types.1.key', 'desktop')
                ->where('analytics.device_types.1.count', 1));

        $this->asUser($admin)->get('/admin?period=weekly&device_range=invalid')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('analytics.period.key', 'weekly')
                ->where('analytics.device_period.key', '30d')
                ->where('analytics.device_total', 4));
    }

    public function test_landing_register_button_clicks_are_tracked_and_shown_in_dashboard(): void
    {
        $admin = $this->makeUser('event-admin@example.test', 'admin');
        $visitorId = (string) Str::uuid();

        $this->withCookie('bn_visitor_id', $visitorId)
            ->postJson(route('landing-events.store'), [
                'name' => 'register_click',
                'label' => 'Header',
            ])->assertNoContent();

        $this->withCookie('bn_visitor_id', $visitorId)
            ->postJson(route('landing-events.store'), [
                'name' => 'register_click',
                'label' => 'Form pendaftaran',
            ])->assertNoContent();

        $this->assertDatabaseCount('landing_events', 2);
        $this->assertDatabaseHas('landing_events', ['name' => 'register_click', 'label' => 'Header']);

        $this->postJson(route('landing-events.store'), ['name' => 'unknown_event'])
            ->assertUnprocessable();

        $this->asUser($admin)->get('/admin')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard/Index')
                ->where('analytics.register_events.clicks_today', 2)
                ->where('analytics.register_events.clicks_30_days', 2)
                ->where('analytics.register_events.unique_30_days', 1)
                ->has('analytics.register_events.positions', 2));
    }

    public function test_homepage_counts_a_browser_once_per_day_and_again_on_a_new_day(): void
    {
        $this->travelTo(now()->startOfDay());

        $firstResponse = $this->get('/');
        $cookie = $firstResponse->getCookie('bn_visitor_id');

        $firstResponse->assertOk();
        $this->assertNotNull($cookie);
        $this->assertDatabaseCount('daily_visitors', 1);
        $this->assertDatabaseMissing('daily_visitors', ['visitor_hash' => $cookie?->getValue()]);
        $this->assertDatabaseHas('daily_visitors', ['source' => 'Langsung']);

        $this->withCookie('bn_visitor_id', $cookie->getValue())->get('/')->assertOk();
        $this->assertDatabaseCount('daily_visitors', 1);

        $this->travelTo(now()->addDay());
        $this->withCookie('bn_visitor_id', $cookie->getValue())
            ->withHeader('Referer', 'https://www.google.com/search?q=wedding')
            ->get('/')
            ->assertOk();
        $this->assertDatabaseCount('daily_visitors', 2);
        $this->assertDatabaseHas('daily_visitors', [
            'visitor_date' => now()->toDateString(),
            'source' => 'Google',
        ]);

        $this->travelBack();
    }

    public function test_admin_can_save_multiple_purchase_links_for_gift_templates(): void
    {
        $admin = $this->makeUser('gift-links-admin@example.test', 'admin');
        $links = [
            'https://store.example.test/item-one',
            'https://shop.example.test/item-one',
        ];

        $this->asUser($admin)->post('/admin/master-data/gift-templates', [
            'name' => 'Template dengan banyak tautan',
            'category' => 'Perlengkapan',
            'price' => 125000,
            'sort_order' => 0,
            'purchase_urls' => $links,
        ])->assertRedirect(route('admin.master-data.index', 'gift-templates'));

        $template = GiftItemTemplate::query()->where('name', 'Template dengan banyak tautan')->firstOrFail();
        $this->assertSame($links, $template->purchaseLinks());
        $this->assertSame($links[0], $template->purchase_url);

        $updatedLinks = ['https://market.example.test/updated-item'];
        $this->asUser($admin)->put("/admin/master-data/gift-templates/{$template->id}", [
            'name' => $template->name,
            'category' => $template->category,
            'price' => $template->price,
            'sort_order' => $template->sort_order,
            'purchase_urls' => $updatedLinks,
        ])->assertRedirect(route('admin.master-data.index', 'gift-templates'));

        $this->assertSame($updatedLinks, $template->fresh()->purchaseLinks());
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

    public function test_admin_users_page_shows_registration_method_and_filters_by_it(): void
    {
        $admin = $this->makeUser('method-admin@example.test', 'admin');
        $googleUser = $this->makeUser('google-user@example.test');
        $googleUser->authIdentities()->create([
            'provider' => 'google',
            'provider_uid' => 'google-uid-1',
        ]);
        $emailUser = $this->makeUser('email-user@example.test');
        $emailUser->authIdentities()->create([
            'provider' => 'email',
            'provider_uid' => $emailUser->email,
        ]);

        $this->asUser($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('Metode daftar')
            ->assertSee('status-badge google', false)
            ->assertSee('status-badge email', false)
            ->assertSee($googleUser->email)
            ->assertSee($emailUser->email);

        $this->get('/admin/users?q=&role=all&method=google')
            ->assertOk()
            ->assertSee($googleUser->email)
            ->assertDontSee($emailUser->email);

        $this->get('/admin/users?method=email')
            ->assertOk()
            ->assertSee($emailUser->email)
            ->assertDontSee($googleUser->email);

        $this->get('/admin/users?q=&role=all&method=all')
            ->assertOk()
            ->assertSee($googleUser->email)
            ->assertSee($emailUser->email);
    }

    public function test_admin_users_pagination_renders_admin_styled_navigation(): void
    {
        $admin = $this->makeUser('pagination-admin@example.test', 'admin');
        foreach (range(1, 21) as $index) {
            $this->makeUser("pagination-user-{$index}@example.test");
        }

        $this->asUser($admin)->get('/admin/users')
            ->assertOk()
            ->assertSee('pagination-bar', false)
            ->assertSee('pagination-link', false)
            ->assertSee('Ke halaman 2', false)
            ->assertDontSee('sm:flex-1', false);

        $this->get('/admin/users?page=2')
            ->assertOk()
            ->assertSee('pagination-link is-current', false);
    }

    public function test_admin_can_update_the_donation_link_used_on_customer_dashboard(): void
    {
        $admin = $this->makeUser('donation-admin@example.test', 'admin');
        $donationUrl = 'https://donate.example.test/bismillah';

        $this->asUser($admin)->get('/admin/settings')
            ->assertOk()
            ->assertSee('Pengaturan situs')
            ->assertSee('https://www.youtube.com/')
            ->assertSee('name="donation_prompt_enabled"', false);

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

        $this->asUser($admin)->put('/admin/settings/donation-prompt', [
            'donation_prompt_enabled' => '0',
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Modal donasi berhasil dinonaktifkan untuk customer.');
        $this->assertDatabaseHas('app_settings', [
            'key' => 'donation_prompt_enabled',
            'value' => '0',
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('donationUrl', $donationUrl)
                ->where('donationPromptEnabled', false));

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->put('/admin/settings/donation-prompt', [
            'donation_prompt_enabled' => '1',
        ])->assertRedirect(route('admin.settings'));

        $this->asUser($customer)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('donationPromptEnabled', true));

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->put('/admin/settings', ['donation_url' => 'javascript:alert(1)'])
            ->assertSessionHasErrors('donation_url');

        $this->get('/admin/settings')
            ->assertSee('toast-error', false)
            ->assertSee('role="alert"', false);
    }

    public function test_landing_shows_real_social_proof_counts_and_featured_vendors(): void
    {
        $customer = $this->makeUser('social-proof@example.test');
        $city = City::create(['name' => 'Bandung Kota Uji']);
        $category = VendorCategory::create(['name' => 'Katering Uji']);
        Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'venue_city_id' => $city->id,
        ]);
        VendorCatalog::create([
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Katering Berkah Uji',
            'status' => 'published',
            'is_featured' => true,
        ]);
        VendorCatalog::create([
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Vendor Draf Uji',
            'status' => 'draft',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Katering Berkah Uji', false)
            ->assertDontSee('Vendor Draf Uji', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('socialProof.launching', true)
                ->where('socialProof.couples', 1)
                ->where('socialProof.vendors', 1)
                ->where('socialProof.cities', 1)
                ->where('socialProof.citiesAvailable', fn (int $count): bool => $count >= 1)
                ->where('socialProof.vendorCategories.0', 'Katering Uji')
                ->where('socialProof.featuredVendors.0.name', 'Katering Berkah Uji')
                ->where('socialProof.featuredVendors.0.city', 'Bandung Kota Uji'));
    }

    public function test_admin_can_set_and_clear_the_landing_promotion_countdown(): void
    {
        $admin = $this->makeUser('promotion-admin@example.test', 'admin');
        $deadlineInput = now()->addDays(3)->format('Y-m-d\TH:i');
        $expectedDeadline = Carbon::createFromFormat(
            'Y-m-d\TH:i',
            $deadlineInput,
            config('app.timezone'),
        )->toIso8601String();

        $this->asUser($admin)->put('/admin/settings/promotion', [
            'promotion_ends_at' => $deadlineInput,
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Batas promo gratis berhasil diperbarui.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'promotion_ends_at',
            'value' => $expectedDeadline,
        ]);
        $this->get('/admin/settings')->assertSee('value="'.$deadlineInput.'"', false);

        $this->put('/admin/settings/promotion', [
            'promotion_ends_at' => '',
        ])->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('app_settings', [
            'key' => 'promotion_ends_at',
            'value' => '',
        ]);
    }

    public function test_admin_can_search_wedding_organizer_inquiries_from_the_new_menu(): void
    {
        $admin = $this->makeUser('organizer-leads-admin@example.test', 'admin');
        $now = now();
        DB::table('wedding_organizer_inquiries')->insert([
            [
                'id' => (string) Str::uuid(),
                'name' => 'Dewi',
                'brand_name' => 'Dewi Wedding Studio',
                'email' => 'dewi@example.test',
                'whatsapp' => '+6281234567890',
                'clients_per_month' => 4,
                'consented_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'name' => 'Rani',
                'brand_name' => 'Rani Planner',
                'email' => 'rani@example.test',
                'whatsapp' => '+6289876543210',
                'clients_per_month' => null,
                'consented_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->asUser($admin)->get('/admin/wedding-organizer-inquiries?q=Studio')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/WeddingOrganizerInquiries/Index')
                ->where('filters.q', 'Studio')
                ->has('inquiries', 1)
                ->where('inquiries.0.name', 'Dewi')
                ->where('inquiries.0.brandName', 'Dewi Wedding Studio')
                ->where('pagination.total', 1)
                ->where('urls.weddingOrganizerInquiries', route('admin.wedding-organizer-inquiries.index')));

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee(route('admin.wedding-organizer-inquiries.index'))
            ->assertSee('Prospek Wedding Organizer');
    }

    public function test_admin_can_configure_wedding_organizer_contacts(): void
    {
        $admin = $this->makeUser('organizer-admin@example.test', 'admin');

        $this->asUser($admin)->put('/admin/settings/wedding-organizer', [
            'organizer_contact_name' => 'Dewi',
            'organizer_contact_email' => 'halo@example.test',
            'organizer_whatsapp_number' => '',
            'organizer_notification_email' => 'team@example.test',
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Kontak Wedding Organizer berhasil diperbarui.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'organizer_contact_name',
            'value' => 'Dewi',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'organizer_contact_email',
            'value' => 'halo@example.test',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'organizer_whatsapp_number',
            'value' => '',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'organizer_notification_email',
            'value' => 'team@example.test',
        ]);

        $this->put('/admin/settings/wedding-organizer', [
            'organizer_contact_name' => '',
            'organizer_contact_email' => 'not-an-email',
            'organizer_whatsapp_number' => 'invalid',
            'organizer_notification_email' => '',
        ])->assertSessionHasErrors([
            'organizer_contact_name',
            'organizer_contact_email',
            'organizer_whatsapp_number',
        ]);
    }

    public function test_admin_can_configure_ad_pixels_and_requires_complete_google_conversion_settings(): void
    {
        $admin = $this->makeUser('pixel-admin@example.test', 'admin');
        $this->asUser($admin)->put('/admin/settings/ad-tracking', [
            'ad_tracking_enabled' => '1',
            'meta_pixel_id' => '123456789012345',
            'tiktok_pixel_id' => 'C1234567890123456789',
            'google_ads_conversion_id' => 'AW-123456789',
            'google_ads_conversion_label' => 'AbCdEfGhIjKlMnOp',
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Pengaturan pixel iklan berhasil disimpan.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'ad_tracking_enabled',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'meta_pixel_id',
            'value' => '123456789012345',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'tiktok_pixel_id',
            'value' => 'C1234567890123456789',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'google_ads_conversion_id',
            'value' => 'AW-123456789',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'google_ads_conversion_label',
            'value' => 'AbCdEfGhIjKlMnOp',
        ]);

        $this->put('/admin/settings/ad-tracking', [
            'ad_tracking_enabled' => '1',
            'meta_pixel_id' => 'not-a-pixel-id',
            'google_ads_conversion_id' => 'AW-123456789',
        ])->assertSessionHasErrors(['meta_pixel_id', 'google_ads_conversion_label']);

        $this->put('/admin/settings/ad-tracking', [
            'ad_tracking_enabled' => '1',
            'meta_pixel_id' => '',
            'tiktok_pixel_id' => '',
            'google_ads_conversion_id' => '',
            'google_ads_conversion_label' => '',
        ])->assertSessionHasErrors('ad_tracking_enabled');
    }

    public function test_ad_pixels_are_not_included_in_admin_pages_and_public_tracking_has_no_consent_banner(): void
    {
        $now = now();
        DB::table('app_settings')->insert([
            [
                'id' => (string) Str::uuid(),
                'key' => 'ad_tracking_enabled',
                'value' => '1',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => (string) Str::uuid(),
                'key' => 'meta_pixel_id',
                'value' => '123456789012345',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="ad-consent-banner"', false)
            ->assertSee('data-meta-pixel-id="123456789012345"', false)
            ->assertSee('js/ad-tracking.js', false)
            ->assertDontSee('connect.facebook.net', false)
            ->assertDontSee('analytics.tiktok.com', false)
            ->assertDontSee('googletagmanager.com/gtag/js', false);

        $admin = $this->makeUser('pixel-settings-admin@example.test', 'admin');
        $this->asUser($admin)->get('/admin/settings')
            ->assertOk()
            ->assertDontSee('id="ad-tracking-root"', false)
            ->assertDontSee('js/ad-tracking.js', false);
    }

    public function test_browser_login_sets_the_ad_conversion_event(): void
    {
        $user = $this->makeUser('pixel-login@example.test');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password-123',
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHas('ad_tracking_event', 'login');
    }

    public function test_admin_can_configure_adsense_and_requires_a_publisher_and_ad_slot(): void
    {
        $admin = $this->makeUser('adsense-admin@example.test', 'admin');
        $this->asUser($admin)->put('/admin/settings/adsense', [
            'adsense_enabled' => '1',
            'adsense_publisher_id' => 'ca-pub-1234567890123456',
            'adsense_landing_slot_id' => '1234567890',
            'adsense_dashboard_slot_id' => '0987654321',
        ])->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'Pengaturan Google AdSense berhasil disimpan.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'adsense_enabled',
            'value' => '1',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'adsense_publisher_id',
            'value' => 'ca-pub-1234567890123456',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'adsense_landing_slot_id',
            'value' => '1234567890',
        ]);
        $this->assertDatabaseHas('app_settings', [
            'key' => 'adsense_dashboard_slot_id',
            'value' => '0987654321',
        ]);

        $this->get('/admin/settings')
            ->assertOk()
            ->assertSee('ID slot landing page')
            ->assertDontSee('data-adsense-slot', false);

        $this->put('/admin/settings/adsense', [
            'adsense_enabled' => '1',
            'adsense_publisher_id' => 'invalid',
            'adsense_landing_slot_id' => '',
            'adsense_dashboard_slot_id' => '',
        ])->assertSessionHasErrors('adsense_publisher_id');

        $this->put('/admin/settings/adsense', [
            'adsense_enabled' => '1',
            'adsense_publisher_id' => 'ca-pub-1234567890123456',
            'adsense_landing_slot_id' => '',
            'adsense_dashboard_slot_id' => '',
        ])->assertSessionHasErrors('adsense_enabled');
    }

    public function test_adsense_units_are_only_rendered_at_the_configured_customer_placements(): void
    {
        $now = now();
        $values = [
            'adsense_enabled' => '1',
            'adsense_publisher_id' => 'ca-pub-1234567890123456',
            'adsense_landing_slot_id' => '1234567890',
            'adsense_dashboard_slot_id' => '0987654321',
        ];
        $rows = collect($values)->map(fn (string $value, string $key): array => [
            'id' => (string) Str::uuid(),
            'key' => $key,
            'value' => $value,
            'created_at' => $now,
            'updated_at' => $now,
        ])->all();
        DB::table('app_settings')->insert($rows);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="ad-consent-banner"', false)
            ->assertSee('data-adsense-enabled="true"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Landing/Index')
                ->where('adSense.enabled', true)
                ->where('adSense.publisherId', 'ca-pub-1234567890123456')
                ->where('adSense.landingSlotId', '1234567890'))
            ->assertDontSee('pagead2.googlesyndication.com', false);

        $customer = $this->makeUser('adsense-customer@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($customer)->get('/dashboard')
            ->assertOk()
            ->assertSee('data-adsense-enabled="true"', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->where('adsense.enabled', true)
                ->where('adsense.publisher_id', 'ca-pub-1234567890123456')
                ->where('adsense.slot_id', '0987654321'));

        $this->get('/budget')
            ->assertOk()
            ->assertDontSee('data-adsense-slot', false);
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('vendorTab', 'mine')
                ->where('myVendorsTotal', 1)
                ->where('myVendors.data.0.id', $vendorId)
                ->where('myVendors.data.0.name', 'Vendor manual'));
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('recommendationCity.name', 'Jakarta')
                ->where('recommendedVendorCount', 1)
                ->where('recommendedVendors.data.0.name', 'Catering Jakarta'));

        $this->get("/vendors?city_id={$bandung->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('recommendationCity.name', 'Bandung')
                ->where('recommendedVendorCount', 1)
                ->where('recommendedVendors.data.0.name', 'Catering Bandung'));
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
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Vendors/Index')
                ->where('recommendationCity.name', 'Bandung')
                ->where('recommendedVendors.data.0.name', 'Catering Bandung'));
    }

    public function test_admin_can_replace_and_remove_vendor_catalog_images(): void
    {
        config(['filesystems.vendor_image_disk' => 'r2_public']);
        Storage::fake('r2_public');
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
        Storage::disk('r2_public')->assertExists($originalImagePath);
        $this->get('/admin/master-data/vendors')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/MasterData/Vendors/Index')
                ->where('vendors.0.id', $vendor->id)
                ->where('vendors.0.image_url', $vendor->image_url));

        $this->put("/admin/master-data/vendors/{$vendor->id}", [
            'image' => UploadedFile::fake()->image('dekorasi-baru.jpg'),
        ])->assertRedirect(route('admin.master-data.index', 'vendors'));

        $replacementImagePath = $vendor->fresh()->image_path;
        $this->assertNotSame($originalImagePath, $replacementImagePath);
        Storage::disk('r2_public')->assertMissing($originalImagePath);
        Storage::disk('r2_public')->assertExists($replacementImagePath);

        $this->delete("/admin/master-data/vendors/{$vendor->id}")
            ->assertRedirect(route('admin.master-data.index', 'vendors'));

        $this->assertDatabaseMissing('vendor_catalog', ['id' => $vendor->id]);
        Storage::disk('r2_public')->assertMissing($replacementImagePath);
    }

    public function test_admin_can_disable_and_enable_ai_assistant(): void
    {
        $admin = $this->makeUser('ai-admin@example.test', 'admin');
        $customer = $this->makeUser('ai-customer@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Pengantin Pria',
            'bride_name' => 'Pengantin Wanita',
            'wedding_date' => now()->addMonths(6)->toDateString(),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->asUser($admin)
            ->put('/admin/settings/ai-assistant', ['ai_assistant_enabled' => '0'])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('status', 'AI Assistant berhasil dinonaktifkan.');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'ai_assistant_enabled',
            'value' => '0',
        ]);

        $this->asUser($customer)
            ->postJson('/api/v1/agent/preview', ['message' => 'Pembelian cincin sudah selesai'])
            ->assertStatus(503);

        $this->asUser($admin)
            ->put('/admin/settings/ai-assistant', ['ai_assistant_enabled' => '1'])
            ->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('app_settings', [
            'key' => 'ai_assistant_enabled',
            'value' => '1',
        ]);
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
