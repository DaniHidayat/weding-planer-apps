<?php

namespace Database\Seeders;

use App\Models\InvitationTemplate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use RuntimeException;

class InvitationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $path = base_path('docs/templates.manifest.json');

        if (! File::exists($path)) {
            throw new RuntimeException("Manifest template tidak ditemukan: {$path}");
        }

        /** @var array<string, mixed> $data */
        $data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
        $templates = $data['templates'] ?? [];

        foreach ($templates as $template) {
            InvitationTemplate::query()->updateOrCreate(
                ['slug' => $template['slug']],
                [
                    'name' => $template['name'],
                    'tagline' => $template['tagline'] ?? null,
                    'culture' => $template['culture'] ?? null,
                    'tags' => $template['tags'] ?? [],
                    'manifest' => [
                        'schema_version' => $data['schema_version'] ?? 1,
                        'fonts' => $template['fonts'] ?? [],
                        'cover_variant' => $template['cover_variant'] ?? null,
                        'ornament' => $template['ornament'] ?? null,
                        'animation' => $template['animation'] ?? null,
                        'music_mood' => $template['music_mood'] ?? null,
                        'supported_sections' => $template['supported_sections'] ?? [],
                        'default_palette' => $template['default_palette'] ?? null,
                        'palettes' => $template['palettes'] ?? [],
                    ],
                    'preview_path' => $template['preview_path'] ?? null,
                    'price_idr' => (int) ($template['price_idr'] ?? 0),
                    'is_active' => (bool) ($template['is_active'] ?? true),
                    'version' => (int) ($template['version'] ?? 1),
                    'sort_order' => (int) ($template['sort_order'] ?? 0),
                ],
            );
        }
    }
}
