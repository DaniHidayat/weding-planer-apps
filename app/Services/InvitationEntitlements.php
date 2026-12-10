<?php

namespace App\Services;

use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Wedding;

/**
 * Single gate for invitation entitlements.
 *
 * The MVP is free and always allows the documented actions. Every future
 * paid-plan check must go through this class so billing can be added without
 * touching the rest of the feature.
 */
class InvitationEntitlements
{
    public const FREE_MAX_INVITATIONS = 1;

    public const FREE_MAX_ASSETS = 20;

    public const FREE_MAX_GALLERY_ASSETS = 12;

    public function canPublish(?Invitation $invitation = null): bool
    {
        return true;
    }

    public function canRemoveBranding(?Invitation $invitation = null): bool
    {
        return false;
    }

    public function maxInvitations(?Wedding $wedding = null): int
    {
        return self::FREE_MAX_INVITATIONS;
    }

    public function maxAssets(?Invitation $invitation = null): int
    {
        return self::FREE_MAX_ASSETS;
    }

    public function maxGalleryAssets(?Invitation $invitation = null): int
    {
        return self::FREE_MAX_GALLERY_ASSETS;
    }

    public function canUseTemplate(InvitationTemplate $template, ?Wedding $wedding = null): bool
    {
        return $template->is_active;
    }

    public function planLabel(): string
    {
        return 'Gratis selama peluncuran';
    }
}
