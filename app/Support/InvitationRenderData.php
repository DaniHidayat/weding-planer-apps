<?php

namespace App\Support;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Services\InvitationMusicResolver;
use Illuminate\Support\Carbon;

class InvitationRenderData
{
    public function __construct(private readonly InvitationMusicResolver $musicResolver) {}

    /**
     * @return array<string, mixed>
     */
    public function forDraft(Invitation $invitation): array
    {
        $template = $invitation->template;
        abort_unless($template instanceof InvitationTemplate, 404);

        $manifest = $template->manifest ?? [];
        $overrides = $invitation->theme_overrides ?? [];
        $palettes = $manifest['palettes'] ?? [];
        $paletteName = $overrides['palette'] ?? $manifest['default_palette'] ?? null;
        $palette = collect($palettes)->firstWhere('name', $paletteName) ?? ($palettes[0] ?? null);

        if (is_array($palette) && isset($overrides['custom']['primary'])) {
            $palette['primary'] = $overrides['custom']['primary'];
        }

        $content = $invitation->content ?? [];
        $sections = $this->sections($invitation->section_config);
        $assets = $invitation->assets()
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn ($asset): array => [$asset->id => InvitationAssets::present($asset)])
            ->all();

        $couple = $content['couple'] ?? [];
        $bride = $couple['bride']['nickname'] ?? '';
        $groom = $couple['groom']['nickname'] ?? '';

