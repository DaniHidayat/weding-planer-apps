<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\Wedding;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Wedding>
 */
class WeddingFactory extends Factory
{
    protected $model = Wedding::class;

    public function definition(): array
    {
        return [
            'owner_id' => User::factory(),
            'groom_name' => fake()->firstName('male'),
            'bride_name' => fake()->firstName('female'),
            'wedding_date' => fake()->dateTimeBetween('+3 months', '+18 months')->format('Y-m-d'),
            'total_budget' => 75_000_000,
            'savings_target' => 50_000_000,
        ];
    }
}
