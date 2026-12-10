<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Support\InvitationRenderData;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InvitationPreviewController extends Controller
{
    public function show(Request $request, InvitationRenderData $renderData): Response
    {
        abort_unless($request->user()?->currentWedding(), 404);

        $invitation = Invitation::query()->with(['template', 'assets'])->firstOrFail();

        return response()->view('invitation.preview', [
            'invitationData' => $renderData->forDraft($invitation),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
