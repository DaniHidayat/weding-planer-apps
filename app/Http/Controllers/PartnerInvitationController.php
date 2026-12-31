<?php

namespace App\Http\Controllers;

use App\Models\TimelineTask;
use App\Models\User;
use App\Models\Wedding;
use App\Models\WeddingInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class PartnerInvitationController extends Controller
{
    private const INVITATION_TTL_DAYS = 7;

    private const TOKEN_LENGTH = 64;

    public function index(Request $request): InertiaResponse
    {
        $user = $request->user();
        $wedding = $user->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);

        $isOwner = $user->can('invitePartner', $wedding);
        $partner = $wedding->members()
            ->wherePivot('role', 'partner')
            ->first();

        $invitations = $isOwner
            ? $wedding->invitations()
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (WeddingInvitation $invitation): array => [
                    'id' => $invitation->id,
                    'status' => $invitation->status(),
                    'status_label' => $invitation->isActive() ? 'Aktif' : 'Kedaluwarsa',
                    'is_active' => $invitation->isActive(),
                    'expires_at' => $invitation->expires_at?->toIso8601String(),
                    'expires_at_label' => $invitation->expires_at?->translatedFormat('j F Y, H:i') ?? '—',
                    'created_at_label' => $invitation->created_at?->translatedFormat('j F Y, H:i') ?? '—',
                ])
                ->values()
                ->all()
            : [];

        return Inertia::render('Account/Partner', [
            'activePage' => 'partner',
            'wedding' => [
                'bride_name' => $wedding->bride_name,
                'groom_name' => $wedding->groom_name,
            ],
            'navigation' => [
                'remaining_tasks' => TimelineTask::query()
                    ->where('wedding_id', $wedding->id)
                    ->where('status', '!=', 'done')
                    ->count(),
                'today' => now()->translatedFormat('j M Y'),
                'user_name' => $user->name,
            ],
            'isOwner' => $isOwner,
            'partner' => $partner ? [
                'name' => $partner->name,
                'joined_at_label' => $partner->pivot?->created_at?->translatedFormat('j F Y') ?? null,
            ] : null,
            'canCreateInvitation' => $isOwner && $partner === null,
            'invitations' => $invitations,
            'newInvitationUrl' => $request->session()->get('invitation_url'),
            'urls' => [
                'store' => route('partner.invitations.store'),
                'destroy' => url('/account/partner/invitations'),
                'removeMember' => route('partner.member.destroy'),
                'dashboard' => route('dashboard'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $wedding = $user->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('invitePartner', $wedding);

        if ($wedding->members()->wherePivot('role', 'partner')->exists()) {
            $message = 'Rencana ini sudah memiliki pasangan. Satu pernikahan hanya dapat terhubung dengan satu pasangan.';

            return $this->errorResponse($request, 'invitation', $message, route('partner.index'));
        }

        $token = Str::random(self::TOKEN_LENGTH);
        $invitation = DB::transaction(function () use ($wedding, $user, $token): WeddingInvitation {
            $lockedWedding = Wedding::query()->lockForUpdate()->findOrFail($wedding->id);

            $lockedWedding->invitations()
                ->whereNull('accepted_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return $lockedWedding->invitations()->create([
                'invited_by' => $user->id,
                'token_hash' => WeddingInvitation::hashToken($token),
                'expires_at' => now()->addDays(self::INVITATION_TTL_DAYS),
            ]);
        });

        $url = route('invite.show', ['token' => $token]);

        if ($request->expectsJson()) {
            return response()->json([
                'data' => [
                    'id' => $invitation->id,
                    'url' => $url,
                    'expires_at' => $invitation->expires_at?->toIso8601String(),
                ],
            ], 201);
        }

        return redirect()->route('partner.index')
            ->with('status', 'Tautan undangan berhasil dibuat. Salin sekarang karena tautan hanya ditampilkan sekali.')
            ->with('invitation_url', $url);
    }

    public function destroy(Request $request, string $invitationId): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $wedding = $user->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('invitePartner', $wedding);

        $invitation = $wedding->invitations()->whereKey($invitationId)->firstOrFail();

        if ($invitation->accepted_at !== null) {
            return $this->errorResponse(
                $request,
                'invitation',
                'Undangan sudah diterima dan tidak dapat dicabut.',
                route('partner.index'),
            );
        }

        if ($invitation->revoked_at === null) {
            $invitation->forceFill(['revoked_at' => now()])->save();
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Undangan berhasil dicabut.']);
        }

        return redirect()->route('partner.index')->with('status', 'Undangan berhasil dicabut.');
    }

    public function removePartner(Request $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $wedding = $user->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);
        $this->authorize('removePartner', $wedding);

        $removed = DB::transaction(function () use ($wedding): bool {
            $lockedWedding = Wedding::query()->lockForUpdate()->findOrFail($wedding->id);
            $partner = $lockedWedding->members()
                ->wherePivot('role', 'partner')
                ->lockForUpdate()
                ->first();

            if ($partner === null) {
                return false;
            }

            $lockedWedding->members()->detach([$partner->getKey()]);

            return true;
        });

        if (! $removed) {
            return $this->errorResponse(
                $request,
                'partner',
                'Belum ada pasangan yang terhubung dengan rencana pernikahan ini.',
                route('partner.index'),
            );
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Pasangan berhasil dikeluarkan dari rencana pernikahan.']);
        }

        return redirect()->route('partner.index')->with(
            'status',
            'Pasangan berhasil dikeluarkan. Data pernikahan tetap tersimpan dan hanya dapat dikelola oleh pemilik.',
        );
    }

    public function show(Request $request, string $token): InertiaResponse
    {
        $invitation = WeddingInvitation::query()
            ->with(['wedding', 'inviter'])
            ->where('token_hash', WeddingInvitation::hashToken($token))
            ->firstOrFail();

        $status = $invitation->status();
        $wedding = $invitation->wedding;
        $user = $request->user();
        $isMember = $user !== null
            && $wedding !== null
            && $user->weddings()->whereKey($wedding->id)->exists();
        $contactVerified = $user !== null && $this->contactVerified($user);

        if ($user === null || ($status === WeddingInvitation::STATUS_ACTIVE && ! $isMember && ! $contactVerified)) {
            $request->session()->put('url.intended', $request->fullUrl());
        }

        return Inertia::render('Invite/Show', [
            'token' => $token,
            'status' => $status,
            'status_label' => match ($status) {
                WeddingInvitation::STATUS_ACTIVE => 'Undangan aktif',
                WeddingInvitation::STATUS_EXPIRED => 'Undangan kedaluwarsa',
                WeddingInvitation::STATUS_REVOKED => 'Undangan dicabut',
                WeddingInvitation::STATUS_ACCEPTED => 'Undangan sudah digunakan',
                default => 'Undangan tidak berlaku',
            },
            'couple' => [
                'bride_name' => $wedding?->bride_name ?? '',
                'groom_name' => $wedding?->groom_name ?? '',
            ],
            'inviterName' => $invitation->inviter?->name ?? '',
            'expiresAtLabel' => $invitation->expires_at?->translatedFormat('j F Y, H:i') ?? '—',
            'authenticated' => $user !== null,
            'contactVerified' => $contactVerified,
            'isMember' => $isMember,
            'canAccept' => $status === WeddingInvitation::STATUS_ACTIVE
                && $user !== null
                && $contactVerified
                && ! $isMember,
            'urls' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('register'),
                'verify' => route('verification.notice'),
                'accept' => route('invite.accept', ['token' => $token]),
                'dashboard' => route('dashboard'),
            ],
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $result = DB::transaction(function () use ($token, $user): array {
            $invitation = WeddingInvitation::query()
                ->where('token_hash', WeddingInvitation::hashToken($token))
                ->lockForUpdate()
                ->first();

            if ($invitation === null) {
                return ['ok' => false, 'status' => 404, 'message' => 'Undangan tidak ditemukan.'];
            }

            $wedding = Wedding::query()->lockForUpdate()->find($invitation->wedding_id);
            if ($wedding === null) {
                return ['ok' => false, 'status' => 404, 'message' => 'Undangan tidak ditemukan.'];
            }

            if ($invitation->accepted_at !== null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Undangan ini sudah pernah digunakan.'];
            }

            if ($invitation->revoked_at !== null) {
                return ['ok' => false, 'status' => 422, 'message' => 'Undangan ini sudah dicabut oleh pemilik rencana.'];
            }

            if ($invitation->expires_at === null || $invitation->expires_at->isPast()) {
                return ['ok' => false, 'status' => 422, 'message' => 'Undangan ini sudah kedaluwarsa. Minta pemilik rencana membuat tautan baru.'];
            }

            if ($wedding->members()->wherePivot('role', 'partner')->exists()) {
                return ['ok' => false, 'status' => 422, 'message' => 'Rencana pernikahan ini sudah memiliki pasangan.'];
            }

            if ($user->weddings()->exists() || $user->ownedWeddings()->exists()) {
                return [
                    'ok' => false,
                    'status' => 422,
                    'message' => 'Akun kamu sudah terhubung dengan rencana pernikahan lain. Fitur ini belum mendukung penggabungan akun atau data.',
                ];
            }

            $wedding->members()->attach($user->id, ['role' => 'partner']);
            $invitation->forceFill([
                'accepted_by' => $user->id,
                'accepted_at' => now(),
            ])->save();

            return ['ok' => true];
        });

        if (! $result['ok']) {
            $status = $result['status'];

            if ($request->expectsJson()) {
                return response()->json(['message' => $result['message']], $status);
            }

            if ($status === 404) {
                abort(404);
            }

            return redirect()->route('invite.show', ['token' => $token])
                ->withErrors(['invitation' => $result['message']]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Undangan berhasil diterima.',
                'redirect' => route('dashboard'),
            ]);
        }

        return redirect()->route('dashboard')
            ->with('status', 'Undangan berhasil diterima. Kamu sekarang terhubung dengan rencana pernikahan.');
    }

    private function contactVerified(User $user): bool
    {
        return $user->hasVerifiedEmail() || $user->phone_verified_at !== null;
    }

    private function errorResponse(Request $request, string $field, string $message, string $redirect): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'errors' => [$field => [$message]],
            ], 422);
        }

        return redirect()->to($redirect)->withErrors([$field => $message]);
    }
}
