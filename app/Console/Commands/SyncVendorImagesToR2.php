<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class SyncVendorImagesToR2 extends Command
{
    protected $signature = 'storage:sync-vendor-images-to-r2 {--execute : Copy files to the R2 public bucket}';

    protected $description = 'Copy existing vendor catalog images to the R2 public bucket';

    public function handle(): int
    {
        $source = Storage::disk('public');
        $files = $source->allFiles('vendor-catalog');

        if ($files === []) {
            $this->info('No vendor catalog images found on local storage.');

            return self::SUCCESS;
        }

        if (! $this->option('execute')) {
            $this->info(count($files).' vendor catalog image(s) found; no files were copied.');
            $this->comment('Run again with --execute after configuring R2 to copy and verify them.');

            return self::SUCCESS;
        }

        if (! $this->hasCompleteR2Configuration()) {
            $this->error('R2 configuration is incomplete. Check the R2_* values in the local environment file.');

            return self::FAILURE;
        }

        if (config('filesystems.disks.r2_public.bucket') === config('filesystems.disks.r2_private.bucket')) {
            $this->error('The public and private R2 buckets must be different.');

            return self::FAILURE;
        }

        $destination = Storage::disk('r2_public');
        $pathMap = [];

        foreach ($files as $path) {
            $stream = $source->readStream($path);
            if (! is_resource($stream)) {
                throw new RuntimeException("Unable to read local vendor image: {$path}");
            }

            $targetPath = 'public/vendors/'.substr($path, strlen('vendor-catalog/'));

            try {
                if (! $destination->put($targetPath, $stream)) {
                    throw new RuntimeException("Unable to copy vendor image to R2: {$path}");
                }
            } finally {
                fclose($stream);
            }

            if ($destination->size($targetPath) !== $source->size($path)) {
                throw new RuntimeException("R2 image size verification failed: {$path}");
            }

            if (! $source->copy($path, $targetPath)) {
                throw new RuntimeException("Unable to retain a local copy at the new vendor image path: {$targetPath}");
            }

            $pathMap[$path] = $targetPath;
            $this->line("Copied and verified {$path} as {$targetPath}");
        }

        DB::transaction(function () use ($pathMap): void {
            foreach ($pathMap as $oldPath => $newPath) {
                DB::table('vendor_catalog')
                    ->where('image_path', $oldPath)
                    ->update(['image_path' => $newPath]);
            }
        });

        $this->info('All vendor images were copied and verified; database paths were updated and local originals were retained.');

        return self::SUCCESS;
    }

    private function hasCompleteR2Configuration(): bool
    {
        $required = [
            config('filesystems.disks.r2_public.key'),
            config('filesystems.disks.r2_public.secret'),
            config('filesystems.disks.r2_public.bucket'),
            config('filesystems.disks.r2_private.bucket'),
            config('filesystems.disks.r2_public.endpoint'),
            config('filesystems.disks.r2_public.url'),
        ];

        if (in_array(null, $required, true) || in_array('', $required, true)) {
            return false;
        }

        $endpoint = config('filesystems.disks.r2_public.endpoint');
        $publicUrl = config('filesystems.disks.r2_public.url');

        return filter_var($endpoint, FILTER_VALIDATE_URL) !== false
            && parse_url($endpoint, PHP_URL_SCHEME) === 'https'
            && filter_var($publicUrl, FILTER_VALIDATE_URL) !== false
            && parse_url($publicUrl, PHP_URL_SCHEME) === 'https';
    }
}
