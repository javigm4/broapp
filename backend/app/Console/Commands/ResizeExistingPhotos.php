<?php

namespace App\Console\Commands;

use App\Models\AlbumPhoto;
use App\Models\Flash;
use App\Models\Post;
use App\Services\ImageProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off backfill for everything uploaded before ImageProcessor existed — full-resolution phone
 * photos (12-50MP) that were never resized, which choke mobile Safari when several show up in a
 * feed/album grid at once and simply fail to render ("photos don't appear"). Re-runs are cheap:
 * ImageProcessor::process() already no-ops anything that's already within the size cap.
 */
class ResizeExistingPhotos extends Command
{
    protected $signature = 'media:resize-existing';

    protected $description = 'Resizes/re-strips every existing post, flash, and album photo that predates automatic image processing';

    public function handle(ImageProcessor $processor): int
    {
        $resized = 0;
        $skipped = 0;
        $failed = 0;

        $process = function (string $url, string $label, int $id) use ($processor, &$resized, &$skipped, &$failed) {
            $target = $this->resolveDiskAndPath($url);
            if ($target === null) {
                $this->warn("{$label} {$id}: URL doesn't match a known disk, skipping — {$url}");
                $skipped++;

                return;
            }

            [$disk, $path] = $target;
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

            try {
                $changed = $processor->process($disk, $path, $extension);
                $changed ? $resized++ : $skipped++;
                $this->line("{$label} {$id}: ".($changed ? 'resized' : 'already OK, skipped'));
            } catch (\Throwable $e) {
                $failed++;
                $this->error("{$label} {$id}: failed — {$e->getMessage()}");
            }
        };

        Post::whereNotNull('image_path')->each(fn (Post $p) => $process($p->image_path, 'post', $p->id));
        Flash::query()->each(fn (Flash $f) => $process($f->image_url, 'flash', $f->id));
        AlbumPhoto::query()->each(fn (AlbumPhoto $p) => $process($p->image_url, 'album_photo', $p->id));

        $this->info("Done — resized: {$resized}, already fine: {$skipped}, failed: {$failed}.");

        return self::SUCCESS;
    }

    /** @return array{0: string, 1: string}|null [disk, relative path] or null if the URL matches neither configured disk. */
    private function resolveDiskAndPath(string $url): ?array
    {
        foreach (['r2', 'public'] as $disk) {
            $base = rtrim((string) config("filesystems.disks.{$disk}.url"), '/');
            if ($base === '' || ! str_starts_with($url, $base.'/')) {
                continue;
            }

            $path = substr($url, strlen($base) + 1);
            if ($path !== '' && Storage::disk($disk)->exists($path)) {
                return [$disk, $path];
            }
        }

        return null;
    }
}
