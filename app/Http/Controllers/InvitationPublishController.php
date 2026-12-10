<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Services\InvitationCompleteness;
use App\Services\InvitationEntitlements;
use App\Services\InvitationPublisher;
use Illuminate\Http\RedirectResponse;

class InvitationPublishController extends Controller
{
    public function publish(
        InvitationPublisher $publisher,
        InvitationEntitlements $entitlements,
        InvitationCompleteness $completeness,
    ): RedirectResponse {
        $invitation = Invitation::query()->firstOrFail();

        abort_unless($entitlements->canPublish($invitation), 403);

        $summary = $completeness->for($invitation);
        $publisher->publish($invitation);

        if (! $summary['ready']) {
            return back()->with(
                'status',
                'Undangan diterbitkan. Data yang masih perlu dilengkapi: '.implode(', ', $summary['missing']).'.',
            );
        }

        return back()->with('status', 'Undangan berhasil diterbitkan dan tautan publik sudah aktif.');
    }

    public function unpublish(InvitationPublisher $publisher): RedirectResponse
    {
        $invitation = Invitation::query()->firstOrFail();

        $publisher->unpublish($invitation);

        return back()->with('status', 'Undangan dinonaktifkan. Tautan publik tidak akan menampilkan undangan.');
    }
}
