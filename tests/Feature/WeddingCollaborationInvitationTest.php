<?php

namespace Tests\Feature;

use App\Models\OtpCode;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingInvitation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Mockery;
use Tests\TestCase;

class WeddingCollaborationInvitationTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_create_an_invitation_and_the_original_link_is_shown_only_once(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-invite@example.test');
        $session = $this->authSession();

        $response = $this->actingAs($owner)
            ->withSession($session)
            ->post(route('partner.invitations.store'));

        $response->assertRedirect(route('partner.index'))
            ->assertSessionHas('invitation_url')
            ->assertSessionHas('status');

        $url = session('invitation_url');
        $this->assertIsString($url);
        $token = basename((string) parse_url($url, PHP_URL_PATH));
        $this->assertGreaterThanOrEqual(40, strlen($token));

        $invitation = WeddingInvitation::query()->sole();
        $this->assertSame($wedding->id, $invitation->wedding_id);
        $this->assertSame($owner->id, $invitation->invited_by);
        $this->assertSame(hash('sha256', $token), $invitation->token_hash);
        $this->assertNotSame($token, $invitation->token_hash);
        $this->assertTrue($invitation->expires_at->between(
            now()->addDays(6)->addHours(23),
            now()->addDays(7)->addHour(),
        ));

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Account/Partner')
                ->where('activePage', 'partner')
                ->where('isOwner', true)
                ->where('canCreateInvitation', true)
                ->where('partner', null)
                ->where('newInvitationUrl', $url)
                ->has('invitations', 1)
                ->where('invitations.0.status', 'active'));

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('newInvitationUrl', null)
                ->has('invitations', 1));
    }

    public function test_creating_a_new_invitation_revokes_the_previous_active_link(): void
    {
        [$owner] = $this->makeWedding('owner-revoke-old@example.test');
        $session = $this->authSession();

        $first = $this->actingAs($owner)
            ->withSession($session)
            ->post(route('partner.invitations.store'));
        $firstUrl = session('invitation_url');
        $firstInvitation = WeddingInvitation::query()->sole();

        $second = $this->actingAs($owner)
            ->withSession($session)
            ->post(route('partner.invitations.store'));
        $secondUrl = session('invitation_url');
        $this->assertNotSame($firstUrl, $secondUrl);

        $firstInvitation->refresh();
        $this->assertNotNull($firstInvitation->revoked_at);

        $activeCount = WeddingInvitation::query()
            ->whereNull('accepted_at')
            ->whereNull('revoked_at')
            ->count();
        $this->assertSame(1, $activeCount);
    }

    public function test_invitation_link_has_no_ad_scripts_no_referrer_and_get_does_not_change_data(): void
    {
        [, $wedding] = $this->makeWedding('owner-page@example.test');
        [$invitation, $token] = $this->createInvitation($wedding);
        $before = $invitation->only(['accepted_at', 'accepted_by', 'revoked_at']);
        $count = WeddingInvitation::query()->count();

        $response = $this->get(route('invite.show', ['token' => $token]));

        $response->assertOk()
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertDontSee('js/ad-tracking.js', false)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Invite/Show')
                ->where('status', 'active')
                ->where('couple.groom_name', 'Naufal')
                ->where('couple.bride_name', 'Naura')
                ->where('inviterName', 'Owner')
                ->where('canAccept', false)
                ->missing('wedding')
                ->missing('wedding_date'));

        $invitation->refresh();
        $this->assertSame($before, $invitation->only(['accepted_at', 'accepted_by', 'revoked_at']));
        $this->assertSame($count, WeddingInvitation::query()->count());
    }

    public function test_invited_user_can_accept_and_becomes_partner(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-accept@example.test');
        $invited = $this->makeUser('invited-accept@example.test', 'Pasangan');
        [, $token] = $this->createInvitation($wedding);
        $session = $this->authSession();

        $this->get(route('invite.show', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('authenticated', false));

        $this->actingAs($invited)
            ->withSession($session)
            ->get(route('invite.show', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('authenticated', true)
                ->where('contactVerified', true)
                ->where('canAccept', true));

        $this->actingAs($invited)
            ->withSession($session)
            ->post(route('invite.accept', ['token' => $token]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $invited->id,
            'role' => 'partner',
        ]);
        $invitation = WeddingInvitation::query()->sole();
        $this->assertSame($invited->id, $invitation->accepted_by);
        $this->assertNotNull($invitation->accepted_at);
        $this->assertSame($wedding->id, $invited->fresh()->currentWedding()?->id);

        $this->actingAs($invited)
            ->withSession($session)
            ->get(route('dashboard'))
            ->assertOk();
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        [, $wedding] = $this->makeWedding('owner-expired@example.test');
        [$invitation, $token] = $this->createInvitation($wedding, now()->subMinute());
        $invited = $this->makeUser('invited-expired@example.test');
        $session = $this->authSession();

        $this->get(route('invite.show', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('status', 'expired')->where('canAccept', false));

        $this->actingAs($invited)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Undangan ini sudah kedaluwarsa. Minta pemilik rencana membuat tautan baru.');

        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $invited->id,
        ]);
        $this->assertNull($invitation->fresh()->accepted_at);
    }

    public function test_revoked_invitation_cannot_be_accepted(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-revoked@example.test');
        [$invitation, $token] = $this->createInvitation($wedding);
        $invited = $this->makeUser('invited-revoked@example.test');
        $session = $this->authSession();

        $this->actingAs($owner)
            ->withSession($session)
            ->delete(route('partner.invitations.destroy', ['invitation' => $invitation->id]))
            ->assertRedirect(route('partner.index'))
            ->assertSessionHas('status');

        $this->assertNotNull($invitation->fresh()->revoked_at);

        $this->get(route('invite.show', ['token' => $token]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('status', 'revoked')->where('canAccept', false));

        $this->actingAs($invited)
            ->withSession($session)
            ->post(route('invite.accept', ['token' => $token]))
            ->assertRedirect(route('invite.show', ['token' => $token]))
            ->assertSessionHasErrors('invitation');

        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $invited->id,
        ]);
    }

    public function test_invitation_cannot_be_used_twice(): void
    {
        [, $wedding] = $this->makeWedding('owner-twice@example.test');
        [, $token] = $this->createInvitation($wedding);
        $first = $this->makeUser('first-partner@example.test');
        $second = $this->makeUser('second-partner@example.test');
        $session = $this->authSession();

        $this->actingAs($first)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertOk()
            ->assertJsonPath('redirect', route('dashboard'));

        $this->actingAs($second)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Undangan ini sudah pernah digunakan.');

        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $first->id,
            'role' => 'partner',
        ]);
        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $second->id,
        ]);
    }

    public function test_invitation_is_rejected_when_wedding_already_has_a_partner(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-has-partner@example.test');
        [$invitation, $token] = $this->createInvitation($wedding);
        $existingPartner = $this->makeUser('existing-partner@example.test', 'Pasangan Lama');
        $existingPartner->weddings()->attach($wedding->id, ['role' => 'partner']);
        $newUser = $this->makeUser('new-partner@example.test');
        $session = $this->authSession();

        $this->actingAs($newUser)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertStatus(422)
            ->assertJsonPath('message', 'Rencana pernikahan ini sudah memiliki pasangan.');

        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $newUser->id,
        ]);
        $this->assertNull($invitation->fresh()->accepted_at);

        $this->actingAs($owner)
            ->withSession($session)
            ->postJson(route('partner.invitations.store'))
            ->assertStatus(422);

        $this->actingAs($owner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isOwner', true)
                ->where('canCreateInvitation', false)
                ->where('partner.name', 'Pasangan Lama'));
    }

    public function test_user_who_already_has_a_wedding_is_rejected_without_merging_or_deleting_data(): void
    {
        [, $targetWedding] = $this->makeWedding('owner-target@example.test');
        [$existingOwner, $existingWedding] = $this->makeWedding('already-married@example.test');
        [, $token] = $this->createInvitation($targetWedding);
        $session = $this->authSession();

        $this->actingAs($existingOwner)
            ->withSession($session)
            ->postJson(route('invite.accept', ['token' => $token]))
            ->assertStatus(422)
            ->assertJsonPath(
                'message',
                'Akun kamu sudah terhubung dengan rencana pernikahan lain. Fitur ini belum mendukung penggabungan akun atau data.',
            );

        $this->assertDatabaseHas('weddings', ['id' => $existingWedding->id]);
        $this->assertDatabaseHas('weddings', ['id' => $targetWedding->id]);
        $this->assertDatabaseMissing('wedding_members', [
            'wedding_id' => $targetWedding->id,
            'user_id' => $existingOwner->id,
        ]);
        $this->assertSame([$existingWedding->id], $existingOwner->weddings()->pluck('weddings.id')->all());
        $this->assertNull(WeddingInvitation::query()->sole()->accepted_at);
    }

    public function test_partner_cannot_create_or_revoke_invitations(): void
    {
        [$owner, $wedding] = $this->makeWedding('owner-partner-denied@example.test');
        $partner = $this->makeUser('partner-denied@example.test', 'Pasangan');
        $partner->weddings()->attach($wedding->id, ['role' => 'partner']);
        $invitation = WeddingInvitation::create([
            'wedding_id' => $wedding->id,
            'invited_by' => $owner->id,
            'token_hash' => WeddingInvitation::hashToken(Str::random(64)),
            'expires_at' => now()->addDays(7),
        ]);
        $session = $this->authSession();

        $this->actingAs($partner)
            ->withSession($session)
            ->post(route('partner.invitations.store'))
            ->assertForbidden();

        $this->actingAs($partner)
            ->withSession($session)
            ->delete(route('partner.invitations.destroy', ['invitation' => $invitation->id]))
            ->assertForbidden();

        $this->assertNull($invitation->fresh()->revoked_at);

        $this->actingAs($partner)
            ->withSession($session)
            ->get(route('partner.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('isOwner', false)
                ->where('canCreateInvitation', false)
                ->where('partner.name', 'Pasangan')
                ->has('invitations', 0));
    }

    public function test_guest_who_registers_and_verifies_email_returns_to_the_invitation(): void
    {
        [, $wedding] = $this->makeWedding('owner-register@example.test');
        [, $token] = $this->createInvitation($wedding);
        $inviteUrl = route('invite.show', ['token' => $token]);

        $this->get($inviteUrl)->assertOk();

        $this->post('/register', [
            'name' => 'Tamu Baru',
            'email' => 'new-guest@example.test',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'new-guest@example.test')->firstOrFail();
        $this->assertNull($user->email_verified_at);

        $verificationUrl = URL::signedRoute('verification.verify', [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($verificationUrl)->assertRedirect($inviteUrl);

        $this->assertNotNull($user->fresh()->email_verified_at);
        $user->refresh();

        $this->actingAs($user)
            ->withSession($this->authSession())
            ->post(route('invite.accept', ['token' => $token]))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('wedding_members', [
            'wedding_id' => $wedding->id,
            'user_id' => $user->id,
            'role' => 'partner',
        ]);
    }

    public function test_login_by_email_returns_guest_to_the_invitation(): void
    {
        [, $wedding] = $this->makeWedding('owner-login@example.test');
        [, $token] = $this->createInvitation($wedding);
        $inviteUrl = route('invite.show', ['token' => $token]);
        $user = $this->makeUser('returning-invite@example.test');

        $this->get($inviteUrl)->assertOk();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password-123',
        ])->assertRedirect($inviteUrl);
    }

    public function test_google_login_returns_guest_to_the_invitation(): void
    {
        [, $wedding] = $this->makeWedding('owner-google-invite@example.test');
        [, $token] = $this->createInvitation($wedding);
        $inviteUrl = route('invite.show', ['token' => $token]);

        $this->get($inviteUrl)->assertOk();

        Config::set('services.google.client_id', 'test-google-client-id');
        Config::set('services.google.client_secret', 'test-google-client-secret');
        Config::set('services.google.redirect', 'http://127.0.0.1:8000/auth/google/callback');

        $googleUser = Mockery::mock();
        $googleUser->shouldReceive('getEmail')->once()->andReturn('google-invite@example.test');
        $googleUser->shouldReceive('getId')->twice()->andReturn('google-invite-id');
        $googleUser->shouldReceive('getName')->andReturn('Google Invite');
        $driver = Mockery::mock();
        $driver->shouldReceive('user')->once()->andReturn($googleUser);
        Socialite::shouldReceive('driver')->once()->with('google')->andReturn($driver);

        $this->get('/auth/google/callback')->assertRedirect($inviteUrl);
    }

    public function test_otp_login_returns_guest_to_the_invitation(): void
    {
        [, $wedding] = $this->makeWedding('owner-otp-invite@example.test');
        [, $token] = $this->createInvitation($wedding);
        $inviteUrl = route('invite.show', ['token' => $token]);
        $phone = '+6281234567890';

        $this->get($inviteUrl)->assertOk();

        OtpCode::create([
            'phone' => $phone,
            'code_hash' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
        ]);

        $this->postJson('/auth/phone/verify', [
            'phone' => '081234567890',
            'code' => '123456',
        ])->assertOk()
            ->assertJsonPath('redirect_to', $inviteUrl);
    }

    private function makeUser(string $email, string $name = 'Pengguna'): User
    {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => 'password-123',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function makeWedding(string $email): array
    {
        $owner = $this->makeUser($email, 'Owner');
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

        return [$owner, $wedding];
    }

    /**
     * @return array{0: WeddingInvitation, 1: string}
     */
    private function createInvitation(Wedding $wedding, $expiresAt = null): array
    {
        $token = Str::random(64);
        $invitation = WeddingInvitation::create([
            'wedding_id' => $wedding->id,
            'invited_by' => $wedding->owner_id,
            'token_hash' => WeddingInvitation::hashToken($token),
            'expires_at' => $expiresAt ?? now()->addDays(7),
        ]);

        return [$invitation, $token];
    }

    private function authSession(): array
    {
        return ['auth_absolute_expires_at' => now()->addDay()->timestamp];
    }
}
