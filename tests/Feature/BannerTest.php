<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\City;
use App\Models\User;
use App\Models\Wedding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BannerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['filesystems.banner_image_disk' => 'public']);
        Storage::fake('public');
    }

    public function test_admin_banner_page_renders_with_banners_and_cities(): void
    {
        $admin = $this->makeUser('banner-admin@example.test', 'admin');
        City::query()->create(['name' => 'Bandung']);
        $this->createBanner(['title' => 'Promo Dekorasi']);

        $this->asUser($admin)->get('/admin/banners')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Banners/Index')
                ->has('banners', 1)
                ->where('banners.0.title', 'Promo Dekorasi')
                ->has('cities', 1)
                ->where('cities.0.name', 'Bandung')
                ->where('urls.banners', route('admin.banners.index'))
                ->where('urls.store', route('admin.banners.store')));
    }

    public function test_admin_can_create_update_and_delete_a_banner(): void
    {
        $admin = $this->makeUser('banner-crud@example.test', 'admin');
        $city = City::query()->create(['name' => 'Jakarta']);

        $this->asUser($admin)->post('/admin/banners', [
            'title' => 'Promo Venue',
            'advertiser_name' => 'Balai Puspa',
            'description' => 'Diskon paket venue untuk pengantin baru.',
            'image' => UploadedFile::fake()->image('banner.jpg', 1200, 500),
            'target_url' => 'https://example.test/promo',
            'sort_order' => 2,
            'starts_at' => now()->subDay()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'target_city_id' => $city->id,
            'is_active' => '1',
            'is_ad' => '1',
        ])->assertRedirect(route('admin.banners.index'));

        $banner = Banner::query()->where('title', 'Promo Venue')->firstOrFail();
        $this->assertSame('Balai Puspa', $banner->advertiser_name);
        $this->assertSame($city->id, $banner->target_city_id);
        $this->assertSame(2, $banner->sort_order);
        $this->assertTrue($banner->is_active);
        $this->assertTrue($banner->is_ad);
        $originalImagePath = $banner->image_path;
        Storage::disk('public')->assertExists($originalImagePath);

        // Update tanpa mengganti gambar: gambar lama tetap dipakai.
        $this->put("/admin/banners/{$banner->id}", [
            'title' => 'Promo Venue Diperpanjang',
            'advertiser_name' => '',
            'description' => 'Diskon diperpanjang minggu depan.',
            'target_url' => '',
            'sort_order' => 1,
            'target_city_id' => '',
            'is_active' => '0',
            'is_ad' => '0',
        ])->assertRedirect(route('admin.banners.index'));

        $banner->refresh();
        $this->assertSame('Promo Venue Diperpanjang', $banner->title);
        $this->assertNull($banner->advertiser_name);
        $this->assertNull($banner->target_url);
        $this->assertNull($banner->target_city_id);
        $this->assertFalse($banner->is_active);
        $this->assertFalse($banner->is_ad);
        $this->assertSame($originalImagePath, $banner->image_path);

        // Update dengan gambar baru: gambar lama dihapus dari penyimpanan.
        $this->put("/admin/banners/{$banner->id}", [
            'title' => 'Promo Venue Diperpanjang',
            'description' => 'Diskon diperpanjang minggu depan.',
            'image' => UploadedFile::fake()->image('banner-baru.jpg', 1200, 500),
            'sort_order' => 1,
            'is_active' => '1',
            'is_ad' => '1',
        ])->assertRedirect(route('admin.banners.index'));

        $replacementImagePath = $banner->fresh()->image_path;
        $this->assertNotSame($originalImagePath, $replacementImagePath);
        Storage::disk('public')->assertMissing($originalImagePath);
        Storage::disk('public')->assertExists($replacementImagePath);

        $this->delete("/admin/banners/{$banner->id}")
            ->assertRedirect(route('admin.banners.index'));

        $this->assertDatabaseMissing('banners', ['id' => $banner->id]);
        Storage::disk('public')->assertMissing($replacementImagePath);
    }

    public function test_banner_validation_rejects_incomplete_or_invalid_data(): void
    {
        $admin = $this->makeUser('banner-validation@example.test', 'admin');

        $this->asUser($admin)->post('/admin/banners', [
            'title' => '',
            'description' => '',
        ])->assertSessionHasErrors(['title', 'description', 'image', 'sort_order']);

        $this->post('/admin/banners', [
            'title' => 'Banner',
            'description' => 'Deskripsi banner.',
            'image' => UploadedFile::fake()->image('banner.jpg'),
            'sort_order' => 1,
            'target_url' => 'bukan-url',
            'starts_at' => '2026-12-20',
            'ends_at' => '2026-12-10',
        ])->assertSessionHasErrors(['target_url', 'ends_at']);

        $this->assertDatabaseCount('banners', 0);
    }

    public function test_dashboard_only_shows_live_banners_for_the_wedding_venue_city_in_sort_order(): void
    {
        $customer = $this->makeUser('banner-customer@example.test');
        $bandung = City::query()->create(['name' => 'Bandung']);
        $surabaya = City::query()->create(['name' => 'Surabaya']);
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(3)->toDateString(),
            'venue_city_id' => $bandung->id,
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->createBanner(['title' => 'Semua Kota Urutan 2', 'sort_order' => 2]);
        $this->createBanner(['title' => 'Bandung Urutan 1', 'sort_order' => 1, 'target_city_id' => $bandung->id, 'is_ad' => true]);
        $this->createBanner(['title' => 'Surabaya Lain', 'sort_order' => 0, 'target_city_id' => $surabaya->id]);
        $this->createBanner(['title' => 'Nonaktif', 'sort_order' => 0, 'is_active' => false]);
        $this->createBanner(['title' => 'Terjadwal', 'sort_order' => 0, 'starts_at' => now()->addWeek()->toDateString()]);
        $this->createBanner(['title' => 'Sudah Berakhir', 'sort_order' => 0, 'ends_at' => now()->subDay()->toDateString()]);

        $this->asUser($customer)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->has('banners', 2)
                ->where('banners.0.title', 'Bandung Urutan 1')
                ->where('banners.0.is_ad', true)
                ->has('banners.0.image_url')
                ->where('banners.1.title', 'Semua Kota Urutan 2'));
    }

    public function test_dashboard_hides_slider_data_when_no_banner_is_live(): void
    {
        $customer = $this->makeUser('banner-empty@example.test');
        $wedding = Wedding::query()->create([
            'owner_id' => $customer->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => now()->addMonths(3)->toDateString(),
        ]);
        $customer->weddings()->attach($wedding->id, ['role' => 'owner']);

        $this->createBanner(['title' => 'Nonaktif', 'is_active' => false]);

        $this->asUser($customer)->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Dashboard/Index')
                ->has('banners', 0));
    }

    public function test_impressions_and_clicks_are_tracked_only_for_ad_banners(): void
    {
        $customer = $this->makeUser('banner-tracker@example.test');
        $adBanner = $this->createBanner(['title' => 'Banner Iklan', 'is_ad' => true]);
        $regularBanner = $this->createBanner(['title' => 'Banner Biasa', 'is_ad' => false]);

        $this->asUser($customer)->post("/banners/{$adBanner->id}/impression")->assertNoContent();
        $this->post("/banners/{$adBanner->id}/impression")->assertNoContent();
        $this->post("/banners/{$adBanner->id}/click")->assertNoContent();

        $this->assertSame(2, $adBanner->fresh()->impressions);
        $this->assertSame(1, $adBanner->fresh()->clicks);

        $this->post("/banners/{$regularBanner->id}/impression")->assertNoContent();
        $this->post("/banners/{$regularBanner->id}/click")->assertNoContent();

        $this->assertSame(0, $regularBanner->fresh()->impressions);
        $this->assertSame(0, $regularBanner->fresh()->clicks);
    }

    public function test_guests_cannot_track_banner_events(): void
    {
        $banner = $this->createBanner(['title' => 'Banner Iklan', 'is_ad' => true]);

        $this->post("/banners/{$banner->id}/impression")->assertRedirect(route('login'));
        $this->assertSame(0, $banner->fresh()->impressions);
    }

    public function test_customers_cannot_manage_banners(): void
    {
        $customer = $this->makeUser('banner-customer-denied@example.test');
        $banner = $this->createBanner(['title' => 'Banner Iklan']);

        $this->asUser($customer)->get('/admin/banners')->assertForbidden();
        $this->delete("/admin/banners/{$banner->id}")->assertForbidden();
        $this->assertDatabaseHas('banners', ['id' => $banner->id]);
    }

    private function createBanner(array $overrides = []): Banner
    {
        $imagePath = 'banners/'.uniqid('banner-', true).'.jpg';
        Storage::disk('public')->put($imagePath, 'fake-image');
        $banner = Banner::query()->create([
            'title' => 'Banner',
            'description' => 'Deskripsi banner.',
            'image_path' => $imagePath,
            'sort_order' => 1,
            'is_active' => true,
            'is_ad' => false,
        ]);

        if ($overrides !== []) {
            $banner->update($overrides);
        }

        return $banner->fresh();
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
