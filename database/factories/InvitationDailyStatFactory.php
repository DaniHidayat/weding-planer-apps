<?php

namespace Database\Factories;

use App\Models\Invitation;
use App\Models\InvitationDailyStat;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationDailyStat>
 */
class InvitationDailyStatFactory extends Factory
{
    protected $model = InvitationDailyStat::class;

    public function definition(): array
    {
        return [
            'invitation_id' => Invitation::factory(),
            'wedding_id' => Wedding::factory(),
            'date' => now()->toDateString(),
            'views' => fake()->numberBetween(0, 120),
            'unique_views' => fake()->numberBetween(0, 60),
        ];
    }
}
