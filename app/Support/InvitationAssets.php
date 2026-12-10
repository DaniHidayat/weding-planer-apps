<?php

namespace App\Support;

use App\Models\InvitationAsset;
use Illuminate\Support\Facades\Storage;

class InvitationAssets
{
    /**
     * @return array<string, mixed>
     */
    public static function snapshot(InvitationAsset $asset): array
    {
        return [
            'id' => $asset->id,
            'kind' => $asset->kind->value ?? (string) $asset->kind,
            'path_base' => $asset->path_base,
            'variants' => $asset->variants ?? [],
            'width' => $asset->width,
            'height' => $asset->height,
            'bytes' => $asset->bytes,
            'focal_x' => (float) $asset->focal_x,
            'focal_y' => (float) $asset->focal_y,
            'alt_text' => $asset->alt_text,
            'sort_order' => (int) $asset->sort_order,
        ];
    }

    /**
     * @param  array<string, mixed>  $asset
     * @return array<string, mixed>
     */
    public static function presentSnapshot(array $asset): array
    {
        $disk = Storage::disk('public');
        $variants = collect($asset['variants'] ?? [])
            ->map(fn (string $path): string => $disk->url($path))
            ->all();
        $paths = $asset['variants'] ?? [];
        $largest = is_array($paths) && $paths !== [] ? (string) max(array_keys($paths)) : null;
        $primary = $largest !== null && isset($asset['variants'][$largest])
            ? $disk->url($asset['variants'][$largest])
            : null;

        return [
            'id' => $asset['id'] ?? null,
            'kind' => $asset['kind'] ?? 'gallery',
            'kind_label' => null,
            'path_base' => $asset['path_base'] ?? null,
            'variants' => $variants,
            'url' => $primary,
            'width' => $asset['width'] ?? null,
            'height' => $asset['height'] ?? null,
            'bytes' => $asset['bytes'] ?? null,
            'focal_x' => (float) ($asset['focal_x'] ?? 0.5),
            'focal_y' => (float) ($asset['focal_y'] ?? 0.5),
            'alt_text' => $asset['alt_text'] ?? null,
            'sort_order' => (int) ($asset['sort_order'] ?? 0),
            'processing' => empty($asset['variants']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(InvitationAsset $asset): array
    {
        $disk = Storage::disk('public');
        $variants = collect($asset->variants ?? [])
            ->map(fn (string $path): string => $disk->url($path))
            ->all();

        $largest = $asset->variants
            ? (string) max(array_keys($asset->variants))
            : null;
        $primary = $largest !== null && isset($asset->variants[$largest])
            ? $disk->url($asset->variants[$largest])
            : null;

        $processingStatus = (string) ($asset->processing_status ?? 'ready');
        if ($processingStatus === 'ready' && empty($asset->variants)) {
            $processingStatus = 'processing';
        }

        return [
            'id' => $asset->id,
            'kind' => $asset->kind->value ?? (string) $asset->kind,
            'kind_label' => $asset->kind->label(),
            'path_base' => $asset->path_base,
            'variants' => $variants,
            'url' => $primary,
            'width' => $asset->width,
            'height' => $asset->height,
            'bytes' => $asset->bytes,
            'focal_x' => (float) $asset->focal_x,
            'focal_y' => (float) $asset->focal_y,
            'alt_text' => $asset->alt_text,
            'sort_order' => (int) $asset->sort_order,
            'processing_status' => $processingStatus,
            'processing' => $processingStatus === 'processing',
        ];
    }
}
