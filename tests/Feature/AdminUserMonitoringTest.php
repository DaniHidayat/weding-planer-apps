<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminUserMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_see_active_and_frequent_users(): void
    {
        $admin = $this->makeUser('admin-user-monitoring@example.test', 'admin');
        $activeUser = $this->makeUser('active-user@example.test');
        $oldUser = $this->makeUser('old-user@example.test');

        $now = now();
        DB::table('user_activity_daily')->insert([
            [
                'user_id' => $activeUser->id,
                'activity_date' => $now->copy()->subDay()->toDateString(),
                'hits' => 3,
                'first_seen_at' => $now->copy()->subDay(),
                'last_seen_at' => $now->copy()->subDay(),
                'last_ip' => null,
                'last_user_agent' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $activeUser->id,
                'activity_date' => $now->toDateString(),
                'hits' => 5,
                'first_seen_at' => $now->copy()->subMinutes(10),
                'last_seen_at' => $now->copy()->subMinutes(2),
                'last_ip' => '127.0.0.1',
                'last_user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'user_id' => $oldUser->id,
                'activity_date' => $now->copy()->subDays(40)->toDateString(),
                'hits' => 1,
                'first_seen_at' => $now->copy()->subDays(40),
                'last_seen_at' => $now->copy()->subDays(40),
                'last_ip' => null,
                'last_user_agent' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $this->asUser($admin)->get(route('admin.user-monitoring.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/UserMonitoring/Index')
                ->where('summary.active_now', 1)
                ->where('summary.online', 1)
                ->where('summary.active_today', 1)
                ->where('summary.active_7_days', 1)
                ->where('summary.total_customers', 2)
                ->where('activeUsers.0.name', 'Active User')
                ->where('activeUsers.0.status', 'online')
                ->has('activeUsers', 1)
                ->where('frequentUsers.0.name', 'Active User')
                ->where('frequentUsers.0.total_hits', 8)
                ->where('frequentUsers.0.active_days', 2)
                ->has('frequentUsers', 1));

        $this->asUser($admin)->get(route('admin.user-monitoring.index', ['period' => 'all']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('frequentUsers', 2)
                ->where('frequentUsers.1.name', 'Old User'));
    }

    public function test_admin_can_filter_monitoring_report_by_date(): void
    {
        $admin = $this->makeUser('date-admin@example.test', 'admin');
        $userA = $this->makeUser('user-a@example.test');
        $userB = $this->makeUser('user-b@example.test');
        $userC = $this->makeUser('user-c@example.test');
        $userD = $this->makeUser('user-d@example.test');

        $now = now();
        $reportDate = $now->copy()->subDays(10)->startOfDay();

        foreach ([$userA, $userB, $userC] as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'created_at' => $reportDate->copy()->subDays(20),
            ]);
        }
        DB::table('users')->where('id', $userD->id)->update([
            'created_at' => $reportDate->copy()->addDay(),
        ]);

        $activity = static function (User $user, Carbon $date, int $hits, Carbon $lastSeen) use ($now): array {
            return [
                'user_id' => $user->id,
                'activity_date' => $date->toDateString(),
                'hits' => $hits,
                'first_seen_at' => $lastSeen->copy()->subMinutes(5),
                'last_seen_at' => $lastSeen,
                'last_ip' => '127.0.0.1',
                'last_user_agent' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        };

        DB::table('user_activity_daily')->insert([
            $activity($userA, $now->copy()->startOfDay(), 2, $now->copy()->subMinutes(2)),
            $activity($userA, $reportDate, 4, $reportDate->copy()->setTime(10, 0)),
            $activity($userA, $reportDate->copy()->subDays(2), 3, $reportDate->copy()->subDays(2)->setTime(9, 0)),
            $activity($userB, $reportDate, 1, $reportDate->copy()->setTime(11, 0)),
            $activity($userC, $reportDate->copy()->subDays(8), 5, $reportDate->copy()->subDays(8)->setTime(12, 0)),
            $activity($userD, $reportDate->copy()->addDay(), 2, $reportDate->copy()->addDay()->setTime(12, 0)),
        ]);

        $this->asUser($admin)->get(route('admin.user-monitoring.index', ['date' => $reportDate->toDateString()]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/UserMonitoring/Index')
                ->where('reportDate.date', $reportDate->toDateString())
                ->where('reportDate.is_today', false)
                ->where('filters.date', $reportDate->toDateString())
                ->where('summary.active_now', 1)
                ->where('summary.online', 1)
                ->where('summary.active_today', 2)
                ->where('summary.active_7_days', 2)
                ->where('summary.total_customers', 3)
                ->has('activeUsers', 2)
                ->where('activeUsers.0.email', 'user-a@example.test')
                ->where('activeUsers.0.status_label', 'Aktif')
                ->where('activeUsers.0.today_hits', 4)
                ->where('activeUsers.1.email', 'user-b@example.test')
                ->where('activeUsers.1.today_hits', 1)
                ->has('frequentUsers', 3)
                ->where('frequentUsers.0.email', 'user-a@example.test')
                ->where('frequentUsers.0.total_hits', 7)
                ->where('frequentUsers.0.active_days', 2)
                ->where('frequentUsers.1.email', 'user-c@example.test')
                ->where('frequentUsers.1.total_hits', 5)
                ->where('frequentUsers.2.email', 'user-b@example.test')
                ->where('frequentUsers.2.total_hits', 1));

        $this->asUser($admin)->get(route('admin.user-monitoring.index', ['date' => '2099-01-01']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reportDate.is_today', true)
                ->where('reportDate.date', $now->toDateString()));

        $this->asUser($admin)->get(route('admin.user-monitoring.index', ['date' => 'bukan-tanggal']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('reportDate.is_today', true)
                ->where('reportDate.date', $now->toDateString()));
    }

    public function test_customer_activity_is_tracked_automatically(): void
    {
        $customer = $this->makeUser('tracked-user@example.test');

        $this->asUser($customer)->get(route('devices.index'))->assertOk();
        $this->asUser($customer)->get(route('devices.index'))->assertOk();

        $this->assertDatabaseHas('user_activity_daily', [
            'user_id' => $customer->id,
            'activity_date' => now()->toDateString(),
            'hits' => 2,
        ]);
    }

    public function test_customer_cannot_open_user_monitoring_page(): void
    {
        $customer = $this->makeUser('customer-user-monitoring@example.test');

        $this->asUser($customer)->get(route('admin.user-monitoring.index'))->assertForbidden();
    }

    private function makeUser(string $email, string $role = 'customer'): User
    {
        $user = User::query()->create([
            'name' => $email === 'active-user@example.test' ? 'Active User' : ($email === 'old-user@example.test' ? 'Old User' : 'Test User'),
            'email' => $email,
            'password' => 'password-123',
            'role' => $role,
            'must_change_password' => false,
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
