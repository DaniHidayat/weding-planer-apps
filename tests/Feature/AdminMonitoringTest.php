<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_monitor_each_couples_step_progress(): void
    {
        $admin = User::query()->create([
            'name' => 'Admin',
            'email' => 'admin-monitoring@example.test',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'must_change_password' => false,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->save();
        $owner = User::query()->create([
            'name' => 'Sari',
            'email' => 'sari@example.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        $owner->forceFill(['email_verified_at' => now()])->save();

        $weddingId = (string) Str::uuid();
        DB::table('weddings')->insert([
            'id' => $weddingId,
            'owner_id' => $owner->id,
            'groom_name' => 'Budi',
            'bride_name' => 'Sari',
            'wedding_date' => '2027-01-10',
            'total_budget' => 10000000,
            'savings_target' => 5000000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('timeline_tasks')->insert([
            [
                'id' => (string) Str::uuid(),
                'wedding_id' => $weddingId,
                'title' => 'Booking venue',
                'status' => 'done',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'wedding_id' => $weddingId,
                'title' => 'Pilih katering',
                'status' => 'todo',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        $budgetItemId = (string) Str::uuid();
        DB::table('budget_items')->insert([
            'id' => $budgetItemId,
            'wedding_id' => $weddingId,
            'event' => 'resepsi',
            'category' => 'Venue',
            'name' => 'Sewa gedung',
            'amount_due' => 10000000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('payments')->insert([
            'id' => (string) Str::uuid(),
            'budget_item_id' => $budgetItemId,
            'type' => 'dp',
            'amount' => 2500000,
            'paid_at' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('savings_entries')->insert([
            'id' => (string) Str::uuid(),
            'wedding_id' => $weddingId,
            'owner_side' => 'bride',
            'month' => now()->startOfMonth()->toDateString(),
            'amount' => 2500000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get(route('admin.monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Monitoring/Index')
                ->where('summary.total_couples', 1)
                ->where('couples.0.couple_name', 'Budi & Sari')
                ->where('couples.0.steps.0.key', 'timeline')
                ->where('couples.0.steps.0.percent', 50)
                ->where('couples.0.steps.1.key', 'budget')
                ->where('couples.0.steps.1.percent', 25)
                ->where('couples.0.steps.2.key', 'savings')
                ->where('couples.0.steps.2.percent', 50));
    }

    public function test_customer_cannot_open_monitoring_page(): void
    {
        $customer = User::query()->create([
            'name' => 'Customer',
            'email' => 'customer-monitoring@example.test',
            'password' => bcrypt('password'),
            'role' => 'customer',
        ]);
        $customer->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($customer)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get(route('admin.monitoring.index'))->assertForbidden();
    }
}