        return [
            'mode' => 'preview',
            'slug' => $invitation->slug,
            'template' => [
                'slug' => $template->slug,
                'name' => $template->name,
                'tagline' => $template->tagline,
                'palettes' => $palettes,
                'default_palette' => $manifest['default_palette'] ?? null,
            ],
            'palette' => $palette,
            'theme' => [
                'palette' => $palette['name'] ?? null,
                'font_preset' => $overrides['font_preset'] ?? 'template',
                'fonts' => $this->fontPreset($overrides['font_preset'] ?? 'template', $manifest['fonts'] ?? []),
                'ornaments' => (bool) ($overrides['ornaments'] ?? true),
                'animation' => $overrides['animation'] ?? 'reduced',
                'custom' => $overrides['custom'] ?? [],
            ],
            'content' => $content,
            'sections' => $sections,
            'assets' => $assets,
            'music' => $this->musicResolver->resolve($invitation),
            'branding' => [
                'show' => (bool) ($invitation->settings['show_branding'] ?? true),
            ],
            'meta' => [
                'title' => trim($bride.' & '.$groom) !== '&' ? "The Wedding of {$bride} & {$groom}" : 'Undangan Digital',
                'description' => $this->eventDescription($content),
                'guest_name' => null,
            ],
        ];
    }

    /**
     * Build the payload for a guest-facing published invitation. Only data
     * captured in the published snapshot is used for invitation content.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $guest
     * @param  array<string, string|null>  $endpoints
     * @param  array<string, mixed>|null  $rsvp
     * @return array<string, mixed>
     */
    public function forPublic(
        array $snapshot,
        string $slug,
        array $guest,
        array $endpoints,
        ?array $rsvp = null,
    ): array {
        $template = $snapshot['template'] ?? [];
        $manifest = $template['manifest'] ?? [];
        $overrides = $snapshot['theme_overrides'] ?? [];
        $palettes = $manifest['palettes'] ?? [];
        $paletteName = $overrides['palette'] ?? $manifest['default_palette'] ?? null;
        $palette = collect($palettes)->firstWhere('name', $paletteName) ?? ($palettes[0] ?? null);

        if (is_array($palette) && isset($overrides['custom']['primary'])) {
            $palette['primary'] = $overrides['custom']['primary'];
        }

        $content = $snapshot['content'] ?? [];
        $settings = $snapshot['settings'] ?? [];
        $assets = collect($snapshot['assets'] ?? [])
            ->mapWithKeys(fn (array $asset, string $id): array => [$id => InvitationAssets::presentSnapshot($asset)])
            ->all();
        $bride = $content['couple']['bride']['nickname'] ?? '';
        $groom = $content['couple']['groom']['nickname'] ?? '';

        return [
            'mode' => 'public',
            'slug' => $slug,
            'template' => [
                'slug' => $template['slug'] ?? null,
                'name' => $template['name'] ?? null,
                'tagline' => $template['tagline'] ?? null,
                'palettes' => $palettes,
                'default_palette' => $manifest['default_palette'] ?? null,
            ],
            'palette' => $palette,
            'theme' => [
                'palette' => $palette['name'] ?? null,
                'font_preset' => $overrides['font_preset'] ?? 'template',
                'fonts' => $this->fontPreset($overrides['font_preset'] ?? 'template', $manifest['fonts'] ?? []),
                'ornaments' => (bool) ($overrides['ornaments'] ?? true),
                'animation' => $overrides['animation'] ?? 'reduced',
                'custom' => $overrides['custom'] ?? [],
            ],
            'content' => $content,
            'sections' => $this->sections($snapshot['section_config'] ?? null),
            'assets' => $assets,
            'music' => $snapshot['music'] ?? null,
            'branding' => [
                'show' => (bool) ($settings['show_branding'] ?? true),
            ],
            'meta' => [
                'title' => trim($bride.' & '.$groom) !== '&' ? "The Wedding of {$bride} & {$groom}" : 'Undangan Digital',
                'description' => $this->eventDescription($content),
                'guest_name' => $guest['name'] ?? 'Tamu Undangan',
            ],
            'guest' => $guest + ['rsvp' => $rsvp],
            'endpoints' => $endpoints,
        ];
    }

    /**
     * Sample payload for the catalog demo. Mirrors the public renderer shape
     * without touching the database.
     *
     * @return array<string, mixed>
     */
    public function forSample(InvitationTemplate $template): array
    {
        $manifest = $template->manifest ?? [];
        $palettes = $manifest['palettes'] ?? [];
        $paletteName = $manifest['default_palette'] ?? null;
        $palette = collect($palettes)->firstWhere('name', $paletteName) ?? ($palettes[0] ?? null);
        $fonts = $this->fontPreset('template', $manifest['fonts'] ?? []);

        return [
            'mode' => 'demo',
            'slug' => 'demo',
            'template' => [
                'slug' => $template->slug,
                'name' => $template->name,
                'tagline' => $template->tagline,
                'palettes' => $palettes,
                'default_palette' => $manifest['default_palette'] ?? null,
            ],
            'palette' => $palette,
            'theme' => [
                'palette' => $palette['name'] ?? null,
                'font_preset' => 'template',
                'fonts' => $fonts,
                'ornaments' => true,
                'animation' => 'reduced',
                'custom' => [],
            ],
            'content' => $this->sampleContent(),
            'sections' => collect($this->sections(null))
                ->map(fn (array $section): array => ['visible' => true] + $section)
                ->all(),
            'assets' => [],
            'music' => null,
            'branding' => ['show' => true],
            'meta' => [
                'title' => "Pratinjau {$template->name}",
                'description' => $template->tagline ?? 'Pratinjau template undangan digital.',
                'guest_name' => 'Tamu Undangan',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function sampleContent(): array
    {
        $person = static fn (string $nickname, string $fullName, string $father, string $mother): array => [
            'nickname' => $nickname,
            'full_name' => $fullName,
            'child_order' => 'Putri pertama',
            'father' => $father,
            'mother' => $mother,
            'father_deceased' => false,
            'mother_deceased' => false,
            'photo_asset_id' => null,
        ];

        return [
            'language' => 'id',
            'religion' => 'islam',
            'couple' => [
                'groom' => $person('Raka', 'Raka Pratama, S.T.', 'Bapak Hendra Pratama', 'Ibu Sri Wahyuni'),
                'bride' => $person('Aisyah', 'Aisyah Nur Fadhilah, S.Pd.', 'Bapak Ahmad Fauzi', 'Ibu Siti Aminah'),
                'show_parents' => true,
                'order' => 'bride_first',
            ],
            'opening' => [
                'greeting' => "Assalamu'alaikum Warahmatullahi Wabarakatuh",
                'text' => 'Dengan memohon rahmat dan ridha Allah SWT, kami mengundang Anda untuk berbagi kebahagiaan di hari pernikahan kami.',
                'quote' => ['text' => '', 'source' => 'QS. Ar-Rum: 21'],
            ],
            'events' => [
                [
                    'key' => 'akad', 'title' => 'Akad Nikah', 'date' => '2027-05-15', 'start_time' => '08:00',
                    'end_time' => '10:00', 'timezone' => 'Asia/Jakarta', 'venue' => 'Masjid Al-Hikmah',
                    'address' => 'Jl. Melati No. 12, Jakarta Selatan', 'map_url' => '', 'note' => '',
                    'show_countdown' => true,
                ],
                [
                    'key' => 'resepsi', 'title' => 'Resepsi', 'date' => '2027-05-15', 'start_time' => '11:00',
                    'end_time' => '14:00', 'timezone' => 'Asia/Jakarta', 'venue' => 'Gedung Serba Guna',
                    'address' => 'Jl. Melati No. 20, Jakarta Selatan', 'map_url' => '', 'note' => 'Dress code: earth tone',
                    'show_countdown' => false,
                ],
            ],
            'story' => [
                ['date_label' => '2019', 'title' => 'Pertama bertemu', 'text' => 'Kami dipertemukan di sebuah acara kampus.', 'photo_asset_id' => null],
                ['date_label' => '2026', 'title' => 'Lamaran', 'text' => 'Dengan doa dan restu keluarga, kami melangkah ke jenjang berikutnya.', 'photo_asset_id' => null],
            ],
            'gallery_asset_ids' => [],
            'gift' => [
                'enabled' => true,
                'accounts' => [['bank' => 'Bank Mandiri', 'number' => '1234567890', 'holder' => 'Aisyah Nur Fadhilah']],
                'ewallets' => [['name' => 'GoPay', 'number' => '081234567890', 'holder' => 'Raka Pratama']],
                'shipping_address' => 'Jl. Melati No. 12, Jakarta Selatan',
            ],
            'livestream_url' => '',
            'closing' => [
                'text' => 'Merupakan suatu kehormatan dan kebahagiaan bagi kami apabila Anda berkenan hadir dan memberikan doa restu.',
                'signature' => 'Aisyah & Raka',
            ],
            'rsvp' => ['enabled' => true, 'deadline' => '2027-05-01', 'max_pax_public' => 5, 'ask_message' => true],
            'wishes' => ['enabled' => true, 'moderation' => 'after'],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $sections
     * @return array<int, array<string, mixed>>
     */
    private function sections(?array $sections): array
    {
        if (! is_array($sections) || $sections === []) {
            return [
                ['key' => 'cover', 'visible' => true, 'locked' => true],
                ['key' => 'opening', 'visible' => true],
                ['key' => 'couple', 'visible' => true],
                ['key' => 'events', 'visible' => true],
                ['key' => 'countdown', 'visible' => true],
                ['key' => 'story', 'visible' => true],
                ['key' => 'gallery', 'visible' => true],
                ['key' => 'gift', 'visible' => true],
                ['key' => 'rsvp', 'visible' => true],
                ['key' => 'wishes', 'visible' => true],
                ['key' => 'closing', 'visible' => true, 'locked' => true],
            ];
        }

        return array_values($sections);
    }

    /**
     * @param  array<string, string>  $manifestFonts
     * @return array<string, string>
     */
    private function fontPreset(string $preset, array $manifestFonts): array
    {
        if ($preset === 'template') {
            return [
                'heading' => $manifestFonts['heading'] ?? 'Cormorant Garamond',
                'script' => $manifestFonts['script'] ?? 'Pinyon Script',
                'body' => $manifestFonts['body'] ?? 'Jost',
            ];
        }

        $presets = [
            'classic' => ['heading' => 'Cormorant Garamond', 'script' => 'Pinyon Script', 'body' => 'Jost'],
            'modern' => ['heading' => 'Marcellus', 'script' => 'Great Vibes', 'body' => 'Montserrat'],
            'editorial' => ['heading' => 'Playfair Display', 'script' => 'Allura', 'body' => 'Lora'],
        ];

        return $presets[$preset] ?? [
            'heading' => $manifestFonts['heading'] ?? 'Cormorant Garamond',
            'script' => $manifestFonts['script'] ?? 'Pinyon Script',
            'body' => $manifestFonts['body'] ?? 'Jost',
        ];
    }

    /**
     * @param  array<string, mixed>  $content
     */
    private function eventDescription(array $content): string
    {
        $event = $content['events'][0] ?? null;

        if (! is_array($event) || empty($event['date'])) {
            return 'Kami mengundang Anda untuk berbagi kebahagiaan di hari pernikahan kami.';
        }

        $date = Carbon::parse($event['date'])->translatedFormat('j F Y');

        return 'Kami mengundang Anda untuk berbagi kebahagiaan pada '.$date.'.';
    }
}
