<?php

namespace Database\Factories;

use App\Enums\InvitationWishStatusEnum;
use App\Models\Invitation;
use App\Models\InvitationWish;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationWish>
 */
class InvitationWishFactory extends Factory
{
    protected $model = InvitationWish::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'wedding_id' => Wedding::factory(),
            'guest_id' => null,
            'name' => fake()->name(),
            'message' => fake()->sentence(10),
            'status' => InvitationWishStatusEnum::Visible,
            'ip_hash' => null,
        ];
    }
}
