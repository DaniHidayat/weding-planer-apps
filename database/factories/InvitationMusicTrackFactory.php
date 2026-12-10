<?php

namespace Database\Factories;

use App\Models\InvitationMusicTrack;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvitationMusicTrack>
 */
class InvitationMusicTrackFactory extends Factory
{
    protected $model = InvitationMusicTrack::class;

    public function definition(): array
    {
        return [
            'title' => fake()->words(3, true),
            'artist' => fake()->name(),
            'mood' => fake()->randomElement(['piano', 'akustik', 'gamelan', 'nasyid']),
            'file_path' => 'invitation-music/'.fake()->uuid().'.mp3',
            'duration' => fake()->numberBetween(60, 240),
            'license_note' => 'Lisensi internal untuk demo.',
            'is_active' => true,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
