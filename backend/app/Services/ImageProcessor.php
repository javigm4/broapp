<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Shared by MediaController (brand-new uploads) and the ResizeExistingPhotos backfill command
 * (everything already on disk from before this existed) — same logic either way: strip EXIF/GPS,
 * bake in the orientation the EXIF tag described, and cap the longest side at MAX_DIMENSION so a
 * 12-50MP phone photo doesn't choke mobile Safari when several show up in a feed/album grid at once.
 */
class ImageProcessor
{
    public const STRIPPABLE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];

    private const MAX_DIMENSION = 1600;

    /** @return bool whether the stored file was actually rewritten (false = already fine, or unreadable/skipped). */
    public function process(string $disk, string $path, string $extension): bool
    {
        if (! in_array($extension, self::STRIPPABLE_EXTENSIONS, true)) {
            return false;
        }

        $contents = Storage::disk($disk)->get($path);
        if ($contents === null) {
            return false;
        }

        $orientation = $extension === 'jpg' || $extension === 'jpeg'
            ? $this->readOrientation($contents)
            : 1;

        $image = @imagecreatefromstring($contents);
        if ($image === false) {
            return false; // Unreadable/corrupt — leave the original upload alone rather than destroy it.
        }

        $originalWidth = imagesx($image);
        $originalHeight = imagesy($image);
        $needsReorient = $orientation !== 1;

        $image = $this->applyOrientation($image, $orientation);
        $image = $this->resizeIfNeeded($image);
        $resized = max($originalWidth, $originalHeight) > self::MAX_DIMENSION;

        if (! $needsReorient && ! $resized) {
            // Nothing to change (common for images already processed by a previous run/upload) —
            // skip the re-encode+write entirely rather than silently re-compressing for no reason.
            imagedestroy($image);

            return false;
        }

        ob_start();
        match ($extension) {
            'png' => imagepng($image),
            'webp' => imagewebp($image, quality: 90),
            default => imagejpeg($image, quality: 90),
        };
        $reEncoded = ob_get_clean();
        imagedestroy($image);

        if ($reEncoded === false || $reEncoded === '') {
            return false;
        }

        Storage::disk($disk)->put($path, $reEncoded);

        return true;
    }

    private function readOrientation(string $jpegContents): int
    {
        if (! function_exists('exif_read_data')) {
            return 1; // PHP built without ext-exif — treat as already upright rather than crash.
        }

        $data = @exif_read_data('data://image/jpeg;base64,'.base64_encode($jpegContents));

        return (int) ($data['Orientation'] ?? 1);
    }

    /** @param \GdImage $image */
    private function applyOrientation(\GdImage $image, int $orientation): \GdImage
    {
        $image = match ($orientation) {
            3, 4 => imagerotate($image, 180, 0),
            5, 6 => imagerotate($image, 270, 0),
            7, 8 => imagerotate($image, 90, 0),
            default => $image,
        };

        if (in_array($orientation, [2, 4, 5, 7], true)) {
            imageflip($image, IMG_FLIP_HORIZONTAL);
        }

        return $image;
    }

    /** @param \GdImage $image */
    private function resizeIfNeeded(\GdImage $image): \GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $longestSide = max($width, $height);

        if ($longestSide <= self::MAX_DIMENSION) {
            return $image;
        }

        $scale = self::MAX_DIMENSION / $longestSide;
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($resized, false);
        imagesavealpha($resized, true);

        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($image);

        return $resized;
    }
}
