<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Enums\InvitationWishStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationWish;
use App\Services\ContentSanitizer;
use App\Services\InvitationPublicService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicWishController extends Controller
{
    public function __construct(
        private readonly InvitationPublicService $public,
        private readonly ContentSanitizer $sanitizer,
    ) {}

    public function index(Request $request, string $slug): JsonResponse
    {
        $invitation = $this->published($slug);

        if (! $invitation instanceof Invitation) {
            abort(404);
        }

        $page = max(1, $request->integer('page', 1));
        $wishes = InvitationWish::withoutGlobalScopes()
            ->where('invitation_id', $invitation->id)
            ->where('status', InvitationWishStatusEnum::Visible)
            ->latest('created_at')
            ->paginate(10, ['*'], 'page', $page);

        return response()->json([
            'data' => $wishes->getCollection()
                ->map(fn (InvitationWish $wish): array => $this->present($wish))
                ->values(),
            'meta' => [
                'current_page' => $wishes->currentPage(),
                'last_page' => $wishes->lastPage(),
                'total' => $wishes->total(),
                'per_page' => $wishes->perPage(),
            ],
        ]);
    }

    public function store(Request $request, string $slug): JsonResponse
    {
        $invitation = $this->published($slug);

        if (! $invitation instanceof Invitation) {
            abort(404);
        }

        $snapshot = $this->public->snapshot($invitation);

        if ($snapshot === null) {
            abort(404);
        }

        $content = $snapshot['content'] ?? [];

        if (! (bool) ($content['wishes']['enabled'] ?? false)) {
            return response()->json(['message' => 'Ucapan tidak dibuka untuk undangan ini.'], 422);
        }

        $validated = $request->validate([
            'invite_token' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:300'],
            'website' => ['nullable', 'string', 'max:0'],
        ]);

        $message = $this->sanitizer->sanitizeText($validated['message'], 300);
        $name = $this->sanitizer->sanitizeText($validated['name'], 60);

        if ($message === '' || $name === '') {
            return response()->json(['message' => 'Nama dan ucapan wajib diisi.'], 422);
        }

        if (preg_match('~(https?://|www\.|\[url|\.com\b|\.id\b)~i', $message) === 1) {
            return response()->json(['message' => 'Mohon kirim ucapan tanpa tautan.'], 422);
        }

        $guest = $this->public->guest($invitation, $validated['invite_token'] ?? null);
        $status = ($content['wishes']['moderation'] ?? 'after') === 'before'
            ? InvitationWishStatusEnum::Pending
            : InvitationWishStatusEnum::Visible;

        $wish = new InvitationWish([
            'guest_id' => $guest instanceof Guest ? $guest->id : null,
            'name' => $name,
            'message' => $message,
            'status' => $status,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
        ]);
        $wish->invitation_id = $invitation->id;
        $wish->wedding_id = $invitation->wedding_id;
        $wish->save();

        $isVisible = $status === InvitationWishStatusEnum::Visible;

        return response()->json([
            'message' => $isVisible
                ? 'Terima kasih atas doa dan ucapannya.'
                : 'Terima kasih. Ucapan Anda akan tampil setelah disetujui.',
            'pending' => ! $isVisible,
            'wish' => $isVisible ? $this->present($wish) : null,
        ], 201);
    }

    private function published(string $slug): ?Invitation
    {
        $invitation = $this->public->find($slug);

        if (! $invitation instanceof Invitation || $this->public->status($invitation) !== InvitationStatusEnum::Published) {
            return null;
        }

        return $this->public->snapshot($invitation) !== null ? $invitation : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function present(InvitationWish $wish): array
    {
        return [
            'id' => $wish->id,
            'name' => $wish->name,
            'message' => $wish->message,
            'created_at' => $wish->created_at?->toIso8601String(),
        ];
    }
}
