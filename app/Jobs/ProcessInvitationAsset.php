<?php

namespace App\Jobs;

use App\Models\InvitationAsset;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessInvitationAsset implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    /**
     * @var array<int, int>
     */
    private const WIDTHS = [480, 960, 1600];

    public function __construct(
        public string $assetId,
        public string $originalPath,
    ) {}

    public function handle(): void
    {
        $asset = InvitationAsset::withoutGlobalScopes()->find($this->assetId);

        if (! $asset) {
            return;
        }

        $originalDisk = Storage::disk('local');
        if (! $originalDisk->exists($this->originalPath)) {
            $this->markFailed($asset);

            return;
        }

        $binary = $originalDisk->get($this->originalPath);
        $tempPath = tempnam(sys_get_temp_dir(), 'invitation-');
        if ($tempPath === false) {
            throw new RuntimeException('Tidak dapat membuat file sementara.');
        }

        file_put_contents($tempPath, $binary);
        $orientation = $this->readOrientation($tempPath);
        @unlink($tempPath);

        $source = @imagecreatefromstring($binary);
        if ($source === false) {
            $this->markFailed($asset);
            $originalDisk->delete($this->originalPath);

            return;
        }

        $source = $this->applyOrientation($source, $orientation);
        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);

        $directory = $this->variantDirectory($asset);
        $variants = [];
        $storedBytes = 0;

        foreach (self::WIDTHS as $width) {
            $targetWidth = min($width, $sourceWidth);
            $targetHeight = max(1, (int) round($sourceHeight * ($targetWidth / $sourceWidth)));
            $resized = $this->resize($source, $targetWidth, $targetHeight);

            ob_start();
            $encodedSuccessfully = imagewebp($resized, null, 82);
            $encoded = (string) ob_get_clean();
            imagedestroy($resized);

            if (! $encodedSuccessfully || $encoded === '') {
                throw new RuntimeException('Tidak dapat mengubah foto ke WebP.');
            }

            $path = "{$directory}/{$width}.webp";
            if (! Storage::disk('public')->put($path, $encoded, ['visibility' => 'public'])) {
                throw new RuntimeException('Tidak dapat menyimpan foto hasil pemrosesan.');
            }

            $variants[(string) $width] = $path;
            $storedBytes += strlen($encoded);
        }

        imagedestroy($source);

        $asset->forceFill([
            'path_base' => $directory,
            'variants' => $variants,
            'width' => $sourceWidth,
            'height' => $sourceHeight,
            'bytes' => $storedBytes,
            'processing_status' => 'ready',
        ])->save();

        $originalDisk->delete($this->originalPath);
    }

    public function failed(Throwable $exception): void
    {
        $asset = InvitationAsset::withoutGlobalScopes()->find($this->assetId);

        if (! $asset) {
            return;
        }

        $directory = $this->variantDirectory($asset);
        Storage::disk('public')->delete(array_map(
            static fn (int $width): string => "{$directory}/{$width}.webp",
            self::WIDTHS,
        ));

        $this->markFailed($asset);
    }

    private function variantDirectory(InvitationAsset $asset): string
    {
        return "invitations/{$asset->wedding_id}/{$asset->invitation_id}/assets/{$asset->id}";
    }

    private function resize(\GdImage $source, int $width, int $height): \GdImage
    {
        $target = imagecreatetruecolor($width, $height);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            0,
            0,
            $width,
            $height,
            imagesx($source),
            imagesy($source),
        );

        return $target;
    }

    private function applyOrientation(\GdImage $image, int $orientation): \GdImage
    {
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);

        if ($rotated === false) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private function readOrientation(string $path): int
    {
        if (! function_exists('exif_read_data')) {
            return 1;
        }

        $exif = @exif_read_data($path);

        return (int) ($exif['Orientation'] ?? 1);
    }

    private function markFailed(InvitationAsset $asset): void
    {
        $asset->forceFill([
            'variants' => [],
            'processing_status' => 'failed',
        ])->save();
    }
}
