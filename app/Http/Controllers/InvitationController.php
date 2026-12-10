<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\TimelineTask;
use App\Models\Wedding;
use App\Services\InvitationCompleteness;
use App\Services\InvitationDashboardService;
use App\Services\InvitationEntitlements;
use App\Services\SlugService;
use App\Support\InvitationRenderData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function index(
        Request $request,
        InvitationDashboardService $dashboard,
        InvitationCompleteness $completeness,
    ): Response {
        $wedding = $this->currentWedding($request);
        $invitation = Invitation::query()->with('template')->first();
        $templates = InvitationTemplate::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Planner/Invitation/Index', [
            'mode' => $invitation ? 'dashboard' : 'catalog',
            'invitation' => $invitation ? $dashboard->invitationPayload($invitation) : null,
            'templates' => $templates
                ->map(fn (InvitationTemplate $template): array => $this->templatePayload($template))
                ->values(),
            'stats' => $invitation ? $dashboard->stats($invitation) : null,
            'wishes' => $invitation ? $dashboard->wishes($invitation) : [],
            'shareSummary' => $invitation ? $dashboard->shareSummary($invitation) : null,
            'completeness' => $invitation ? $completeness->for($invitation) : null,
            'planLabel' => app(InvitationEntitlements::class)->planLabel(),
            'wedding' => $this->weddingPayload($wedding),
            'navigation' => $this->navigation($request),
        ]);
    }

    /**
     * The dashboard refreshes this route with an Inertia partial reload.
     * Reusing index keeps the payload shape identical.
     */
    public function stats(
        Request $request,
        InvitationDashboardService $dashboard,
        InvitationCompleteness $completeness,
    ): Response {
        return $this->index($request, $dashboard, $completeness);
    }

    public function demo(Request $request, InvitationTemplate $template): Response
    {
        abort_unless($template->is_active, 404);

        $wedding = $this->currentWedding($request);

        return Inertia::render('Planner/Invitation/Demo', [
            'template' => $this->templatePayload($template),
            'sample' => $this->sampleContent(),
            'hasInvitation' => Invitation::query()->exists(),
            'wedding' => $this->weddingPayload($wedding),
        ]);
    }

    public function demoRender(Request $request, InvitationTemplate $template, InvitationRenderData $renderData): \Illuminate\Http\Response
    {
        abort_unless($template->is_active, 404);
        abort_unless($request->user()?->currentWedding(), 404);

        return response()->view('invitation.preview', [
            'invitationData' => $renderData->forSample($template),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function store(Request $request, SlugService $slugService): RedirectResponse
    {
        $validated = $request->validate([
            'template_slug' => [
                'required',
                'string',
                Rule::exists('invitation_templates', 'slug')->where('is_active', true),
            ],
        ]);

        $wedding = $this->currentWedding($request);

        if (Invitation::query()->exists()) {
            return redirect()
                ->route('planner.invitation.index')
                ->with('status', 'Anda sudah memiliki undangan aktif untuk pernikahan ini.');
        }

        $template = InvitationTemplate::query()
            ->where('slug', $validated['template_slug'])
            ->where('is_active', true)
            ->firstOrFail();

        $invitation = new Invitation([
            'template_id' => $template->id,
            'slug' => $slugService->generate($wedding->bride_name.'-'.$wedding->groom_name),
            'status' => InvitationStatusEnum::Draft,
            'content' => $this->initialContent($wedding),
            'section_config' => $this->defaultSectionConfig(),
            'settings' => [
                'show_branding' => true,
                'noindex' => true,
            ],
            'plan' => 'free',
        ]);
        $invitation->wedding_id = $wedding->id;
        $invitation->save();

        return redirect()
            ->route('planner.invitation.index')
            ->with('status', 'Undangan berhasil dibuat. Lengkapi datanya pada tahap berikutnya.');
    }

    private function currentWedding(Request $request): Wedding
    {
        $wedding = $request->user()?->currentWedding();

        abort_unless($wedding instanceof Wedding, 404);

        return $wedding;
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
            'culture' => $template->culture,
            'tags' => $template->tags ?? [],
            'manifest' => $manifest,
            'palettes' => $palettes,
            'default_palette' => $defaultPalette,
            'tone' => $this->toneFrom($defaultPalette['bg'] ?? '#FFFFFF'),
            'price_idr' => (int) $template->price_idr,
            'preview_path' => $template->preview_path,
            'version' => (int) $template->version,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function weddingPayload(Wedding $wedding): array
    {
        return [
            'bride_name' => $wedding->bride_name,
            'groom_name' => $wedding->groom_name,
            'wedding_date' => $wedding->wedding_date?->format('Y-m-d'),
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

    /**
     * @return array<string, mixed>
     */
    private function initialContent(Wedding $wedding): array
    {
        return [
            'language' => 'id',
            'religion' => 'islam',
            'couple' => [
                'groom' => [
                    'nickname' => $wedding->groom_name,
                    'full_name' => $wedding->groom_name,
                    'child_order' => '',
                    'father' => '',
                    'mother' => '',
                    'father_deceased' => false,
                    'mother_deceased' => false,
                    'photo_asset_id' => null,
                ],
                'bride' => [
                    'nickname' => $wedding->bride_name,
                    'full_name' => $wedding->bride_name,
                    'child_order' => '',
                    'father' => '',
                    'mother' => '',
                    'father_deceased' => false,
                    'mother_deceased' => false,
                    'photo_asset_id' => null,
                ],
                'show_parents' => true,
                'order' => 'bride_first',
            ],
            'opening' => [
                'greeting' => "Assalamu'alaikum Warahmatullahi Wabarakatuh",
                'text' => '',
                'quote' => ['text' => '', 'source' => ''],
            ],
            'events' => $wedding->wedding_date ? [[
                'key' => 'resepsi',
                'title' => 'Resepsi',
                'date' => $wedding->wedding_date->format('Y-m-d'),
                'start_time' => '',
                'end_time' => '',
                'timezone' => 'Asia/Jakarta',
                'venue' => '',
                'address' => '',
                'map_url' => '',
                'note' => '',
                'show_countdown' => true,
            ]] : [],
            'story' => [],
            'gallery_asset_ids' => [],
            'gift' => [
                'enabled' => false,
                'accounts' => [],
                'ewallets' => [],
                'shipping_address' => '',
            ],
            'livestream_url' => '',
            'closing' => ['text' => '', 'signature' => ''],
            'rsvp' => [
                'enabled' => true,
                'deadline' => null,
                'max_pax_public' => 5,
                'ask_message' => true,
            ],
            'wishes' => ['enabled' => true, 'moderation' => 'after'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function defaultSectionConfig(): array
    {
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

    /**
     * @return array<string, mixed>
     */
    private function sampleContent(): array
    {
        return [
            'couple' => [
                'bride' => ['nickname' => 'Aisyah'],
                'groom' => ['nickname' => 'Raka'],
            ],
            'events' => [[
                'date_label' => 'Sabtu, 15 Mei 2027',
                'title' => 'Akad Nikah',
                'venue' => 'Masjid Al-Hikmah',
            ]],
            'greeting' => "Assalamu'alaikum Warahmatullahi Wabarakatuh",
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
