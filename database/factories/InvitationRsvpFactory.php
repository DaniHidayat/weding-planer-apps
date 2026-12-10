<?php

namespace Database\Factories;

use App\Enums\InvitationRsvpStatusEnum;
use App\Models\Invitation;
use App\Models\InvitationRsvp;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationRsvp>
 */
class InvitationRsvpFactory extends Factory
{
    protected $model = InvitationRsvp::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'wedding_id' => Wedding::factory(),
            'guest_id' => null,
            'name' => fake()->name(),
            'status' => InvitationRsvpStatusEnum::Attending,
            'pax' => 1,
            'message' => null,
            'ip_hash' => null,
        ];
    }
}
