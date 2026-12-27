<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_notification_to_all_users_and_history_is_recorded(): void
    {
        $admin = $this->makeUser('admin-push@example.test', 'admin');
        $first = $this->makeUser('first-push@example.test');
        $second = $this->makeUser('second-push@example.test');

        $this->asUser($admin)->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Notifications/Index')
                ->has('customers', 2)
                ->has('history', 0)
                ->where('firebaseConfigured', false));

        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Halo semua',
            'body' => 'Jangan lupa lengkapi timeline.',
            'target_type' => 'all',
        ])->assertRedirect(route('admin.notifications.index'));

        $this->assertDatabaseHas('push_notifications', [
            'title' => 'Halo semua',
            'target_type' => 'all',
            'recipients_count' => 2,
            'sent_count' => 0,
            'sent_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('push_notification_recipients', ['user_id' => $first->id]);
        $this->assertDatabaseHas('push_notification_recipients', ['user_id' => $second->id]);

        $this->asUser($first)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Halo semua');
    }

    public function test_admin_can_target_specific_user_and_city(): void
    {
        $admin = $this->makeUser('admin-target@example.test', 'admin');
        $bandungUser = $this->makeUser('bandung@example.test');
        $jakartaUser = $this->makeUser('jakarta@example.test');

        $bandungId = (string) Str::uuid();
        $jakartaId = (string) Str::uuid();
        DB::table('cities')->insert([
            ['id' => $bandungId, 'name' => 'Bandung', 'created_at' => now(), 'updated_at' => now()],
            ['id' => $jakartaId, 'name' => 'Jakarta', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('weddings')->insert([
            [
                'id' => (string) Str::uuid(),
                'owner_id' => $bandungUser->id,
                'groom_name' => 'A',
                'bride_name' => 'B',
                'venue_city_id' => $bandungId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => (string) Str::uuid(),
                'owner_id' => $jakartaUser->id,
                'groom_name' => 'C',
                'bride_name' => 'D',
                'venue_city_id' => $jakartaId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Khusus Bandung',
            'body' => 'Info vendor Bandung.',
            'target_type' => 'city',
            'target_city_id' => $bandungId,
        ])->assertRedirect(route('admin.notifications.index'));

        $notificationId = DB::table('push_notifications')->where('title', 'Khusus Bandung')->value('id');
        $this->assertDatabaseHas('push_notification_recipients', [
            'notification_id' => $notificationId,
            'user_id' => $bandungUser->id,
        ]);
        $this->assertDatabaseMissing('push_notification_recipients', [
            'notification_id' => $notificationId,
            'user_id' => $jakartaUser->id,
        ]);

        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Khusus satu user',
            'body' => 'Pesan pribadi.',
            'target_type' => 'user',
            'target_user_id' => $jakartaUser->id,
        ])->assertRedirect(route('admin.notifications.index'));

        $this->asUser($jakartaUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('notifications.0.title', 'Khusus satu user');

        $this->asUser($bandungUser)->getJson(route('notifications.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
    }

    public function test_user_can_mark_notifications_read_and_register_firebase_token(): void
    {
        $admin = $this->makeUser('admin-read@example.test', 'admin');
        $customer = $this->makeUser('read-push@example.test');

        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Pesan 1',
            'body' => 'Isi 1',
            'target_type' => 'all',
        ]);
        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Pesan 2',
            'body' => 'Isi 2',
            'target_type' => 'all',
        ]);

        $notificationId = DB::table('push_notifications')->where('title', 'Pesan 1')->value('id');

        $this->asUser($customer)->postJson(route('notifications.read', $notificationId))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);
        $this->assertDatabaseHas('push_notification_recipients', [
            'notification_id' => $notificationId,
            'user_id' => $customer->id,
            // read_at checked below
        ]);
        $this->assertNotNull(DB::table('push_notification_recipients')
            ->where('notification_id', $notificationId)
            ->where('user_id', $customer->id)
            ->value('read_at'));

        $this->asUser($customer)->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        $this->asUser($customer)->postJson(route('notifications.firebase-token'), [
            'token' => 'fcm-token-abc',
            'device_label' => 'Chrome Windows',
        ])->assertOk();
        $this->asUser($customer)->postJson(route('notifications.firebase-token'), [
            'token' => 'fcm-token-abc',
            'device_label' => 'Chrome Windows Updated',
        ])->assertOk();

        $this->assertSame(1, DB::table('user_push_tokens')->where('user_id', $customer->id)->count());
        $this->assertDatabaseHas('user_push_tokens', [
            'user_id' => $customer->id,
            'token' => 'fcm-token-abc',
            'device_label' => 'Chrome Windows Updated',
        ]);
    }

    public function test_push_service_sends_to_registered_firebase_tokens_with_legacy_key(): void
    {
        Http::fake([
            'https://fcm.googleapis.com/fcm/send' => Http::response(['success' => 1], 200),
        ]);

        $admin = $this->makeUser('admin-fcm@example.test', 'admin');
        $customer = $this->makeUser('fcm-user@example.test');
        $this->asUser($customer)->postJson(route('notifications.firebase-token'), [
            'token' => 'fcm-token-xyz',
        ])->assertOk();

        DB::table('app_settings')->insert([
            'id' => (string) Str::uuid(),
            'key' => 'firebase_server_key',
            'value' => 'test-server-key',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->asUser($admin)->post(route('admin.notifications.send'), [
            'title' => 'Push nyata',
            'body' => 'Masuk ke perangkat.',
            'target_type' => 'all',
        ])->assertRedirect(route('admin.notifications.index'));

        $this->assertDatabaseHas('push_notifications', [
            'title' => 'Push nyata',
            'sent_count' => 1,
            'failed_count' => 0,
        ]);
        Http::assertSent(fn ($request) => $request->url() === 'https://fcm.googleapis.com/fcm/send'
            && $request['to'] === 'fcm-token-xyz'
            && $request->hasHeader('Authorization', 'key=test-server-key'));
    }

    public function test_admin_notifications_page_lists_customers_who_enabled_notifications(): void
    {
        $admin = $this->makeUser('admin-subscribers@example.test', 'admin');
        $subscriber = $this->makeUser('subscriber-push@example.test');
        $this->makeUser('not-subscribed-push@example.test');

        $this->asUser($subscriber)->postJson(route('notifications.firebase-token'), [
            'token' => 'fcm-token-phone',
            'device_label' => 'Chrome Android',
        ])->assertOk();
        $this->asUser($subscriber)->postJson(route('notifications.firebase-token'), [
            'token' => 'fcm-token-laptop',
            'device_label' => 'Safari iPhone',
        ])->assertOk();

        $this->asUser($admin)->get(route('admin.notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Notifications/Index')
                ->has('subscribers', 1)
                ->where('subscribers.0.id', $subscriber->id)
                ->where('subscribers.0.email', $subscriber->email)
                ->where('subscribers.0.devices_count', 2)
                ->where('subscribers.0.device_labels', ['Chrome Android', 'Safari iPhone'])
                ->where('notificationStats.allowed_users', 1)
                ->where('notificationStats.disallowed_users', 1)
                ->has('subscribers', 1));
    }

    public function test_admin_can_update_firebase_settings(): void
    {
        $admin = $this->makeUser('admin-settings-fb@example.test', 'admin');

        $this->asUser($admin)->put(route('admin.settings.firebase.update'), [
            'firebase_api_key' => 'api-key',
            'firebase_auth_domain' => 'demo.firebaseapp.com',
            'firebase_project_id' => 'demo',
            'firebase_messaging_sender_id' => '123',
            'firebase_app_id' => '1:123:web:abc',
            'firebase_vapid_key' => 'vapid',
            'firebase_server_key' => 'server-key',
            'firebase_service_account_json' => '',
        ])->assertRedirect(route('admin.settings'));

        $this->assertDatabaseHas('app_settings', ['key' => 'firebase_api_key', 'value' => 'api-key']);
        $this->assertDatabaseHas('app_settings', ['key' => 'firebase_server_key', 'value' => 'server-key']);

        $this->asUser($admin)->put(route('admin.settings.firebase.update'), [
            'firebase_service_account_json' => 'not-json',
        ])->assertSessionHasErrors('firebase_service_account_json');
    }

    public function test_customer_cannot_access_admin_notification_menu(): void
    {
        $customer = $this->makeUser('customer-push-admin@example.test');

        $this->asUser($customer)->get(route('admin.notifications.index'))->assertForbidden();
        $this->asUser($customer)->post(route('admin.notifications.send'), [
            'title' => 'x',
            'body' => 'y',
            'target_type' => 'all',
        ])->assertForbidden();
    }

    private function makeUser(string $email, string $role = 'customer'): User
    {
        $user = User::query()->create([
            'name' => 'Test User',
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
