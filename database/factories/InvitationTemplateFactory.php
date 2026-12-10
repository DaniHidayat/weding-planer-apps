<?php

namespace Database\Factories;

use App\Models\InvitationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<InvitationTemplate>
 */
class InvitationTemplateFactory extends Factory
{
    protected $model = InvitationTemplate::class;

    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(1, 9999),
            'name' => Str::title($name),
            'tagline' => fake()->sentence(4),
            'culture' => fake()->randomElement(['Umum / Modern', 'Jawa', 'Minang', 'Islami modern']),
            'tags' => fake()->words(3),
            'manifest' => [
                'fonts' => ['heading' => 'Cormorant Garamond', 'script' => 'Pinyon Script', 'body' => 'Jost'],
                'cover_variant' => 'split-vertical',
                'ornament' => 'garis tipis',
                'animation' => 'fade-up',
                'supported_sections' => ['cover', 'opening', 'couple', 'events', 'gallery', 'rsvp', 'wishes', 'closing'],
                'default_palette' => 'Utama',
                'palettes' => [[
                    'name' => 'Utama',
                    'bg' => '#F7F5EF',
                    'surface' => '#FFFFFF',
                    'text' => '#2B2F2A',
                    'muted' => '#5F6A5C',
                    'primary' => '#44603F',
                    'onPrimary' => '#FFFFFF',
                    'accent' => '#B08D4A',
                ]],
            ],
            'preview_path' => null,
            'price_idr' => 0,
            'is_active' => true,
            'version' => 1,
            'sort_order' => fake()->numberBetween(1, 10),
        ];
    }
}
