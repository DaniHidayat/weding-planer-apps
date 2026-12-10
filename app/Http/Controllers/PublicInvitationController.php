<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Models\Invitation;
use App\Models\InvitationDailyStat;
use App\Models\InvitationRsvp;
use App\Services\InvitationPublicService;
use App\Support\InvitationRenderData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PublicInvitationController extends Controller
{
    public function __construct(
        private readonly InvitationPublicService $public,
    ) {}

    public function show(Request $request, string $slug, InvitationRenderData $renderData, ?string $token = null): Response
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation) {
            return $this->unavailable('unknown', 404);
        }

        $status = $this->public->status($invitation);

        if ($status === InvitationStatusEnum::Suspended) {
            return $this->unavailable('suspended');
        }

        if ($status !== InvitationStatusEnum::Published) {
            return $this->unavailable('pending');
        }

        $snapshot = $this->public->snapshot($invitation);

        if ($snapshot === null) {
            return $this->unavailable('pending');
        }

        $guest = $this->public->guest($invitation, $token);

        if ($guest !== null && $guest->invite_opened_at === null) {
            $guest->forceFill(['invite_opened_at' => now()])->save();
        }

        $guestName = $this->public->guestName($guest, $request->query('to'));
        $rsvp = $guest !== null ? $this->currentRsvp($invitation, $guest->id) : null;
        $content = $snapshot['content'] ?? [];
        $paxLimit = $guest !== null
            ? max(1, (int) $guest->pax)
            : max(1, (int) ($content['rsvp']['max_pax_public'] ?? 5));

        $invitationData = $renderData->forPublic(
            $snapshot,
            $slug,
            [
                'name' => $guestName,
                'personal' => $guest !== null,
                'invite_token' => $guest?->invite_token,
                'pax_limit' => $paxLimit,
            ],
            $this->endpoints($slug, $invitation),
            $rsvp,
        );

        $image = route('public.invitation.og', ['slug' => $slug]);
        $canonical = route('public.invitation.show', ['slug' => $slug]);

        $response = response()->view('invitation.public', [
            'invitationData' => $invitationData,
            'ogImage' => $image,
            'canonical' => $canonical,
        ])->header('X-Robots-Tag', 'noindex, nofollow');

        $response->headers->set('Cache-Control', 'no-store, private');

        $this->recordView($request, $invitation, $response);

        return $response;
    }

    public function personal(Request $request, string $slug, string $token, InvitationRenderData $renderData): Response
    {
        return $this->show($request, $slug, $renderData, $token);
    }

    public function og(string $slug): BinaryFileResponse
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation || $this->public->status($invitation) !== InvitationStatusEnum::Published) {
            abort(404);
        }

        $snapshot = $this->public->snapshot($invitation);

        if ($snapshot === null) {
            abort(404);
        }

        $relative = 'invitations/og/'.$invitation->id.'-'.substr(md5((string) ($snapshot['published_at'] ?? '1')), 0, 10).'.jpg';
        $disk = Storage::disk('public');

        if (! $disk->exists($relative)) {
            $image = $this->renderOgImage($snapshot);

            if ($image === null) {
                abort(404);
            }

            $disk->put($relative, $this->jpeg($image));
        }

        return response()->file($disk->path($relative), [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'public, max-age=604800, immutable',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public function report(Request $request, string $slug): JsonResponse
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation || $this->public->status($invitation) !== InvitationStatusEnum::Published) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        Log::warning('Invitation reported by guest', [
            'invitation_id' => $invitation->id,
            'reason' => $validated['reason'] ?? null,
            'ip_hash' => $this->ipHash($request),
        ]);

        return response()->json([
            'message' => 'Terima kasih. Laporan Anda sudah kami terima.',
        ]);
    }

    /**
     * @return array<string, string|null>
     */
    private function endpoints(string $slug, Invitation $invitation): array
    {
        $base = '/u/'.rawurlencode($slug);

        return [
            'rsvp' => $base.'/rsvp',
            'wishes' => $base.'/wishes',
            'report' => $base.'/report',
            'calendar_base' => $base.'/calendar',
            'share_url' => url($base),
            'ticket_url' => null,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function currentRsvp(Invitation $invitation, string $guestId): ?array
    {
        $rsvp = InvitationRsvp::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->where('guest_id', $guestId)
            ->first();

        if (! $rsvp instanceof InvitationRsvp) {
            return null;
        }

        return [
            'status' => $rsvp->status->value ?? (string) $rsvp->status,
            'pax' => (int) $rsvp->pax,
            'message' => $rsvp->message,
        ];
    }

    private function recordView(Request $request, Invitation $invitation, Response $response): void
    {
        $visitor = (string) ($request->cookie('inv_visitor') ?? '');
        $newVisitor = $visitor === '';
        $visitor = $newVisitor ? (string) Str::uuid() : $visitor;
        $date = now()->toDateString();

        $stat = InvitationDailyStat::withoutGlobalScopes()->firstOrNew([
            'invitation_id' => $invitation->id,
            'date' => $date,
        ]);
        $stat->wedding_id = $invitation->wedding_id;
        $stat->views = (int) $stat->views + 1;
        $stat->unique_views = (int) $stat->unique_views + ($newVisitor ? 1 : 0);
        $stat->save();

        if ($newVisitor) {
            $response->withCookie(cookie('inv_visitor', $visitor, 60 * 24 * 365, '/', null, false, true, false, 'lax'));
        }
    }

    private function ipHash(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function renderOgImage(array $snapshot): ?\GdImage
    {
        $asset = $this->ogAsset($snapshot);
        $canvas = imagecreatetruecolor(1200, 630);

        if ($canvas === false) {
            return null;
        }

        $source = null;

        if (is_array($asset)) {
            $source = $this->sourceImage($asset);

            if ($source !== null) {
                $this->cropCover($source, $canvas, (float) ($asset['focal_x'] ?? 0.5), (float) ($asset['focal_y'] ?? 0.5));
            }
        }

        if ($source === null) {
            $manifest = $snapshot['template']['manifest'] ?? [];
            $palettes = $manifest['palettes'] ?? [];
            $palette = $palettes[0] ?? ['bg' => '#f7f5ef', 'primary' => '#44603f', 'accent' => '#b08d4a'];
            $this->paintFallback($canvas, $palette);
        } else {
            imagefilledrectangle($canvas, 0, 500, 1200, 630, imagecolorallocatealpha($canvas, 0, 0, 0, 45));
        }

        return $canvas;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @return array<string, mixed>|null
     */
    private function ogAsset(array $snapshot): ?array
    {
        $assets = $snapshot['assets'] ?? [];
        $preferred = $snapshot['og_asset_id'] ?? null;

        if ($preferred !== null && isset($assets[$preferred])) {
            return $assets[$preferred];
        }

        foreach ($assets as $asset) {
            if (($asset['kind'] ?? null) === 'og') {
                return $asset;
            }
        }

        foreach ($assets as $asset) {
            if (($asset['kind'] ?? null) === 'cover') {
                return $asset;
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $asset
     */
    private function sourceImage(array $asset): ?\GdImage
    {
        $variants = $asset['variants'] ?? [];
        if (! is_array($variants) || $variants === []) {
            return null;
        }

        $path = (string) $variants[max(array_keys($variants))];
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return null;
        }

        $binary = $disk->get($path);
        if (! is_string($binary)) {
            return null;
        }

        $image = @imagecreatefromstring($binary);

        return $image instanceof \GdImage ? $image : null;
    }

    private function cropCover(\GdImage $source, \GdImage $canvas, float $focalX, float $focalY): void
    {
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $targetRatio = 1200 / 630;
        $sourceRatio = $sourceWidth / max(1, $sourceHeight);

        if ($sourceRatio > $targetRatio) {
            $cropHeight = $sourceHeight;
            $cropWidth = (int) round($sourceHeight * $targetRatio);
            $offsetX = (int) round(($sourceWidth - $cropWidth) * min(1, max(0, $focalX)));
            $offsetY = 0;
        } else {
            $cropWidth = $sourceWidth;
            $cropHeight = (int) round($sourceWidth / $targetRatio);
            $offsetX = 0;
            $offsetY = (int) round(($sourceHeight - $cropHeight) * min(1, max(0, $focalY)));
        }

        imagecopyresampled($canvas, $source, 0, 0, $offsetX, $offsetY, 1200, 630, $cropWidth, $cropHeight);
        imagedestroy($source);
    }

    /**
     * @param  array<string, string>  $palette
     */
    private function paintFallback(\GdImage $canvas, array $palette): void
    {
        $bg = $this->allocate($canvas, $palette['bg'] ?? '#f7f5ef');
        $primary = $this->allocate($canvas, $palette['primary'] ?? '#44603f');
        $accent = $this->allocate($canvas, $palette['accent'] ?? '#b08d4a');

        imagefilledrectangle($canvas, 0, 0, 1200, 630, $bg);
        imagefilledrectangle($canvas, 0, 0, 1200, 16, $primary);
        imagefilledrectangle($canvas, 0, 614, 1200, 630, $primary);
        imagerectangle($canvas, 46, 46, 1154, 584, $accent);
        imagerectangle($canvas, 54, 54, 1146, 576, $accent);

        for ($offset = 0; $offset < 1200; $offset += 120) {
            imagefilledrectangle($canvas, $offset, 300, $offset + 46, 308, $accent);
        }

        imagefilledellipse($canvas, 600, 300, 16, 16, $accent);
        imagefilledellipse($canvas, 600, 300, 6, 6, $primary);
    }

    private function allocate(\GdImage $image, string $hex): int
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            $hex = 'f7f5ef';
        }

        $color = imagecolorallocate(
            $image,
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        );

        return $color === false ? 0 : $color;
    }

    private function jpeg(\GdImage $image): string
    {
        ob_start();
        imagejpeg($image, null, 86);
        $binary = (string) ob_get_clean();
        imagedestroy($image);

        return $binary;
    }

    private function unavailable(string $reason, int $status = 200): Response
    {
        return response()->view('invitation.unavailable', [
            'reason' => $reason,
        ], $status)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
