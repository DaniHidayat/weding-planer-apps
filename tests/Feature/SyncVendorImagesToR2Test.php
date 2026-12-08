<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\VendorCatalog;
use App\Models\VendorCategory;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncVendorImagesToR2Test extends TestCase
{
    public function test_vendor_images_are_copied_and_verified_without_deleting_local_originals(): void
    {
        Storage::fake('public');
        Storage::fake('r2_public');
        Storage::disk('public')->put('vendor-catalog/example.jpg', 'image-content');
        $city = City::query()->create(['name' => 'Bandung']);
        $category = VendorCategory::query()->create(['name' => 'Dekorasi']);
        $vendor = VendorCatalog::query()->create([
            'city_id' => $city->id,
            'vendor_category_id' => $category->id,
            'name' => 'Vendor Demo',
            'image_path' => 'vendor-catalog/example.jpg',
        ]);

        config([
            'filesystems.disks.r2_public.key' => 'test-key',
            'filesystems.disks.r2_public.secret' => 'test-secret',
            'filesystems.disks.r2_public.bucket' => 'bws',
            'filesystems.disks.r2_public.endpoint' => 'https://account.r2.cloudflarestorage.com',
            'filesystems.disks.r2_public.url' => 'https://images.example.test',
            'filesystems.disks.r2_private.bucket' => 'bws-private',
        ]);

        $this->artisan('storage:sync-vendor-images-to-r2', ['--execute' => true])
            ->assertSuccessful()
            ->expectsOutputToContain('database paths were updated and local originals were retained.');

        Storage::disk('r2_public')->assertExists('public/vendors/example.jpg');
        Storage::disk('public')->assertExists('public/vendors/example.jpg');
        Storage::disk('public')->assertExists('vendor-catalog/example.jpg');
        $this->assertSame('public/vendors/example.jpg', $vendor->fresh()->image_path);
    }

    public function test_sync_is_a_dry_run_without_the_execute_option(): void
    {
        Storage::fake('public');
        Storage::fake('r2_public');
        Storage::disk('public')->put('vendor-catalog/example.jpg', 'image-content');

        $this->artisan('storage:sync-vendor-images-to-r2')
            ->assertSuccessful()
            ->expectsOutputToContain('no files were copied.');

        Storage::disk('r2_public')->assertMissing('vendor-catalog/example.jpg');
    }
}
