<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Wedding;

class WeddingPolicy
{
    public function view(User $user, Wedding $wedding): bool
    {
        return $wedding->members()->whereKey($user->getKey())->exists();
    }

    public function update(User $user, Wedding $wedding): bool
    {
        return $wedding->members()
            ->whereKey($user->getKey())
            ->wherePivotIn('role', ['owner', 'partner'])
            ->exists();
    }

    public function delete(User $user, Wedding $wedding): bool
    {
        return $wedding->owner_id === $user->id;
    }

    public function invitePartner(User $user, Wedding $wedding): bool
    {
        return $wedding->owner_id === $user->id
            && $wedding->members()
                ->whereKey($user->getKey())
                ->wherePivot('role', 'owner')
                ->exists();
    }

    public function removePartner(User $user, Wedding $wedding): bool
    {
        return $wedding->owner_id === $user->id
            && $wedding->members()
                ->whereKey($user->getKey())
                ->wherePivot('role', 'owner')
                ->exists();
    }
}
