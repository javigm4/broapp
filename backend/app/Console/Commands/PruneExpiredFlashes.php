<?php

namespace App\Console\Commands;

use App\Models\Flash;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Flashes are meant to disappear after 24h like any story feed — this is what
 * actually enforces that: the API already hides expired rows (see
 * FlashController::index), but the row and its uploaded image stick around
 * until this runs and removes them for good.
 */
class PruneExpiredFlashes extends Command
{
    protected $signature = 'flashes:prune';

    protected $description = 'Delete flashes older than 24h, including their uploaded images';

    public function handle(): int
    {
        $disk = filled(config('filesystems.disks.r2.key')) ? 'r2' : 'public';
        $prefix = rtrim(Storage::disk($disk)->url(''), '/').'/';

        $expired = Flash::where('expires_at', '<=', now())->get();

        foreach ($expired as $flash) {
            if (Str::startsWith($flash->image_url, $prefix)) {
                $path = Str::after($flash->image_url, $prefix);

                try {
                    Storage::disk($disk)->delete($path);
                } catch (\Throwable) {
                    // Best-effort: a missing/unreachable file must never block
                    // deleting the row itself.
                }
            }

            $flash->delete();
        }

        $this->info("Pruned {$expired->count()} expired flash(es).");

        return self::SUCCESS;
    }
}
