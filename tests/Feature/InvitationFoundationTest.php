<?php

namespace Tests\Feature;

use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Policies\InvitationPolicy;
use App\Services\ContentSanitizer;
use App\Services\SlugService;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class InvitationFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_template_seeder_reads_manifest_and_palettes_pass_contrast(): void
    {
        $this->seed(InvitationTemplateSeeder::class);

        $this->assertSame(10, InvitationTemplate::query()->count());

        foreach (InvitationTemplate::query()->get() as $template) {
            $this->assertNotEmpty($template->manifest['palettes'] ?? [], $template->slug);

            foreach ($template->manifest['palettes'] as $palette) {
                $this->assertGreaterThanOrEqual(
                    7.0,
                    $this->contrastRatio($palette['text'], $palette['bg']),
                    "{$template->slug} / {$palette['name']}: teks vs bg",
                );
                $this->assertGreaterThanOrEqual(
                    4.5,
                    $this->contrastRatio($palette['muted'], $palette['bg']),
                    "{$template->slug} / {$palette['name']}: muted vs bg",
                );
                $this->assertGreaterThanOrEqual(
                    4.5,
                    $this->contrastRatio($palette['primary'], $palette['bg']),
                    "{$template->slug} / {$palette['name']}: primary vs bg",
                );
                $this->assertGreaterThanOrEqual(
                    4.5,
                    $this->contrastRatio($palette['onPrimary'], $palette['primary']),
                    "{$template->slug} / {$palette['name']}: onPrimary vs primary",
                );
            }
        }
    }

    public function test_wedding_global_scope_and_policy_block_cross_wedding_access(): void
    {
        [$userA, $weddingA] = $this->makeMember('owner-a@example.test');
        [$userB, $weddingB] = $this->makeMember('owner-b@example.test');

        $invitationA = Invitation::factory()->create(['wedding_id' => $weddingA->id, 'slug' => 'undangan-a']);
        $invitationB = Invitation::factory()->create(['wedding_id' => $weddingB->id, 'slug' => 'undangan-b']);

        $this->actingAs($userA);

        $visible = Invitation::query()->pluck('slug')->all();
        $this->assertContains('undangan-a', $visible);
        $this->assertNotContains('undangan-b', $visible);

        $policy = new InvitationPolicy;
        $this->assertTrue($policy->view($userA, $invitationA));
        $this->assertTrue($policy->update($userA, $invitationA));
        $this->assertFalse($policy->view($userA, $invitationB));
        $this->assertFalse($policy->update($userA, $invitationB));
    }

    public function test_slug_service_normalizes_rejects_reserved_and_avoids_collisions(): void
    {
        $service = new SlugService;

        $this->assertSame('aisyah-raka', $service->normalize('Aisyah & Raka!'));
        $this->assertFalse($service->isValid('admin'));
        $this->assertFalse($service->isValid('ab'));
        $this->assertFalse($service->isValid('Aisyah Raka'));
        $this->assertTrue($service->isValid('aisyah-raka'));

        $wedding = Wedding::factory()->create();
        Invitation::factory()->create(['wedding_id' => $wedding->id, 'slug' => 'aisyah-raka']);

        $generated = $service->generate('Aisyah & Raka');
        $this->assertNotSame('aisyah-raka', $generated);
        $this->assertStringStartsWith('aisyah-raka-', $generated);
        $this->assertTrue($service->isValid($generated));
    }

    public function test_content_sanitizer_strips_html_enforces_https_and_cleans_accounts(): void
    {
        $sanitizer = app(ContentSanitizer::class);

        $result = $sanitizer->sanitizeContent([
            'couple' => [
                'groom' => ['nickname' => '  <b>Raka</b> <script>x</script>  '],
            ],
            'events' => [
                ['title' => '<i>Akad</i>', 'map_url' => 'http://maps.example.test', 'address' => str_repeat('a', 400)],
            ],
            'gift' => [
                'accounts' => [
                    ['bank' => 'BCA', 'number' => '1234-5678 abc', 'holder' => 'Raka'],
                ],
            ],
        ]);

        $this->assertSame('Raka x', $result['couple']['groom']['nickname']);
        $this->assertSame('Akad', $result['events'][0]['title']);
        $this->assertSame('', $result['events'][0]['map_url']);
        $this->assertSame(300, mb_strlen($result['events'][0]['address']));
        $this->assertSame('1234-5678', $result['gift']['accounts'][0]['number']);
    }

    public function test_guest_token_backfill_is_safe_to_run_twice(): void
    {
        $wedding = Wedding::factory()->create();

        $guest = Guest::withoutGlobalScopes()->forceCreate([
            'wedding_id' => $wedding->id,
            'name' => 'Tamu Lama',
            'side' => 'bride',
            'category' => 'teman',
            'pax' => 1,
        ]);

        DB::table('guests')->where('id', $guest->id)->update(['invite_token' => null]);

        $this->artisan('invitations:backfill-guest-tokens')->assertSuccessful();

        $token = (string) DB::table('guests')->where('id', $guest->id)->value('invite_token');
        $this->assertSame(32, strlen($token));

        $this->artisan('invitations:backfill-guest-tokens')->assertSuccessful();

        $this->assertSame($token, (string) DB::table('guests')->where('id', $guest->id)->value('invite_token'));
    }

    /**
     * @return array{0: User, 1: Wedding}
     */
    private function makeMember(string $email): array
    {
        $user = User::factory()->create(['email' => $email]);
        $wedding = Wedding::factory()->create(['owner_id' => $user->id]);
        $user->weddings()->attach($wedding->id, ['role' => 'owner']);

        return [$user, $wedding];
    }

    private function contrastRatio(string $foreground, string $background): float
    {
        $lighter = max($this->relativeLuminance($foreground), $this->relativeLuminance($background));
        $darker = min($this->relativeLuminance($foreground), $this->relativeLuminance($background));

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    private function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        $channels = array_map(
            static fn (string $channel): float => (float) hexdec($channel) / 255,
            str_split($hex, 2),
        );

        $linear = array_map(
            static fn (float $value): float => $value <= 0.03928
                ? $value / 12.92
                : (($value + 0.055) / 1.055) ** 2.4,
            $channels,
        );

        return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
    }
}
