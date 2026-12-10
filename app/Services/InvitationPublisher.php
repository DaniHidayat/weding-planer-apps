<?php

namespace App\Services;

use App\Enums\InvitationStatusEnum;
use App\Models\Invitation;
use App\Support\InvitationAssets;

class InvitationPublisher
{
    public function __construct(
        private readonly InvitationPublicService $public,
        private readonly InvitationMusicResolver $musicResolver,
    ) {}

    public function publish(Invitation $invitation): Invitation
    {
        $invitation->loadMissing(['template', 'assets']);

        $invitation->forceFill([
            'status' => InvitationStatusEnum::Published,
            'published_snapshot' => [
                'version' => 1,
                'template' => [
                    'slug' => $invitation->template?->slug,
                    'name' => $invitation->template?->name,
                    'tagline' => $invitation->template?->tagline,
                    'manifest' => $invitation->template?->manifest ?? [],
                ],
                'content' => $invitation->content ?? [],
                'theme_overrides' => $invitation->theme_overrides ?? [],
                'section_config' => $invitation->section_config ?? [],
                'settings' => $invitation->settings ?? [],
                'music' => $this->musicResolver->resolve($invitation),
                'assets' => $invitation->assets
                    ->mapWithKeys(fn ($asset): array => [$asset->id => InvitationAssets::snapshot($asset)])
                    ->all(),
                'og_asset_id' => $invitation->og_asset_id,
                'published_at' => now()->toIso8601String(),
            ],
            'published_at' => now(),
            'unpublished_at' => null,
        ])->save();

        $this->public->forget($invitation);

        return $invitation->refresh();
    }

    public function unpublish(Invitation $invitation): Invitation
    {
        $invitation->forceFill([
            'status' => InvitationStatusEnum::Unpublished,
            'unpublished_at' => now(),
        ])->save();

        $this->public->forget($invitation);

        return $invitation->refresh();
    }

    public function suspend(Invitation $invitation): Invitation
    {
        $invitation->forceFill([
            'status' => InvitationStatusEnum::Suspended,
            'unpublished_at' => now(),
        ])->save();

        $this->public->forget($invitation);

        return $invitation->refresh();
    }
}
