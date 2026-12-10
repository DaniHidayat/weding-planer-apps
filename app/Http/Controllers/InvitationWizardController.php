<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Http\Requests\InvitationContentRequest;
use App\Models\Invitation;
use App\Models\InvitationMusicTrack;
use App\Models\InvitationTemplate;
use App\Models\TimelineTask;
use App\Models\Wedding;
use App\Services\ContentSanitizer;
use App\Services\InvitationEntitlements;
use App\Services\InvitationMusicResolver;
use App\Support\InvitationAssets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

class InvitationWizardController extends Controller
{
    private const STEPS = ['couple', 'events', 'photos', 'story', 'appearance'];

    public function edit(Request $request, InvitationMusicResolver $musicResolver, string $step = 'couple'): Response
    {
        $wedding = $this->currentWedding($request);
        $invitation = $this->currentInvitation();
        abort_unless(in_array($step, self::STEPS, true), 404);

        $template = $invitation->template;
        abort_unless($template instanceof InvitationTemplate, 404);

        $entitlements = app(InvitationEntitlements::class);

        return Inertia::render('Planner/Invitation/Wizard', [
            'step' => $step,
            'steps' => $this->stepDefinitions(),
            'invitation' => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'status' => $invitation->status instanceof InvitationStatusEnum
                    ? $invitation->status->value
                    : (string) $invitation->status,
                'status_label' => $invitation->status instanceof InvitationStatusEnum
                    ? $invitation->status->label()
                    : 'Draf',
                'content' => $invitation->content ?? [],
                'theme_overrides' => $invitation->theme_overrides ?? [],
                'section_config' => $invitation->section_config ?? [],
                'music' => $invitation->music,
            ],
            'musicPreview' => $musicResolver->resolve($invitation),
            'musicTracks' => InvitationMusicTrack::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->filter(fn (InvitationMusicTrack $track): bool => Storage::disk('public')->exists($track->file_path))
                ->map(fn (InvitationMusicTrack $track): array => [
                    'id' => $track->id,
                    'title' => $track->title,
                    'artist' => $track->artist,
                    'mood' => $track->mood,
                    'duration' => $track->duration,
                    'license_note' => $track->license_note,
                    'playback' => [
                        'provider' => 'audio',
                        'url' => Storage::disk('public')->url($track->file_path),
                        'title' => $track->title,
                        'artist' => $track->artist,
                    ],
                ])
                ->values(),
            'template' => $this->templatePayload($template),
            'assets' => $invitation->assets()
                ->orderBy('sort_order')
                ->orderBy('created_at')
                ->get()
                ->map(fn ($asset): array => InvitationAssets::present($asset))
                ->values(),
            'limits' => [
                'max_assets' => $entitlements->maxAssets($invitation),
                'max_gallery' => $entitlements->maxGalleryAssets($invitation),
                'max_file_kb' => 8192,
                'widths' => [480, 960, 1600],
            ],
            'presets' => [
                'greetings' => $this->greetingPresets(),
                'quotes' => $this->quotePresets(),
                'fonts' => $this->fontPresets($template->manifest ?? []),
            ],
            'wedding' => [
                'bride_name' => $wedding->bride_name,
                'groom_name' => $wedding->groom_name,
                'wedding_date' => $wedding->wedding_date?->format('Y-m-d'),
            ],
            'navigation' => $this->navigation($request),
        ]);
    }

    public function saveContent(InvitationContentRequest $request): JsonResponse
    {
        $invitation = $this->currentInvitation();
        $incoming = $request->validated()['content'];
        $sanitizer = app(ContentSanitizer::class);

        $merged = array_replace_recursive(
            $invitation->content ?? [],
            $sanitizer->normalizeEmptyTextFields($sanitizer->sanitizeContent($incoming)),
        );

        $invitation->content = $merged;
        $invitation->save();

        return response()->json([
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    public function saveTheme(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'theme_overrides' => ['sometimes', 'array'],
            'theme_overrides.palette' => ['sometimes', 'string', 'max:60'],
            'theme_overrides.custom' => ['sometimes', 'array'],
            'theme_overrides.custom.primary' => ['sometimes', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme_overrides.font_preset' => ['sometimes', Rule::in(['template', 'classic', 'modern', 'editorial'])],
            'theme_overrides.ornaments' => ['sometimes', 'boolean'],
            'theme_overrides.animation' => ['sometimes', Rule::in(['full', 'reduced', 'off'])],
            'section_config' => ['sometimes', 'array'],
            'section_config.*.key' => ['required_with:section_config', 'string', 'max:40'],
            'section_config.*.visible' => ['required_with:section_config', 'boolean'],
            'section_config.*.locked' => ['sometimes', 'boolean'],
        ]);

        $invitation = $this->currentInvitation();

        if (array_key_exists('theme_overrides', $validated)) {
            $invitation->theme_overrides = $validated['theme_overrides'];
        }

        if (array_key_exists('section_config', $validated)) {
            $invitation->section_config = array_values($validated['section_config']);
        }

        $invitation->save();

        return response()->json([
            'saved_at' => now()->toIso8601String(),
        ]);
    }

    public function saveMusic(Request $request, InvitationMusicResolver $musicResolver): JsonResponse
    {
        $validated = $request->validate([
            'music' => ['nullable', 'array'],
            'music.track_id' => [
                'nullable',
                'uuid',
                Rule::exists('invitation_music_tracks', 'id')->where('is_active', true),
            ],
            'music.provider' => ['nullable', Rule::in(['audio'])],
            'music.file_path' => ['nullable', 'string', 'max:2048'],
            'music.title' => ['nullable', 'string', 'max:200'],
            'music.artist' => ['nullable', 'string', 'max:200'],
        ]);

        $invitation = $this->currentInvitation();
        $previousMusic = $invitation->music;
        $music = $validated['music'] ?? null;

        if (is_array($music) && filled($music['track_id'] ?? null)) {
            $invitation->music = ['track_id' => $music['track_id']];
        } elseif (is_array($music) && filled($music['file_path'] ?? null)) {
            $filePath = $music['file_path'];

            if (! is_string($filePath) || ! $this->isOwnedMusicFile($invitation, $filePath) || ! Storage::disk('public')->exists($filePath)) {
                throw ValidationException::withMessages([
                    'music.file_path' => 'Berkas musik tidak valid. Unggah kembali berkas audio.',
                ]);
            }

            $invitation->music = [
                'provider' => 'audio',
                'file_path' => $filePath,
                'title' => trim((string) ($music['title'] ?? '')),
                'artist' => trim((string) ($music['artist'] ?? '')),
            ];
        } else {
            $invitation->music = null;
        }

        $invitation->save();
        $this->deleteUnusedUploadedMusic($invitation, $previousMusic);

        return response()->json([
            'saved_at' => now()->toIso8601String(),
            'music_config' => $this->musicConfig($invitation),
            'music' => $musicResolver->resolve($invitation),
        ]);
    }

    public function uploadMusic(Request $request, InvitationMusicResolver $musicResolver): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimetypes:audio/mpeg,audio/mp4,audio/aac,audio/ogg,audio/wav,audio/x-wav,audio/wave', 'max:20480'],
            'title' => ['nullable', 'string', 'max:200'],
            'artist' => ['nullable', 'string', 'max:200'],
        ]);

        $wedding = $this->currentWedding($request);
        $invitation = $this->currentInvitation();
        abort_unless((string) $invitation->wedding_id === (string) $wedding->id, 404);

        $file = $validated['file'];
        $extension = match ($file->getMimeType()) {
            'audio/mpeg' => 'mp3',
            'audio/mp4' => 'm4a',
            'audio/aac' => 'aac',
            'audio/ogg' => 'ogg',
            'audio/wav', 'audio/x-wav', 'audio/wave' => 'wav',
            default => null,
        };

        if ($extension === null) {
            throw ValidationException::withMessages([
                'file' => 'Format audio tidak didukung. Gunakan MP3, M4A, AAC, OGG, atau WAV.',
            ]);
        }

        $directory = "invitations/{$wedding->id}/{$invitation->id}/music";
        $filePath = $file->storeAs($directory, Str::uuid()->toString().'.'.$extension, 'public');

        if (! is_string($filePath) || $filePath === '') {
            throw new RuntimeException('Invitation music could not be stored.');
        }

        $previousMusic = $invitation->music;
        $title = trim((string) ($validated['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));
        $invitation->music = [
            'provider' => 'audio',
            'file_path' => $filePath,
            'title' => mb_substr($title, 0, 200),
            'artist' => trim((string) ($validated['artist'] ?? '')),
        ];
        $invitation->save();
        $this->deleteUnusedUploadedMusic($invitation, $previousMusic);

        return response()->json([
            'saved_at' => now()->toIso8601String(),
            'music_config' => $this->musicConfig($invitation),
            'music' => $musicResolver->resolve($invitation),
        ]);
    }

    /**
     * @return array<string, string>|null
     */
    private function musicConfig(Invitation $invitation): ?array
    {
        $music = $invitation->music;
        if (! is_array($music)) {
            return null;
        }

        if (is_string($music['track_id'] ?? null)) {
            return ['track_id' => $music['track_id']];
        }

        if (
            ($music['provider'] ?? null) === 'audio'
            && is_string($music['file_path'] ?? null)
            && $this->isOwnedMusicFile($invitation, $music['file_path'])
        ) {
            return [
                'provider' => 'audio',
                'file_path' => $music['file_path'],
                'title' => (string) ($music['title'] ?? ''),
                'artist' => (string) ($music['artist'] ?? ''),
            ];
        }

        return null;
    }

    private function isOwnedMusicFile(Invitation $invitation, string $filePath): bool
    {
        $prefix = "invitations/{$invitation->wedding_id}/{$invitation->id}/music/";
        if (! str_starts_with($filePath, $prefix)) {
            return false;
        }

        return preg_match('/^[a-f0-9-]{36}\.(?:mp3|m4a|aac|ogg|wav)$/i', substr($filePath, strlen($prefix))) === 1;
    }

    private function deleteUnusedUploadedMusic(Invitation $invitation, mixed $previousMusic): void
    {
        if (! is_array($previousMusic) || ! is_string($previousMusic['file_path'] ?? null)) {
            return;
        }

        $filePath = $previousMusic['file_path'];
        if (
            ! $this->isOwnedMusicFile($invitation, $filePath)
            || $filePath === data_get($invitation->music, 'file_path')
        ) {
            return;
        }

        $url = Storage::disk('public')->url($filePath);
        if (data_get($invitation->published_snapshot, 'music.url') !== $url) {
            Storage::disk('public')->delete($filePath);
        }
    }

    private function currentWedding(Request $request): Wedding
    {
        $wedding = $request->user()?->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);

        return $wedding;
    }

    private function currentInvitation(): Invitation
    {
        $invitation = Invitation::query()->with('template')->first();
        abort_unless($invitation instanceof Invitation, 404);

        return $invitation;
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function stepDefinitions(): array
    {
        return [
            ['key' => 'couple', 'label' => 'Mempelai', 'description' => 'Nama, orang tua, dan salam'],
            ['key' => 'events', 'label' => 'Acara', 'description' => 'Tanggal, jam, dan lokasi'],
            ['key' => 'photos', 'label' => 'Foto', 'description' => 'Sampul, mempelai, dan galeri'],
            ['key' => 'story', 'label' => 'Cerita & Hadiah', 'description' => 'Kutipan, cerita, amplop digital'],
            ['key' => 'appearance', 'label' => 'Tampilan', 'description' => 'Palet, font, dan bagian'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function templatePayload(InvitationTemplate $template): array
    {
        $manifest = $template->manifest ?? [];
        $palettes = $manifest['palettes'] ?? [];
        $defaultName = $manifest['default_palette'] ?? null;
        $defaultPalette = collect($palettes)->firstWhere('name', $defaultName) ?? ($palettes[0] ?? null);

        return [
            'slug' => $template->slug,
            'name' => $template->name,
            'tagline' => $template->tagline,
            'palettes' => $palettes,
            'default_palette' => $defaultPalette,
            'fonts' => $manifest['fonts'] ?? [],
            'supported_sections' => $manifest['supported_sections'] ?? [],
            'tone' => $this->toneFrom($defaultPalette['bg'] ?? '#FFFFFF'),
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function greetingPresets(): array
    {
        return [
            ['value' => 'islam', 'label' => 'Islam', 'text' => "Assalamu'alaikum Warahmatullahi Wabarakatuh"],
            ['value' => 'kristen', 'label' => 'Kristen', 'text' => 'Salam sejahtera dalam kasih Tuhan Yesus Kristus'],
            ['value' => 'katolik', 'label' => 'Katolik', 'text' => 'Salam sejahtera dalam kasih Tuhan Yesus Kristus'],
            ['value' => 'hindu', 'label' => 'Hindu', 'text' => 'Om Swastiastu'],
            ['value' => 'buddha', 'label' => 'Buddha', 'text' => 'Namo Buddhaya'],
            ['value' => 'konghucu', 'label' => 'Konghucu', 'text' => 'Salam Kebajikan'],
            ['value' => 'umum', 'label' => 'Umum', 'text' => 'Salam sejahtera'],
        ];
    }

    /**
     * Quote presets only provide a reference. The quote text is intentionally
     * empty until a human fills a verified translation.
     *
     * @return array<int, array<string, string>>
     */
    private function quotePresets(): array
    {
        return [
            ['religion' => 'islam', 'source' => 'QS. Ar-Rum: 21', 'text' => ''],
            ['religion' => 'kristen', 'source' => '1 Korintus 13:4-7', 'text' => ''],
            ['religion' => 'katolik', 'source' => 'Markus 10:9', 'text' => ''],
            ['religion' => 'hindu', 'source' => '', 'text' => ''],
            ['religion' => 'buddha', 'source' => '', 'text' => ''],
            ['religion' => 'konghucu', 'source' => '', 'text' => ''],
            ['religion' => 'umum', 'source' => '', 'text' => ''],
        ];
    }

    /**
     * @param  array<string, string>  $manifestFonts
     * @return array<string, array<string, string>>
     */
    private function fontPresets(array $manifestFonts = []): array
    {
        return [
            'template' => [
                'label' => 'Sesuai template',
                'heading' => $manifestFonts['heading'] ?? 'Cormorant Garamond',
                'script' => $manifestFonts['script'] ?? 'Pinyon Script',
                'body' => $manifestFonts['body'] ?? 'Jost',
            ],
            'classic' => ['label' => 'Klasik', 'heading' => 'Cormorant Garamond', 'script' => 'Pinyon Script', 'body' => 'Jost'],
            'modern' => ['label' => 'Modern', 'heading' => 'Marcellus', 'script' => 'Great Vibes', 'body' => 'Montserrat'],
            'editorial' => ['label' => 'Editorial', 'heading' => 'Playfair Display', 'script' => 'Allura', 'body' => 'Lora'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function navigation(Request $request): array
    {
        $total = TimelineTask::query()->count();
        $done = TimelineTask::query()->where('status', 'done')->count();

        return [
            'remaining_tasks' => $total - $done,
            'today' => now()->translatedFormat('j M Y'),
            'user_name' => $request->user()->name,
        ];
    }

    private function toneFrom(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return 'light';
        }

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
        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];

        return $luminance > 0.45 ? 'light' : 'dark';
    }
}
