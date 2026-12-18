<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class WebImageStorage
{
    private const MAX_STORED_BYTES = 1_900_000;

    public function store(UploadedFile $file, string $directory, int $maxWidth = 1600): string
    {
        $source = imagecreatefromstring($file->get());

        if ($source === false) {
            throw new RuntimeException('The uploaded image could not be processed.');
        }

        $sourceWidth = imagesx($source);
        $sourceHeight = imagesy($source);
        $targetWidth = min($sourceWidth, $maxWidth);
        $quality = 82;
        $contents = null;

        for ($attempt = 0; $attempt < 24; $attempt++) {
            $targetHeight = max(1, (int) round($sourceHeight * ($targetWidth / $sourceWidth)));
            $target = imagecreatetruecolor($targetWidth, $targetHeight);

            imagealphablending($target, false);
            imagesavealpha($target, true);
            imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $sourceWidth, $sourceHeight);

            ob_start();
            $encoded = imagewebp($target, null, $quality);
            $candidate = ob_get_clean();
            imagedestroy($target);

            if ($encoded && is_string($candidate)) {
                $contents = $candidate;
                if (strlen($contents) < self::MAX_STORED_BYTES) {
                    break;
                }
            }

            if ($quality > 50) {
                $quality -= 8;
            } elseif ($targetWidth > 320) {
                $targetWidth = max(320, (int) floor($targetWidth * 0.82));
                $quality = 72;
            } else {
                break;
            }
        }

        imagedestroy($source);

        if (! is_string($contents) || strlen($contents) >= self::MAX_STORED_BYTES) {
            throw new RuntimeException('The uploaded image could not be compressed below 2 MB.');
        }

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        if (! Storage::disk('public')->put($path, $contents)) {
            throw new RuntimeException('The uploaded image could not be saved.');
        }

        return $path;
    }
}
