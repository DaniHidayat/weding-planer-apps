<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InvitationCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_page_gets_invitation_tab_status_and_keeps_guest_props(): void
    {
        [$user, $wedding] = $this->makeMember();

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Guests/Index')
                ->has('guests.data')
                ->where('invitationStatus', null)
                ->where('wedding.bride_name', $wedding->bride_name));
    }

    public function test_catalog_lists_all_seeded_templates_and_demo_page_renders(): void
    {
        $this->seed(InvitationTemplateSeeder::class);
        [$user, $wedding] = $this->makeMember();

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Index')
                ->where('mode', 'catalog')
                ->has('templates', 10)
                ->where('templates.0.slug', 'sage-minimalis')
                ->where('wedding.groom_name', $wedding->groom_name));

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/templates/sage-minimalis/demo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Demo')
                ->where('template.slug', 'sage-minimalis')
                ->where('hasInvitation', false)
                ->where('sample.couple.bride.nickname', 'Aisyah'));
    }

    public function test_store_creates_one_invitation_prefilled_from_wedding_and_prevents_duplicates(): void
    {
        $this->seed(InvitationTemplateSeeder::class);
        [$user, $wedding] = $this->makeMember('catalog-store@example.test');

        $payload = ['template_slug' => 'batik-kawung'];

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation', $payload)
            ->assertRedirect('/guests/invitation')
            ->assertSessionHas('status');

        $invitation = Invitation::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($wedding->id, $invitation->wedding_id);
        $this->assertSame('draft', $invitation->status->value);
        $this->assertMatchesRegularExpression('/^[a-z0-9-]{3,40}$/', $invitation->slug);
        $this->assertSame($wedding->groom_name, $invitation->content['couple']['groom']['nickname']);
        $this->assertSame($wedding->bride_name, $invitation->content['couple']['bride']['nickname']);
        $this->assertNotEmpty($invitation->content['events']);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation', $payload)
            ->assertRedirect('/guests/invitation');

        $this->assertSame(1, Invitation::withoutGlobalScopes()->count());

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Index')
                ->where('mode', 'dashboard')
                ->where('invitation.status', 'draft'));

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests')
            ->assertInertia(fn (Assert $page) => $page
                ->where('invitationStatus', 'draft'));
    }

    public function test_inactive_template_cannot_be_demoed_or_used(): void
    {
        $template = InvitationTemplate::factory()->create([
            'slug' => 'nonaktif-template',
            'is_active' => false,
        ]);
        [$user] = $this->makeMember('inactive-template@example.test');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/templates/'.$template->slug.'/demo')
            ->assertNotFound();

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation', ['template_slug' => $template->slug])
            ->assertSessionHasErrors('template_slug');
    }

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function makeMember(string $email = 'catalog@example.test'): array
    {
        $user = User::factory()->create(['email' => $email]);
        $wedding = Wedding::factory()->create([
            'owner_id' => $user->id,
            'groom_name' => 'Arif',
            'bride_name' => 'Dina',
            'wedding_date' => '2027-05-15',
        ]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        return [$user, $wedding];
    }
}
