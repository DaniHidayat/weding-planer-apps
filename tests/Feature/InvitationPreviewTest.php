<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvitationPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_the_preview(): void
    {
        $this->get('/guests/invitation/preview')->assertRedirect();
    }

    public function test_owner_sees_the_renderer_shell_with_their_invitation(): void
    {
        $this->withoutVite();
        [$user, , $invitation] = $this->makeInvitation('preview-owner@example.test');

        $response = $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/preview');

        $response->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertSee('id="invitation-app"', false)
            ->assertSee('id="invitation-data"', false)
            ->assertSee($invitation->slug)
            ->assertSee('sage-minimalis');
    }

    public function test_preview_requires_a_current_wedding(): void
    {
        $this->withoutVite();
        $user = User::factory()->create(['email' => 'preview-nowedding@example.test']);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/preview')->assertRedirect(route('onboarding'));
    }

    public function test_preview_uses_the_template_fonts_by_default(): void
    {
        $this->withoutVite();
        [$user] = $this->makeInvitation('preview-songket@example.test', 'songket-minang');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/preview')
            ->assertOk()
            ->assertSee('songket-minang')
            ->assertSee('Cinzel')
            ->assertSee('Nunito Sans');
    }

    public function test_catalog_demo_renders_the_shared_renderer_for_new_templates(): void
    {
        $this->withoutVite();
        $this->seed(InvitationTemplateSeeder::class);

        $user = User::factory()->create(['email' => 'preview-demo@example.test']);
        $wedding = Wedding::factory()->create(['owner_id' => $user->id]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $slugs = ['songket-minang', 'ulos-kontemporer', 'mega-mendung', 'bali-frangipani', 'pucuk-rebung', 'boho-terracotta', 'midnight-gold'];

        foreach ($slugs as $slug) {
            $this->actingAs($user)->withSession([
                'auth_absolute_expires_at' => now()->addDay()->timestamp,
            ])->get("/guests/invitation/templates/{$slug}/render")
                ->assertOk()
                ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
                ->assertSee($slug);
        }
    }

    /**
     * @return array{0: User, 1: Wedding, 2: Invitation}
     */
    private function makeInvitation(string $email, string $templateSlug = 'sage-minimalis'): array
    {
        $this->seed(InvitationTemplateSeeder::class);

        $user = User::factory()->create(['email' => $email]);
        $wedding = Wedding::factory()->create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2027-05-15',
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        $template = InvitationTemplate::query()->where('slug', $templateSlug)->firstOrFail();

        $invitation = Invitation::factory()->create([
            'wedding_id' => $wedding->id,
            'template_id' => $template->id,
            'slug' => 'dina-arif',
            'content' => [
                'language' => 'id',
                'religion' => 'islam',
                'couple' => [
                    'groom' => [
                        'nickname' => 'Arif', 'full_name' => 'Arif', 'child_order' => '', 'father' => '', 'mother' => '',
                        'father_deceased' => false, 'mother_deceased' => false, 'photo_asset_id' => null,
                    ],
                    'bride' => [
                        'nickname' => 'Dina', 'full_name' => 'Dina', 'child_order' => '', 'father' => '', 'mother' => '',
                        'father_deceased' => false, 'mother_deceased' => false, 'photo_asset_id' => null,
                    ],
                    'show_parents' => true,
                    'order' => 'bride_first',
                ],
                'opening' => ['greeting' => 'Assalamu alaikum', 'text' => '', 'quote' => ['text' => '', 'source' => '']],
                'events' => [[
                    'key' => 'resepsi', 'title' => 'Resepsi', 'date' => '2027-05-15', 'start_time' => '10:00',
                    'end_time' => '13:00', 'timezone' => 'Asia/Jakarta', 'venue' => 'Gedung', 'address' => '',
                    'map_url' => '', 'note' => '', 'show_countdown' => true,
                ]],
                'story' => [],
                'gallery_asset_ids' => [],
                'gift' => ['enabled' => false, 'accounts' => [], 'ewallets' => [], 'shipping_address' => ''],
                'livestream_url' => '',
                'closing' => ['text' => '', 'signature' => ''],
                'rsvp' => ['enabled' => true, 'deadline' => null, 'max_pax_public' => 5, 'ask_message' => true],
                'wishes' => ['enabled' => true, 'moderation' => 'after'],
            ],
            'section_config' => [
                ['key' => 'cover', 'visible' => true, 'locked' => true],
                ['key' => 'couple', 'visible' => true],
                ['key' => 'closing', 'visible' => true, 'locked' => true],
            ],
        ]);

        return [$user, $wedding, $invitation];
    }
}
