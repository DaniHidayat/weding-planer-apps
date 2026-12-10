<?php

namespace App\Http\Controllers;

use App\Enums\InvitationRsvpStatusEnum;
use App\Enums\InvitationStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use App\Services\ContentSanitizer;
use App\Services\InvitationPublicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class PublicRsvpController extends Controller
{
    public function __construct(
        private readonly InvitationPublicService $public,
        private readonly ContentSanitizer $sanitizer,
    ) {}

    public function store(Request $request, string $slug): JsonResponse
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation || $this->public->status($invitation) !== InvitationStatusEnum::Published) {
            abort(404);
        }

        $snapshot = $this->public->snapshot($invitation);

        if ($snapshot === null) {
            abort(404);
        }

        $content = $snapshot['content'] ?? [];

        if (! (bool) ($content['rsvp']['enabled'] ?? false)) {
            return response()->json(['message' => 'RSVP tidak dibuka untuk undangan ini.'], 422);
        }

        $deadline = $content['rsvp']['deadline'] ?? null;

        if (is_string($deadline) && $deadline !== '' && now()->startOfDay()->gt(Carbon::parse($deadline)->startOfDay())) {
            return response()->json(['message' => 'Batas waktu konfirmasi kehadiran sudah lewat.'], 422);
        }

        $validated = $request->validate([
            'invite_token' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:80'],
            'status' => ['required', Rule::in(array_column(InvitationRsvpStatusEnum::cases(), 'value'))],
            'pax' => ['nullable', 'integer', 'min:0', 'max:255'],
            'message' => ['nullable', 'string', 'max:300'],
        ]);

        $guest = $this->public->guest($invitation, $validated['invite_token'] ?? null);
        $status = InvitationRsvpStatusEnum::from($validated['status']);
        $limit = $guest instanceof Guest
            ? max(1, (int) $guest->pax)
            : max(1, (int) ($content['rsvp']['max_pax_public'] ?? 5));
        $pax = $status === InvitationRsvpStatusEnum::NotAttending
            ? 0
            : max(1, min((int) ($validated['pax'] ?? 1), $limit));
        $name = $guest instanceof Guest
            ? $guest->name
            : ($this->sanitizer->sanitizeText($validated['name'] ?? '', 80) ?: 'Tamu Undangan');
        $message = $this->sanitizer->sanitizeText($validated['message'] ?? '', 300) ?: null;

        $attributes = [
            'name' => $name,
            'status' => $status,
            'pax' => $pax,
            'message' => $message,
            'ip_hash' => $this->ipHash($request),
        ];

        if ($guest instanceof Guest) {
            $rsvp = InvitationRsvp::withoutGlobalScopes()->firstOrNew([
                'invitation_id' => $invitation->id,
                'guest_id' => $guest->id,
            ]);
            $rsvp->fill($attributes);
            $rsvp->wedding_id = $invitation->wedding_id;
            $rsvp->save();

            $guest->forceFill([
                'rsvp_status' => $status->toGuestRsvpStatus(),
                'rsvp_pax' => $pax,
            ])->save();
        } else {
            $rsvp = new InvitationRsvp($attributes);
            $rsvp->invitation_id = $invitation->id;
            $rsvp->wedding_id = $invitation->wedding_id;
            $rsvp->guest_id = null;
            $rsvp->save();
        }

        return response()->json([
            'message' => $status === InvitationRsvpStatusEnum::Attending
                ? 'Terima kasih, konfirmasi kehadiran Anda sudah kami terima.'
                : 'Terima kasih, konfirmasi Anda sudah kami terima.',
            'rsvp' => [
                'status' => $status->value,
                'status_label' => $status->label(),
                'pax' => $pax,
                'message' => $message,
            ],
        ]);
    }

    private function ipHash(Request $request): string
    {
        return hash_hmac('sha256', (string) $request->ip(), (string) config('app.key'));
    }
}
