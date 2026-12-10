<?php

namespace App\Http\Controllers;

use App\Enums\InvitationAssetKindEnum;
use App\Jobs\ProcessInvitationAsset;
use App\Models\Invitation;
use App\Models\InvitationAsset;
use App\Models\Wedding;
use App\Services\InvitationEntitlements;
use App\Support\InvitationAssets;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InvitationAssetController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:8192'],
            'kind' => ['required', Rule::in(array_map(
                static fn (InvitationAssetKindEnum $kind): string => $kind->value,
                InvitationAssetKindEnum::cases(),
            ))],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $wedding = $this->currentWedding($request);
        $invitation = $this->currentInvitation();
        $kind = InvitationAssetKindEnum::from($validated['kind']);
        $entitlements = app(InvitationEntitlements::class);

        if ($invitation->assets()->count() >= $entitlements->maxAssets($invitation)) {
            throw ValidationException::withMessages([
                'file' => 'Kuota foto undangan sudah penuh (maksimal '.$entitlements->maxAssets($invitation).' foto).',
            ]);
        }

        if ($kind === InvitationAssetKindEnum::Gallery
            && $invitation->assets()->where('kind', InvitationAssetKindEnum::Gallery->value)->count() >= $entitlements->maxGalleryAssets($invitation)) {
            throw ValidationException::withMessages([
                'file' => 'Galeri sudah penuh (maksimal '.$entitlements->maxGalleryAssets($invitation).' foto).',
            ]);
        }

        $file = $validated['file'];
        $extension = $file->guessExtension() ?: 'jpg';
        $directory = "invitations/{$wedding->id}/{$invitation->id}/originals";
        $path = $file->storeAs($directory, Str::uuid()->toString().'.'.$extension, 'local');

        $asset = new InvitationAsset([
            'kind' => $kind,
            'path_base' => "invitations/{$wedding->id}/{$invitation->id}",
            'variants' => [],
            'processing_status' => 'processing',
            'focal_x' => 0.5,
            'focal_y' => 0.5,
            'alt_text' => $validated['alt_text'] ?? null,
            'sort_order' => (int) $invitation->assets()->max('sort_order') + 1,
        ]);
        $asset->invitation_id = $invitation->id;
        $asset->wedding_id = $wedding->id;
        $asset->save();

        ProcessInvitationAsset::dispatch($asset->id, $path);

        return back()->with('status', 'Foto diunggah dan sedang diproses.');
    }

    public function update(Request $request, InvitationAsset $asset): JsonResponse
    {
        $this->ensureOwnedByCurrentInvitation($asset);

        $validated = $request->validate([
            'focal_x' => ['sometimes', 'numeric', 'between:0,1'],
            'focal_y' => ['sometimes', 'numeric', 'between:0,1'],
            'alt_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $asset->fill($validated)->save();

        return response()->json([
            'asset' => InvitationAssets::present($asset->refresh()),
        ]);
    }

    public function destroy(InvitationAsset $asset): JsonResponse
    {
        $this->ensureOwnedByCurrentInvitation($asset);

        $disk = Storage::disk('public');
        $sharedPaths = InvitationAsset::query()
            ->where('invitation_id', $asset->invitation_id)
            ->whereKeyNot($asset->id)
            ->get(['variants'])
            ->flatMap(fn (InvitationAsset $other): array => array_values($other->variants ?? []))
            ->all();

        foreach (array_values($asset->variants ?? []) as $path) {
            if (! in_array($path, $sharedPaths, true)) {
                $disk->delete($path);
            }
        }

        $asset->delete();

        return response()->json(['deleted' => true]);
    }

    private function ensureOwnedByCurrentInvitation(InvitationAsset $asset): void
    {
        $invitation = $this->currentInvitation();

        abort_unless($asset->invitation_id === $invitation->id, 404);
    }

    private function currentWedding(Request $request): Wedding
    {
        $wedding = $request->user()?->currentWedding();
        abort_unless($wedding instanceof Wedding, 404);

        return $wedding;
    }

    private function currentInvitation(): Invitation
    {
        $invitation = Invitation::query()->first();
        abort_unless($invitation instanceof Invitation, 404);

        return $invitation;
    }
}
