<?php

namespace App\Http\Controllers;

use App\Enums\InvitationStatusEnum;
use App\Enums\InvitationWishStatusEnum;
use App\Models\Guest;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\InvitationWish;
use App\Services\InvitationEntitlements;
use App\Services\SlugService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvitationDashboardController extends Controller
{
    public function updateSlug(Request $request, SlugService $slugService): RedirectResponse
    {
        $invitation = $this->currentInvitation();

        $validated = $request->validate([
            'slug' => ['required', 'string', 'min:3', 'max:40'],
            'confirm' => ['sometimes', 'boolean'],
        ]);

        $slug = $slugService->normalize($validated['slug']);

        if (! $slugService->isValid($slug)) {
            return back()->withErrors([
                'slug' => 'Alamat hanya boleh berisi huruf kecil, angka, dan tanda hubung. Panjang 3–40 karakter dan tidak boleh kata yang dipakai sistem.',
            ]);
        }

        if ($slug === $invitation->slug) {
            return back()->with('status', 'Alamat undangan tidak berubah.');
        }

        if (! $slugService->isAvailable($slug, $invitation->id)) {
            return back()->withErrors([
                'slug' => 'Alamat undangan sudah dipakai. Silakan pilih alamat lain.',
            ]);
        }

        $status = $invitation->status instanceof InvitationStatusEnum
            ? $invitation->status
            : InvitationStatusEnum::tryFrom((string) $invitation->status);

        $alreadyShared = $status === InvitationStatusEnum::Published
            || Guest::query()->whereNotNull('invite_sent_at')->exists();

        if ($alreadyShared && ! ($validated['confirm'] ?? false)) {
            return back()->withErrors([
                'slug' => 'Undangan sudah dibagikan. Konfirmasi bahwa tautan lama akan mati sebelum mengganti alamat.',
            ]);
        }

        $old = $invitation->slug;
        $invitation->slug = $slug;
        $invitation->save();

        return back()->with('status', "Alamat undangan berubah dari /u/{$old} menjadi /u/{$slug}. Tautan lama tidak lagi aktif.");
    }

    public function updateTemplate(Request $request, InvitationEntitlements $entitlements): RedirectResponse
    {
        $validated = $request->validate([
            'template_slug' => [
                'required',
                'string',
                Rule::exists('invitation_templates', 'slug')->where('is_active', true),
            ],
        ]);

        $invitation = $this->currentInvitation();
        $template = InvitationTemplate::query()
            ->where('slug', $validated['template_slug'])
            ->where('is_active', true)
            ->firstOrFail();

        abort_unless($entitlements->canUseTemplate($template), 403);

        if ($invitation->template_id === $template->id) {
            return back()->with('status', 'Template undangan tidak berubah.');
        }

        $invitation->template_id = $template->id;
        $invitation->save();

        $message = 'Template berhasil diganti. Seluruh isi undangan tetap tersimpan.';

        if ($invitation->status === InvitationStatusEnum::Published) {
            $message .= ' Tekan Perbarui agar tampilan publik memakai template baru.';
        }

        return back()->with('status', $message);
    }

    public function updateWish(Request $request, InvitationWish $wish): RedirectResponse
    {
        $invitation = $this->currentInvitation();

        abort_unless($wish->invitation_id === $invitation->id, 404);

        $validated = $request->validate([
            'action' => ['required', Rule::in(['hide', 'show'])],
        ]);

        $wish->status = $validated['action'] === 'hide'
            ? InvitationWishStatusEnum::Hidden
            : InvitationWishStatusEnum::Visible;
        $wish->save();

        return back()->with('status', $validated['action'] === 'hide'
            ? 'Ucapan disembunyikan dari halaman undangan.'
            : 'Ucapan ditampilkan kembali di halaman undangan.');
    }

    public function destroyWish(InvitationWish $wish): RedirectResponse
    {
        $invitation = $this->currentInvitation();

        abort_unless($wish->invitation_id === $invitation->id, 404);

        $wish->delete();

        return back()->with('status', 'Ucapan dihapus permanen.');
    }

    private function currentInvitation(): Invitation
    {
        return Invitation::query()->firstOrFail();
    }
}
