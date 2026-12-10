<?php

namespace Database\Factories;

use App\Enums\InvitationStatusEnum;
use App\Models\Invitation;
use App\Models\InvitationTemplate;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Invitation>
 */
class InvitationFactory extends Factory
{
    protected $model = Invitation::class;

    public function definition(): array
    {
        return [
            'wedding_id' => Wedding::factory(),
            'template_id' => InvitationTemplate::factory(),
            'slug' => 'undangan-'.Str::lower(Str::random(8)),
            'status' => InvitationStatusEnum::Draft,
            'content' => [
                'couple' => [
                    'groom' => ['nickname' => 'Raka'],
                    'bride' => ['nickname' => 'Aisyah'],
                ],
            ],
            'theme_overrides' => null,
            'section_config' => null,
            'settings' => ['show_branding' => true],
            'music' => null,
            'published_snapshot' => null,
            'published_at' => null,
            'unpublished_at' => null,
            'plan' => 'free',
            'expires_at' => null,
            'og_asset_id' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => InvitationStatusEnum::Published,
            'published_at' => now(),
            'published_snapshot' => ['example' => true],
        ]);
    }
}
