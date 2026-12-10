<?php

namespace Database\Factories;

use App\Enums\InvitationAssetKindEnum;
use App\Models\Invitation;
use App\Models\InvitationAsset;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationAsset>
 */
class InvitationAssetFactory extends Factory
{
    protected $model = InvitationAsset::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'wedding_id' => Wedding::factory(),
            'kind' => InvitationAssetKindEnum::Gallery,
            'path_base' => 'invitations/example',
            'variants' => ['480' => 'invitations/example/480.webp'],
            'width' => 1600,
            'height' => 1067,
            'bytes' => 128_000,
            'processing_status' => 'ready',
            'focal_x' => 0.5,
            'focal_y' => 0.5,
            'alt_text' => null,
            'sort_order' => 0,
        ];
    }
}
