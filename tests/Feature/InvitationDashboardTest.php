<?php

namespace Tests\Feature;

use App\Enums\InvitationWishStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationDailyStat;
use App\Models\InvitationTemplate;
use App\Models\InvitationWish;
use App\Models\User;
use App\Models\Wedding;
use App\Services\InvitationPublisher;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvitationDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_link_status_stats_and_completeness(): void
    {
        $this->withoutVite();
        [$user, $invitation, $wedding] = $this->makeInvitation();

        $this->guest($wedding, 'Budi', 'attending', 2);
        $this->guest($wedding, 'Sari', null, 1);
        InvitationWish::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'status' => InvitationWishStatusEnum::Visible,
        ]);
        InvitationDailyStat::forceCreate([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'date' => now()->toDateString(),
            'views' => 7,
            'unique_views' => 4,
        ]);

        $this->actingAs($user)->get('/guests/invitation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Index')
                ->where('mode', 'dashboard')
                ->where('invitation.slug', 'dina-arif')
                ->where('invitation.public_url', url('/u/dina-arif'))
                ->where('stats.rsvp.attending', 1)
                ->where('stats.rsvp.pending', 1)
                ->where('stats.visits.total', 7)
                ->where('stats.wishes.visible', 1)
                ->where('shareSummary.total', 2)
                ->where('completeness.ready', true)
            );
    }

    public function test_stats_endpoint_returns_the_partial_payload(): void
    {
        $this->withoutVite();
        [$user, $invitation, $wedding] = $this->makeInvitation();
        $this->guest($wedding, 'Budi', 'attending');

        $this->actingAs($user)->get('/guests/invitation/stats')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Index')
                ->where('stats.rsvp.attending', 1)
                ->has('wishes')
            );
    }

    public function test_slug_can_be_changed_with_confirmation_and_is_guarded(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeInvitation();

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'dina-arif-baru',
        ])->assertRedirect();

        $this->assertSame('dina-arif-baru', $invitation->fresh()->slug);

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'admin',
        ])->assertSessionHasErrors('slug');

        $this->assertSame('dina-arif-baru', $invitation->fresh()->slug);

        $otherUser = User::factory()->create(['email' => 'other-slug@example.test']);
        $otherWedding = Wedding::factory()->create(['owner_id' => $otherUser->id]);
        $otherUser->weddings()->attach($otherWedding->id, ['role' => 'owner']);
        $otherInvitation = Invitation::forceCreate([
            'wedding_id' => $otherWedding->id,
            'template_id' => $invitation->template_id,
            'slug' => 'sudah-dipakai',
            'status' => 'draft',
            'content' => [],
            'section_config' => [],
            'settings' => [],
            'plan' => 'free',
        ]);

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'sudah-dipakai',
        ])->assertSessionHasErrors('slug');

        $this->assertSame('sudah-dipakai', $otherInvitation->fresh()->slug);
    }

    public function test_changing_slug_after_publish_requires_confirmation(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeInvitation();
        app(InvitationPublisher::class)->publish($invitation);
        $invitation->refresh();

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'dina-arif-pindah',
        ])->assertSessionHasErrors('slug');

        $this->assertSame('dina-arif', $invitation->fresh()->slug);

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'dina-arif-pindah',
            'confirm' => true,
        ])->assertRedirect();

        $this->assertSame('dina-arif-pindah', $invitation->fresh()->slug);
    }

    public function test_changing_slug_after_sending_requires_confirmation_even_while_unpublished(): void
    {
        $this->withoutVite();
        [$user, $invitation, $wedding] = $this->makeInvitation();
        $guest = $this->guest($wedding, 'Budi');
        $guest->forceFill(['invite_sent_at' => now()])->save();

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'dina-arif-pindah',
        ])->assertSessionHasErrors('slug');

        $this->assertSame('dina-arif', $invitation->fresh()->slug);

        $this->actingAs($user)->patch('/guests/invitation/slug', [
            'slug' => 'dina-arif-pindah',
            'confirm' => true,
        ])->assertRedirect();

        $this->assertSame('dina-arif-pindah', $invitation->fresh()->slug);
    }

    public function test_published_invitation_can_be_unpublished_from_dashboard(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeInvitation();
        app(InvitationPublisher::class)->publish($invitation);

        $this->actingAs($user)->post('/guests/invitation/unpublish')->assertRedirect();

        $this->assertSame('unpublished', $invitation->fresh()->status->value);
        $this->assertNotNull($invitation->fresh()->unpublished_at);
    }

    public function test_template_can_be_changed_without_losing_content(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeInvitation();
        $content = $invitation->content;
        $newTemplate = InvitationTemplate::query()->where('slug', '!=', 'sage-minimalis')->firstOrFail();

        $this->actingAs($user)->post('/guests/invitation/template', [
            'template_slug' => $newTemplate->slug,
        ])->assertRedirect();

        $invitation->refresh();

        $this->assertSame($newTemplate->id, $invitation->template_id);
        $this->assertEquals($content, $invitation->content);
    }

    public function test_share_page_builds_whatsapp_links_and_marks_guests_sent(): void
    {
        $this->withoutVite();
        [$user, , $wedding] = $this->makeInvitation();
        $guest = $this->guest($wedding, 'Budi', null, 2, '0812-3456-7890');

        $this->actingAs($user)->get('/guests/invitation/share')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Share')
                ->where('summary.total', 1)
                ->where('summary.unsent', 1)
                ->where('guests.data.0.name', 'Budi')
                ->where('guests.data.0.normalized_phone', '6281234567890')
                ->where('guests.data.0.wa_url', fn (string $url): bool => str_contains($url, 'wa.me/6281234567890'))
                ->where('guests.data.0.personal_url', url('/u/dina-arif/'.$guest->invite_token))
            );

        $this->actingAs($user)->post('/guests/'.$guest->id.'/invitation/mark-sent')
            ->assertRedirect();

        $this->assertNotNull($guest->fresh()->invite_sent_at);

        $this->actingAs($user)->get('/guests/invitation/share?status=unsent')
            ->assertInertia(fn (Assert $page) => $page->where('guests.total', 0));

        $this->actingAs($user)->get('/guests/invitation/share?status=sent')
            ->assertInertia(fn (Assert $page) => $page->where('guests.total', 1));
    }

    public function test_wishes_can_be_hidden_and_deleted(): void
    {
        $this->withoutVite();
        [$user, $invitation, $wedding] = $this->makeInvitation();
        $wish = InvitationWish::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'status' => InvitationWishStatusEnum::Visible,
        ]);

        $this->actingAs($user)->patch('/guests/invitation/wishes/'.$wish->id, [
            'action' => 'hide',
        ])->assertRedirect();

        $this->assertSame(InvitationWishStatusEnum::Hidden, $wish->fresh()->status);

        $this->actingAs($user)->delete('/guests/invitation/wishes/'.$wish->id)
            ->assertRedirect();

        $this->assertDatabaseMissing('invitation_wishes', ['id' => $wish->id]);
    }

    public function test_guests_page_shows_rsvp_status_and_supports_filtering(): void
    {
        $this->withoutVite();
        [$user, , $wedding] = $this->makeInvitation();
        $this->guest($wedding, 'Budi', 'attending', 2);
        $this->guest($wedding, 'Sari', 'not_attending', 1);
        $this->guest($wedding, 'Tono', null, 1);

        $this->actingAs($user)->get('/guests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('guests.data.0.rsvp_status_label', 'Hadir')
                ->where('guests.data.0.rsvp_pax', 2)
            );

        $this->actingAs($user)->get('/guests?rsvp=not_attending')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('guests.data', 1)
                ->where('guests.data.0.name', 'Sari')
            );
    }

    public function test_dashboard_is_isolated_between_weddings(): void
    {
        $this->withoutVite();
        [$user, $invitation, $wedding] = $this->makeInvitation();
        $guest = $this->guest($wedding, 'Tamu Rahasia');
        $wish = InvitationWish::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'status' => InvitationWishStatusEnum::Visible,
        ]);

        [$otherUser, $otherInvitation] = $this->makeInvitation('undangan-lain', 'other@example.test');

        $this->actingAs($otherUser)->get('/guests/invitation/share')
            ->assertOk()
            ->assertDontSee('Tamu Rahasia');

        $this->actingAs($otherUser)->post('/guests/'.$guest->id.'/invitation/mark-sent')
            ->assertNotFound();

        $this->actingAs($otherUser)->patch('/guests/invitation/wishes/'.$wish->id, [
            'action' => 'hide',
        ])->assertNotFound();

        $this->assertSame(InvitationWishStatusEnum::Visible, $wish->fresh()->status);
        $this->assertSame('undangan-lain', $otherInvitation->fresh()->slug);
        $this->assertNull($guest->fresh()->invite_sent_at);
    }

    public function test_publishing_from_the_dashboard_reports_incomplete_data(): void
    {
        $this->withoutVite();
        [$user, $invitation] = $this->makeInvitation();
        $content = $invitation->content;
        $content['events'] = [];
        $invitation->content = $content;
        $invitation->save();

        $this->actingAs($user)->post('/guests/invitation/publish')
            ->assertRedirect()
            ->assertSessionHas('status', fn (string $status): bool => str_contains($status, 'Tanggal dan lokasi acara'));

        $this->assertSame('published', $invitation->fresh()->status->value);
    }

    /**
     * @return array{0: User, 1: Invitation, 2: Wedding}
     */
    private function makeInvitation(string $slug = 'dina-arif', string $email = 'dina@example.test'): array
    {
        $this->seed(InvitationTemplateSeeder::class);
        $this->withSession([
            'auth_absolute_expires_at' => now()->addHour()->timestamp,
        ]);

        $user = User::factory()->create(['email' => $email]);
        $wedding = Wedding::factory()->create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2027-05-15',
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $template = InvitationTemplate::query()->where('slug', 'sage-minimalis')->firstOrFail();

        $invitation = Invitation::forceCreate([
            'wedding_id' => $wedding->id,
            'template_id' => $template->id,
            'slug' => $slug,
            'status' => 'draft',
            'content' => $this->content(),
            'theme_overrides' => [],
            'section_config' => $this->sections(),
            'settings' => ['show_branding' => true, 'noindex' => true],
            'plan' => 'free',
        ]);

        return [$user, $invitation, $wedding];
    }

    private function guest(
        Wedding $wedding,
        string $name,
        ?string $status = null,
        int $pax = 1,
        ?string $phone = null,
    ): Guest {
        return Guest::forceCreate([
            'wedding_id' => $wedding->id,
            'name' => $name,
            'side' => 'bride',
            'category' => 'family',
            'phone' => $phone,
            'pax' => $pax,
            'rsvp_status' => $status,
            'rsvp_pax' => $status === 'attending' ? $pax : null,
            'invite_token' => Str::random(32),
        ]);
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
                'map_url' => '',
                'note' => '',
                'show_countdown' => true,
            ]],
            'story' => [],
            'gallery_asset_ids' => [],
            'gift' => ['enabled' => false, 'accounts' => [], 'ewallets' => [], 'shipping_address' => ''],
            'livestream_url' => '',
            'closing' => ['text' => '', 'signature' => ''],
            'rsvp' => ['enabled' => true, 'deadline' => null, 'max_pax_public' => 5, 'ask_message' => true],
            'wishes' => ['enabled' => true, 'moderation' => 'after'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function sections(): array
    {
        return [
            ['key' => 'cover', 'visible' => true, 'locked' => true],
            ['key' => 'opening', 'visible' => true],
            ['key' => 'couple', 'visible' => true],
            ['key' => 'events', 'visible' => true],
            ['key' => 'countdown', 'visible' => true],
            ['key' => 'story', 'visible' => false],
            ['key' => 'gallery', 'visible' => false],
            ['key' => 'gift', 'visible' => false],
            ['key' => 'rsvp', 'visible' => true],
            ['key' => 'wishes', 'visible' => true],
            ['key' => 'closing', 'visible' => false],
        ];
    }
}
