<?php

namespace Tests\Feature;

use App\Jobs\ProcessInvitationAsset;
use App\Models\Invitation;
use App\Models\InvitationAsset;
use App\Models\InvitationMusicTrack;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Models\Wedding;
use App\Services\InvitationPublisher;
use App\Support\InvitationAssets;
use Database\Seeders\InvitationTemplateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class InvitationWizardTest extends TestCase
{
    use RefreshDatabase;

    public function test_wizard_page_exposes_content_assets_and_presets(): void
    {
        [$user, $wedding, $invitation] = $this->makeInvitation('wizard-page@example.test');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/edit/couple')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Planner/Invitation/Wizard')
                ->where('step', 'couple')
                ->where('invitation.id', $invitation->id)
                ->where('wedding.groom_name', $wedding->groom_name)
                ->has('steps', 5)
                ->has('template.palettes')
                ->has('presets.greetings')
                ->where('presets.quotes.0.text', '')
                ->has('limits.widths'));

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->get('/guests/invitation/edit/unknown-step')
            ->assertNotFound();
    }

    public function test_content_autosave_merges_partial_payload_and_sanitizes_text(): void
    {
        [$user, , $invitation] = $this->makeInvitation('wizard-autosave@example.test');

        $originalEvents = $invitation->content['events'];

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->patchJson('/guests/invitation/content', [
            'content' => [
                'couple' => [
                    'groom' => [
                        'nickname' => '<b>Raka</b> <script>alert(1)</script>',
                    ],
                ],
            ],
        ])->assertOk()->assertJsonStructure(['saved_at']);

        $fresh = $invitation->fresh();

        $this->assertSame('Raka alert(1)', $fresh->content['couple']['groom']['nickname']);
        $this->assertSame('Dina', $fresh->content['couple']['bride']['nickname']);
        $this->assertEquals($originalEvents, $fresh->content['events']);
    }

    public function test_content_autosave_accepts_empty_optional_text_fields_and_keeps_strings(): void
    {
        [$user, , $invitation] = $this->makeInvitation('wizard-empty-fields@example.test');
        $content = $invitation->content;
        $content['opening']['text'] = '';
        $content['opening']['quote']['text'] = '';
        $content['opening']['quote']['source'] = '';
        $content['gift']['shipping_address'] = '';
        $content['closing']['text'] = '';
        $content['closing']['signature'] = '';
        $content['events'][0]['venue'] = '';
        $content['events'][0]['address'] = '';
        $content['events'][0]['note'] = '';

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->patchJson('/guests/invitation/content', [
            'content' => $content,
        ])->assertOk()->assertJsonStructure(['saved_at']);

        $content = $invitation->fresh()->content;

        $this->assertSame('', $content['opening']['text']);
        $this->assertSame('', $content['opening']['quote']['text']);
        $this->assertSame('', $content['gift']['shipping_address']);
        $this->assertSame('', $content['closing']['text']);
        $this->assertSame('', $content['events'][0]['venue']);
        $this->assertSame('', $content['events'][0]['address']);
        $this->assertSame('', $content['events'][0]['note']);
        $this->assertNull($content['rsvp']['deadline']);
        $this->assertNull($content['couple']['groom']['photo_asset_id']);
    }

    public function test_theme_autosave_persists_palette_and_sections(): void
    {
        [$user, , $invitation] = $this->makeInvitation('wizard-theme@example.test');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->patchJson('/guests/invitation/theme', [
            'theme_overrides' => [
                'palette' => 'Dusty Blue',
                'font_preset' => 'modern',
                'ornaments' => false,
                'animation' => 'off',
            ],
            'section_config' => [
                ['key' => 'cover', 'visible' => true, 'locked' => true],
                ['key' => 'story', 'visible' => true],
                ['key' => 'closing', 'visible' => true, 'locked' => true],
            ],
        ])->assertOk();

        $fresh = $invitation->fresh();

        $this->assertSame('Dusty Blue', $fresh->theme_overrides['palette']);
        $this->assertSame('off', $fresh->theme_overrides['animation']);
        $this->assertSame('story', $fresh->section_config[1]['key']);
    }

    public function test_music_catalog_and_upload_use_audio_only_and_publish_without_video(): void
    {
        Storage::fake('public');
        [$user, , $invitation] = $this->makeInvitation('wizard-music@example.test');
        $session = ['auth_absolute_expires_at' => now()->addDay()->timestamp];
        $track = InvitationMusicTrack::factory()->create([
            'title' => 'Instrumen akad',
            'artist' => 'Studio',
            'file_path' => 'music/instrumental.mp3',
        ]);
        Storage::disk('public')->put($track->file_path, 'audio data');

        $this->actingAs($user)->withSession($session)
            ->get('/guests/invitation/edit/appearance')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('musicTracks.0.id', $track->id)
                ->where('musicTracks.0.title', 'Instrumen akad'));

        $this->actingAs($user)->withSession($session)
            ->patchJson('/guests/invitation/music', [
                'music' => ['track_id' => $track->id],
            ])->assertOk()
            ->assertJsonPath('music.provider', 'audio')
            ->assertJsonPath('music.title', 'Instrumen akad');

        $this->actingAs($user)->withSession($session)->withHeader('Accept', 'application/json')
            ->post('/guests/invitation/music', [
                'file' => UploadedFile::fake()->create('lagu-pernikahan.mp3', 256, 'audio/mpeg'),
                'title' => 'Lagu pernikahan',
                'artist' => 'Penyanyi',
            ])->assertOk()
            ->assertJsonPath('music.provider', 'audio')
            ->assertJsonPath('music.title', 'Lagu pernikahan')
            ->assertJsonStructure(['music_config' => ['file_path']]);

        $uploadedPath = $invitation->fresh()->music['file_path'];
        Storage::disk('public')->assertExists($uploadedPath);

        $this->actingAs($user)->withSession($session)
            ->get('/guests/invitation/preview')
            ->assertOk()
            ->assertSee('"provider":"audio"', false);

        $this->actingAs($user)->withSession($session)->withHeader('Accept', 'application/json')
            ->post('/guests/invitation/music', [
                'file' => UploadedFile::fake()->create('bukan-audio.txt', 10, 'text/plain'),
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        app(InvitationPublisher::class)->publish($invitation->fresh());

        $this->assertSame('audio', $invitation->fresh()->published_snapshot['music']['provider']);
        $this->assertSame('Lagu pernikahan', $invitation->fresh()->published_snapshot['music']['title']);
        $this->get('/u/'.$invitation->fresh()->slug)
            ->assertOk()
            ->assertSee('"provider":"audio"', false)
            ->assertDontSee('youtube-nocookie.com');
    }

    public function test_upload_dispatches_processing_job_and_enforces_quota(): void
    {
        Queue::fake();

        [$user, $wedding, $invitation] = $this->makeInvitation('wizard-upload@example.test');

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation/assets', [
            'file' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
            'kind' => 'cover',
        ])->assertRedirect();

        $asset = InvitationAsset::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($invitation->id, $asset->invitation_id);
        $this->assertSame($wedding->id, $asset->wedding_id);
        $this->assertSame('processing', $asset->processing_status);
        $this->assertTrue(empty($asset->variants));
        Queue::assertPushed(ProcessInvitationAsset::class);

        InvitationAsset::withoutGlobalScopes()->whereKeyNot($asset->id)->delete();
        InvitationAsset::factory()->count(19)->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
        ]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->post('/guests/invitation/assets', [
            'file' => UploadedFile::fake()->image('extra.jpg', 800, 600),
            'kind' => 'gallery',
        ])->assertSessionHasErrors('file');
    }

    public function test_asset_update_sets_focal_point_and_alt_text(): void
    {
        [$user, $wedding, $invitation] = $this->makeInvitation('wizard-asset-update@example.test');
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'kind' => 'groom',
            'focal_x' => 0.5,
            'focal_y' => 0.5,
        ]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->patchJson("/guests/invitation/assets/{$asset->id}", [
            'focal_x' => 0.2,
            'focal_y' => 0.8,
            'alt_text' => 'Foto berdua',
        ])->assertOk()
            ->assertJsonPath('asset.alt_text', 'Foto berdua')
            ->assertJsonPath('asset.kind_label', 'Foto mempelai pria');

        $fresh = $asset->fresh();
        $this->assertEqualsWithDelta(0.2, $fresh->focal_x, 0.001);
        $this->assertEqualsWithDelta(0.8, $fresh->focal_y, 0.001);
        $this->assertSame('Foto berdua', $fresh->alt_text);
    }

    public function test_deleting_asset_preserves_variant_files_still_used_by_another_asset(): void
    {
        Storage::fake('public');

        [$user, $wedding, $invitation] = $this->makeInvitation('wizard-shared-asset@example.test');
        $sharedPath = "invitations/{$wedding->id}/{$invitation->id}/1600.webp";
        Storage::disk('public')->put($sharedPath, 'shared photo');
        $variants = ['1600' => $sharedPath];

        $first = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => $variants,
        ]);
        $second = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => $variants,
        ]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->deleteJson("/guests/invitation/assets/{$first->id}")
            ->assertOk()
            ->assertJson(['deleted' => true]);

        Storage::disk('public')->assertExists($sharedPath);
        $this->assertDatabaseHas('invitation_assets', ['id' => $second->id]);

        $this->actingAs($user)->withSession([
            'auth_absolute_expires_at' => now()->addDay()->timestamp,
        ])->deleteJson("/guests/invitation/assets/{$second->id}")
            ->assertOk()
            ->assertJson(['deleted' => true]);

        Storage::disk('public')->assertMissing($sharedPath);
    }

    public function test_processing_job_creates_webp_variants_and_removes_original(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [, $wedding, $invitation] = $this->makeInvitation('wizard-process@example.test');
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'processing',
        ]);

        $temp = tempnam(sys_get_temp_dir(), 'img-');
        $image = imagecreatetruecolor(1200, 800);
        imagejpeg($image, $temp, 90);
        imagedestroy($image);
        $binary = (string) file_get_contents($temp);
        @unlink($temp);

        Storage::disk('local')->put('originals/source.jpg', $binary);

        (new ProcessInvitationAsset($asset->id, 'originals/source.jpg'))->handle();

        $fresh = $asset->fresh();
        $this->assertNotEmpty($fresh->variants);
        $this->assertArrayHasKey('480', $fresh->variants);
        $this->assertArrayHasKey('960', $fresh->variants);
        $this->assertArrayHasKey('1600', $fresh->variants);
        $this->assertTrue(Storage::disk('public')->exists($fresh->variants['480']));
        $this->assertFalse(Storage::disk('local')->exists('originals/source.jpg'));
        $this->assertFalse(@exif_read_data(Storage::disk('public')->path($fresh->variants['480'])));
        $this->assertSame('ready', $fresh->processing_status);
    }

    public function test_each_asset_is_written_to_its_own_variant_directory(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [, $wedding, $invitation] = $this->makeInvitation('wizard-unique-asset-paths@example.test');
        $first = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'processing',
        ]);
        $second = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'processing',
        ]);

        $temp = tempnam(sys_get_temp_dir(), 'img-');
        $image = imagecreatetruecolor(1200, 800);
        imagefill($image, 0, 0, imagecolorallocate($image, 120, 80, 40));
        imagejpeg($image, $temp, 90);
        imagedestroy($image);
        $binary = (string) file_get_contents($temp);
        @unlink($temp);

        Storage::disk('local')->put('originals/first.jpg', $binary);
        Storage::disk('local')->put('originals/second.jpg', $binary);

        (new ProcessInvitationAsset($first->id, 'originals/first.jpg'))->handle();
        (new ProcessInvitationAsset($second->id, 'originals/second.jpg'))->handle();

        $firstPath = $first->fresh()->variants['480'];
        $secondPath = $second->fresh()->variants['480'];

        $this->assertNotSame($firstPath, $secondPath);
        $this->assertStringContainsString($first->id, $firstPath);
        $this->assertStringContainsString($second->id, $secondPath);
        $this->assertTrue(Storage::disk('public')->exists($firstPath));
        $this->assertTrue(Storage::disk('public')->exists($secondPath));
    }

    public function test_unprocessable_image_is_reported_as_failed_not_processing(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        [, $wedding, $invitation] = $this->makeInvitation('wizard-invalid-image@example.test');
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'processing',
        ]);
        Storage::disk('local')->put('originals/invalid.jpg', 'not an image');

        (new ProcessInvitationAsset($asset->id, 'originals/invalid.jpg'))->handle();

        $fresh = $asset->fresh();
        $presented = InvitationAssets::present($fresh);

        $this->assertSame('failed', $fresh->processing_status);
        $this->assertSame('failed', $presented['processing_status']);
        $this->assertFalse($presented['processing']);
        $this->assertFalse(Storage::disk('local')->exists('originals/invalid.jpg'));
    }

    public function test_legacy_asset_without_variants_stays_pollable_until_its_job_finishes(): void
    {
        [, $wedding, $invitation] = $this->makeInvitation('wizard-legacy-asset@example.test');
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'ready',
        ]);

        $presented = InvitationAssets::present($asset);

        $this->assertSame('processing', $presented['processing_status']);
        $this->assertTrue($presented['processing']);
    }

    public function test_terminal_queue_failure_marks_asset_failed_and_removes_partial_variants(): void
    {
        Storage::fake('public');

        [, $wedding, $invitation] = $this->makeInvitation('wizard-queue-failed@example.test');
        $asset = InvitationAsset::factory()->create([
            'invitation_id' => $invitation->id,
            'wedding_id' => $wedding->id,
            'variants' => [],
            'processing_status' => 'processing',
        ]);
        $partialPath = "invitations/{$wedding->id}/{$invitation->id}/assets/{$asset->id}/480.webp";
        Storage::disk('public')->put($partialPath, 'partial');

        (new ProcessInvitationAsset($asset->id, 'originals/source.jpg'))
            ->failed(new RuntimeException('Image processing failed.'));

        $fresh = $asset->fresh();
        $this->assertSame('failed', $fresh->processing_status);
        $this->assertFalse(Storage::disk('public')->exists($partialPath));
    }

    /**
     * @return array{0: User, 1: Wedding, 2: Invitation}
     */
    private function makeInvitation(string $email): array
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

        $template = InvitationTemplate::query()->where('slug', 'sage-minimalis')->firstOrFail();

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
