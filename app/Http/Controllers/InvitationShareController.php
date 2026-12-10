<?php

namespace App\Http\Controllers;

use App\Models\Guest;
use App\Models\Invitation;
use App\Services\InvitationDashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class InvitationShareController extends Controller
{
    public function index(Request $request, InvitationDashboardService $dashboard): Response
    {
        $invitation = Invitation::query()->with('template')->firstOrFail();
        $status = (string) $request->query('status', 'all');
        $search = mb_strtolower(trim((string) $request->query('q', '')));

        $guests = Guest::query()
            ->when($status === 'sent', fn ($query) => $query->whereNotNull('invite_sent_at'))
            ->when($status === 'unsent', fn ($query) => $query->whereNull('invite_sent_at'))
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($query) use ($like): void {
                    $query->whereRaw('LOWER(name) LIKE ?', [$like])
                        ->orWhereRaw("LOWER(COALESCE(phone, '')) LIKE ?", [$like]);
                });
            })
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(30)
            ->withQueryString();

        $bride = (string) ($invitation->content['couple']['bride']['nickname'] ?? '');
        $groom = (string) ($invitation->content['couple']['groom']['nickname'] ?? '');

        return Inertia::render('Planner/Invitation/Share', [
            'invitation' => [
                'id' => $invitation->id,
                'slug' => $invitation->slug,
                'status' => $invitation->status?->value,
                'status_label' => $invitation->status?->label(),
                'template' => $invitation->template?->name,
                'public_url' => url('/u/'.rawurlencode($invitation->slug)),
            ],
            'guests' => [
                'data' => $guests->getCollection()
                    ->map(fn (Guest $guest): array => $this->guestPayload($guest, $invitation, $bride, $groom))
                    ->values(),
                'current_page' => $guests->currentPage(),
                'last_page' => $guests->lastPage(),
                'total' => $guests->total(),
                'per_page' => $guests->perPage(),
            ],
            'summary' => $dashboard->shareSummary($invitation),
            'filters' => [
                'status' => in_array($status, ['sent', 'unsent'], true) ? $status : 'all',
                'q' => trim((string) $request->query('q', '')),
            ],
            'wedding' => [
                'bride_name' => $bride,
                'groom_name' => $groom,
            ],
            'navigation' => [
                'remaining_tasks' => 0,
                'today' => now()->translatedFormat('j M Y'),
                'user_name' => $request->user()->name,
            ],
        ]);
    }

    public function markSent(Request $request, string $guest): RedirectResponse|JsonResponse
    {
        $invitation = Invitation::query()->firstOrFail();
        $model = Guest::query()->whereKey($guest)->firstOrFail();

        abort_unless($model->wedding_id === $invitation->wedding_id, 404);

        $model->forceFill([
            'invite_token' => $model->invite_token ?: Str::random(32),
            'invite_sent_at' => $model->invite_sent_at ?? now(),
        ])->save();

        $model->refresh();

        if ($request->expectsJson()) {
            return response()->json([
                'sent_at' => $model->invite_sent_at?->toIso8601String(),
            ]);
        }

        return back()->with('status', "Undangan untuk {$model->name} ditandai sudah dikirim.");
    }

    /**
     * @return array<string, mixed>
     */
    private function guestPayload(Guest $guest, Invitation $invitation, string $bride, string $groom): array
    {
        $token = $guest->invite_token ?: '';
        $personalUrl = $token !== ''
            ? url('/u/'.rawurlencode($invitation->slug).'/'.$token)
            : null;
        $phone = $this->normalizePhone($guest->phone);
        $threewords = trim($bride) !== '' && trim($groom) !== ''
            ? "{$bride} & {$groom}"
            : 'kami';

        $message = $personalUrl !== null
            ? "Assalamu'alaikum {$guest->name}, kami mengundang Anda untuk hadir di pernikahan {$threewords}. Berikut tautan undangan Anda: {$personalUrl}"
            : null;

        return [
            'id' => $guest->id,
            'name' => $guest->name,
            'phone' => $guest->phone,
            'normalized_phone' => $phone,
            'category_label' => ucfirst(str_replace('_', ' ', (string) $guest->category)),
            'side_label' => $guest->side === 'bride' ? $bride : $groom,
            'pax' => (int) $guest->pax,
            'personal_url' => $personalUrl,
            'wa_url' => $phone !== null && $message !== null
                ? 'https://wa.me/'.$phone.'?text='.rawurlencode($message)
                : null,
            'sent_at' => $guest->invite_sent_at?->toIso8601String(),
            'sent' => $guest->invite_sent_at !== null,
        ];
    }

    private function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        if (! str_starts_with($digits, '62') || strlen($digits) < 10 || strlen($digits) > 15) {
            return null;
        }

        return $digits;
    }
}
