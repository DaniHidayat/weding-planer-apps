<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Services\InvitationPublisher;
use Illuminate\Http\RedirectResponse;

class InvitationModerationController extends Controller
{
    public function suspend(string $invitation, InvitationPublisher $publisher): RedirectResponse
    {
        $model = Invitation::withoutGlobalScopes()->findOrFail($invitation);
        $publisher->suspend($model);

        return back()->with('status', 'Undangan ditangguhkan.');
    }

    public function restore(string $invitation, InvitationPublisher $publisher): RedirectResponse
    {
        $model = Invitation::withoutGlobalScopes()->findOrFail($invitation);
        $publisher->publish($model);

        return back()->with('status', 'Undangan dipulihkan dan diterbitkan kembali.');
    }
}
