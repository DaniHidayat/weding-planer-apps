<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationAsset;
use App\Models\InvitationDailyStat;
use App\Models\InvitationRsvp;
use App\Models\InvitationTemplate;
use App\Models\InvitationWish;
use App\Models\User;
use App\Models\Wedding;
use App\Services\InvitationPublisher;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class InvitationPublicTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_page_renders_og_meta_and_only_the_snapshot(): void
    {
        $this->withoutVite();
        [$invitation] = $this->makePublished();

        $response = $this->get('/u/'.$invitation->slug);

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('og:title', false)
            ->assertSee('og:image', false)
            ->assertSee('twitter:card', false)
            ->assertSee('noindex, nofollow', false)
            ->assertSee('The Wedding of Dina & Arif')
            ->assertSee('id="invitation-data"', false)
            ->assertSee('Dina')
            ->assertDontSee('JSON.parse(', false);

        $invitation->update([
            'content' => array_replace_recursive($invitation->content, [
                'couple' => ['bride' => ['nickname' => 'Nama Draf Baru']],
            ]),
        ]);

        $this->get('/u/'.$invitation->slug)->assertDontSee('Nama Draf Baru');

        app(InvitationPublisher::class)->publish($invitation->refresh());

        $this->get('/u/'.$invitation->slug)->assertSee('Nama Draf Baru');
    }

    public function test_personal_link_shows_the_guest_name_and_marks_it_opened(): void
    {
        $this->withoutVite();
        [$invitation, $wedding] = $this->makePublished();
        $guest = $this->guest($wedding, 'Keluarga Budi');

        $this->get('/u/'.$invitation->slug.'/'.$guest->invite_token)
            ->assertOk()
            ->assertSee('Keluarga Budi');

        $this->assertNotNull($guest->fresh()->invite_opened_at);

        $this->get('/u/'.$invitation->slug.'/'.str_repeat('x', 32))
            ->assertOk()
            ->assertDontSee('Keluarga Budi');
    }

    public function test_query_name_is_sanitized_and_limited(): void
    {
        $this->withoutVite();
        [$invitation] = $this->makePublished();

        $long = '<b>'.str_repeat('Nama Panjang ', 10).'</b>';

        $this->get('/u/'.$invitation->slug.'?to='.urlencode($long))
            ->assertOk()
            ->assertSee('Nama Panjang')
            ->assertDontSee('<b>', false);
    }

    public function test_unavailable_and_suspended_pages_are_friendly(): void
    {
        $this->withoutVite();
        [, $invitation] = $this->makeDraft();

        $this->get('/u/'.$invitation->slug)
            ->assertOk()
            ->assertSee('Undangan belum tersedia');

        $this->get('/u/tidak-ada-undangan-ini')->assertNotFound();

        [$published] = $this->makePublished('dina-arif-suspend');
        app(InvitationPublisher::class)->suspend($published);

        $this->get('/u/'.$published->slug)
            ->assertOk()
            ->assertSee('Undangan tidak dapat diakses');

        app(InvitationPublisher::class)->publish($published->refresh());

        $this->get('/u/'.$published->slug)->assertOk();

        app(InvitationPublisher::class)->unpublish($published->refresh());

        $this->get('/u/'.$published->slug)
            ->assertOk()
            ->assertSee('Undangan belum tersedia');
    }

    public function test_personal_rsvp_is_clamped_and_updates_the_guest(): void
    {
        [$invitation, $wedding] = $this->makePublished();
        $guest = $this->guest($wedding, 'Keluarga Budi', 4);

        $this->postJson('/u/'.$invitation->slug.'/rsvp', [
            'invite_token' => $guest->invite_token,
            'name' => 'Nama Diabaikan',
            'status' => 'attending',
            'pax' => 99,
            'message' => 'Sampai jumpa!',
        ])->assertOk()->assertJsonPath('rsvp.pax', 4);

        $this->assertDatabaseCount('invitation_rsvps', 1);
        $guest->refresh();
        $this->assertSame('attending', $guest->rsvp_status);
        $this->assertSame(4, $guest->rsvp_pax);

        $this->postJson('/u/'.$invitation->slug.'/rsvp', [
            'invite_token' => $guest->invite_token,
            'status' => 'not_attending',
            'pax' => 4,
        ])->assertOk()->assertJsonPath('rsvp.pax', 0);

        $this->assertDatabaseCount('invitation_rsvps', 1);
        $this->assertSame('not_attending', $guest->fresh()->rsvp_status);
        $this->assertSame(0, $guest->fresh()->rsvp_pax);
    }

    public function test_public_rsvp_uses_the_public_limit_and_sanitizes_the_name(): void
    {
        [$invitation] = $this->makePublished();

        $this->postJson('/u/'.$invitation->slug.'/rsvp', [
            'name' => '<b>Budi</b> <script>alert(1)</script>',
            'status' => 'attending',
            'pax' => 50,
        ])->assertOk()->assertJsonPath('rsvp.pax', 5);

        $rsvp = InvitationRsvp::withoutGlobalScopes()->firstOrFail();
        $this->assertSame('Budi alert(1)', $rsvp->name);
        $this->assertNull($rsvp->guest_id);
    }

    public function test_rsvp_is_rejected_after_the_deadline(): void
    {
        [$invitation] = $this->makePublished('dina-arif-deadline', [
            'rsvp' => ['deadline' => now()->subDay()->toDateString()],
        ]);

        $this->postJson('/u/'.$invitation->slug.'/rsvp', [
            'name' => 'Budi',
            'status' => 'attending',
            'pax' => 1,
        ])->assertStatus(422);
    }

    public function test_wishes_respect_moderation_links_honeypot_and_pagination(): void
    {
        [$invitation] = $this->makePublished('dina-arif-wishes', [
            'wishes' => ['moderation' => 'before'],
        ]);

        $this->postJson('/u/'.$invitation->slug.'/wishes', [
            'name' => 'Budi',
            'message' => 'Selamat menempuh hidup baru.',
        ])->assertCreated()->assertJsonPath('pending', true);

        $this->getJson('/u/'.$invitation->slug.'/wishes')
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $invitation->update([
            'content' => array_replace_recursive($invitation->content, [
                'wishes' => ['moderation' => 'after'],
            ]),
        ]);
        app(InvitationPublisher::class)->publish($invitation->refresh());

        $this->postJson('/u/'.$invitation->slug.'/wishes', [
            'name' => 'Budi',
            'message' => 'Cek https://contoh.test',
        ])->assertStatus(422);

        $this->postJson('/u/'.$invitation->slug.'/wishes', [
            'name' => 'Budi',
            'message' => 'Halo',
            'website' => 'spam',
        ])->assertStatus(422);

        $this->postJson('/u/'.$invitation->slug.'/wishes', [
            'name' => 'Budi',
            'message' => 'Selamat menempuh hidup baru.',
        ])->assertCreated()->assertJsonPath('pending', false);

        InvitationWish::factory()->count(11)->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $invitation->wedding_id,
        ]);

        $this->getJson('/u/'.$invitation->slug.'/wishes')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 12);

        $this->getJson('/u/'.$invitation->slug.'/wishes?page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_wish_endpoint_is_rate_limited(): void
    {
        [$invitation] = $this->makePublished('dina-arif-throttle');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/u/'.$invitation->slug.'/wishes', [
                'name' => 'Budi '.$attempt,
                'message' => 'Ucapan nomor '.$attempt,
            ])->assertCreated();
        }

        $this->postJson('/u/'.$invitation->slug.'/wishes', [
            'name' => 'Budi 6',
            'message' => 'Ucapan nomor 6',
        ])->assertStatus(429);
    }

    public function test_calendar_file_contains_the_event_timezone(): void
    {
        [$invitation] = $this->makePublished('dina-arif-calendar', [
            'events' => [[
                'key' => 'akad',
                'title' => 'Akad Nikah',
                'date' => '2027-05-15',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'timezone' => 'Asia/Jayapura',
                'venue' => 'Masjid Al-Hikmah',
                'address' => 'Jl. Melati No. 12',
                'map_url' => '',
                'note' => '',
                'show_countdown' => true,
            ]],
        ]);

        $response = $this->get('/u/'.$invitation->slug.'/calendar/akad.ics');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertSee('TZID=Asia/Jayapura')
            ->assertSee('TZOFFSETTO:+0900')
            ->assertSee('DTSTART;TZID=Asia/Jayapura:20270515T090000');

        $this->get('/u/'.$invitation->slug.'/calendar/tidak-ada.ics')->assertNotFound();
    }

    public function test_daily_visits_are_counted_without_storing_raw_ip(): void
    {
        $this->withoutVite();
        [$invitation] = $this->makePublished();

        $this->get('/u/'.$invitation->slug)->assertOk();

        $stat = InvitationDailyStat::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->firstOrFail();

        $this->assertSame(1, $stat->views);
        $this->assertSame(1, $stat->unique_views);
        $this->assertFalse(Schema::hasColumn('invitation_daily_stats', 'ip'));
        $this->assertFalse(Schema::hasColumn('invitation_daily_stats', 'ip_address'));
    }

    public function test_report_endpoint_accepts_a_guest_report(): void
    {
        [$invitation] = $this->makePublished();

        $this->postJson('/u/'.$invitation->slug.'/report', [
            'reason' => 'Konten tidak sesuai.',
        ])->assertOk()->assertJsonStructure(['message']);
    }

    public function test_og_image_is_generated_at_the_whatsapp_ratio(): void
    {
        [$invitation] = $this->makePublished();

        $response = $this->get('/u/'.$invitation->slug.'/og.jpg');

        $response->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg');

        $image = imagecreatefromstring($response->streamedContent() ?: $response->getContent());

        $this->assertInstanceOf(\GdImage::class, $image);
        $this->assertSame(1200, imagesx($image));
        $this->assertSame(630, imagesy($image));
        imagedestroy($image);
    }

    public function test_publish_and_unpublish_manage_the_public_snapshot(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeDraft();
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $invitation->wedding_id,
        ]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation/publish')->assertRedirect();

        $this->assertSame('published', $invitation->fresh()->status->value);
        $this->assertNotNull($invitation->fresh()->published_snapshot);
        $this->assertSame($asset->id, $invitation->fresh()->published_snapshot['assets'][$asset->id]['id']);

        $this->get('/u/'.$invitation->slug)->assertSee('Dina');

        $invitation->update([
            'content' => array_replace_recursive($invitation->content, [
                'couple' => ['groom' => ['nickname' => 'Arif Baru']],
            ]),
        ]);

        $this->get('/u/'.$invitation->slug)->assertDontSee('Arif Baru');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation/publish')->assertRedirect();

        $this->get('/u/'.$invitation->slug)->assertSee('Arif Baru');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation/unpublish')->assertRedirect();

        $this->assertSame('unpublished', $invitation->fresh()->status->value);
        $this->get('/u/'.$invitation->slug)->assertSee('Undangan belum tersedia');
    }

    public function test_admin_can_suspend_a_public_invitation(): void
    {
        $this->withoutVite();
        [$invitation] = $this->makePublished();
        $admin = User::factory()->create([
            'email' => 'admin-invitation@example.test',
            'role' => 'admin',
            'must_change_password' => false,
        ]);

        $this->actingAs($admin)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/admin/invitations/'.$invitation->id.'/suspend')->assertRedirect();

        $this->assertSame('suspended', $invitation->fresh()->status->value);
        $this->get('/u/'.$invitation->slug)->assertSee('Undangan tidak dapat diakses');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: Invitation, 1: Wedding}
     */
    private function makePublished(string $slug = 'dina-arif', array $overrides = []): array
    {
        [$user, $invitation, $wedding] = $this->makeDraft($slug, $overrides);
        unset($user);

        app(InvitationPublisher::class)->publish($invitation);

        return [$invitation->refresh(), $wedding];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{0: User, 1: Invitation, 2: Wedding}
     */
    private function makeDraft(string $slug = 'dina-arif', array $overrides = []): array
    {
        $this->seed(InvitationTemplateSeeder::class);

        $user = User::factory()->create(['email' => $slug.'@example.test']);
        $wedding = Wedding::factory()->create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2027-05-15',
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $template = InvitationTemplate::query()->where('slug', 'sage-minimalis')->firstOrFail();

        $invitation = Invitation::factory()->create([
            'wedding_id' => $wedding->id,
            'template_id' => $template->id,
            'slug' => $slug,
            'content' => array_replace_recursive($this->content(), $overrides),
            'settings' => ['show_branding' => true, 'noindex' => true],
        ]);

        return [$user, $invitation, $wedding];
    }

    /**
     * @return array<string, mixed>
     */
    private function content(): array
    {
        $person = static fn (string $name): array => [
            'nickname' => $name,
            'full_name' => $name,
            'child_order' => '',
            'father' => '',
            'mother' => '',
            'father_deceased' => false,
            'mother_deceased' => false,
            'photo_asset_id' => null,
        ];

        return [
            'language' => 'id',
            'religion' => 'islam',
            'couple' => [
                'groom' => $person('Arif'),
                'bride' => $person('Dina'),
                'show_parents' => true,
                'order' => 'bride_first',
            ],
            'opening' => [
                'greeting' => 'Assalamu alaikum',
                'text' => '',
                'quote' => ['text' => '', 'source' => ''],
            ],
            'events' => [[
                'key' => 'akad',
                'title' => 'Akad Nikah',
                'date' => '2027-05-15',
                'start_time' => '09:00',
                'end_time' => '11:00',
                'timezone' => 'Asia/Jakarta',
                'venue' => 'Masjid Al-Hikmah',
                'address' => 'Jl. Melati No. 12',
                'map_url' => 'https://maps.example.test',
                'note' => '',
                'show_countdown' => true,
            ]],
            'story' => [],
            'gallery_asset_ids' => [],
            'gift' => ['enabled' => false, 'accounts' => [], 'ewallets' => [], 'shipping_address' => ''],
            'livestream_url' => '',
            'closing' => ['text' => '', 'signature' => ''],
            'rsvp' => ['enabled' => true, 'deadline' => '2027-05-01', 'max_pax_public' => 5, 'ask_message' => true],
            'wishes' => ['enabled' => true, 'moderation' => 'after'],
        ];
    }

    private function guest(Wedding $wedding, string $name, int $pax = 2): Guest
    {
        return Guest::forceCreate([
            'wedding_id' => $wedding->id,
            'name' => $name,
            'side' => 'bride',
            'category' => 'family',
            'phone' => null,
            'pax' => $pax,
        ]);
    }
}
