<?php

namespace App\Policies;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class InvitationPolicy
{
    public function view(User $user, Invitation $invitation): bool
    {
        return $this->isMember($user, $invitation);
    }

    public function update(User $user, Invitation $invitation): bool
    {
        return $this->canManage($user, $invitation);
    }

    public function delete(User $user, Invitation $invitation): bool
    {
        return $this->canManage($user, $invitation);
    }

    public function publish(User $user, Invitation $invitation): bool
    {
        return $this->canManage($user, $invitation);
    }

    public function manageAssets(User $user, Invitation $invitation): bool
    {
        return $this->canManage($user, $invitation);
    }

    private function isMember(User $user, Invitation $invitation): bool
    {
        return DB::table('wedding_members')
            ->where('wedding_id', $invitation->wedding_id)
            ->where('user_id', $user->getKey())
            ->exists();
    }

    private function canManage(User $user, Invitation $invitation): bool
    {
        return DB::table('wedding_members')
            ->where('wedding_id', $invitation->wedding_id)
            ->where('user_id', $user->getKey())
            ->whereIn('role', ['owner', 'partner'])
            ->exists();
    }
}
