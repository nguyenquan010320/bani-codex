<?php

namespace App\Support;

use App\Models\MediaFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class ResponsiveCover
{
    public const WIDTHS = [240, 480, 768, 1080, 1440];

    public static function available(): bool
    {
        return function_exists('imagewebp') && (imagetypes() & IMG_WEBP) !== 0;
    }

    public static function response(Request $request, MediaFile $file, int $width): ?BinaryFileResponse
    {
        $path = self::cachedPath($file, $width);
        if ($path === null) {
            return null;
        }

        $response = response()->file($path, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate()->setAutoEtag();
        $response->isNotModified($request);

        return $response;
    }

    public static function cachedPath(MediaFile $file, int $width): ?string
    {
        $disk = Storage::disk('local');
        $original = $disk->path($file->storage_path);
        if (! is_file($original)) {
            return null;
        }

        $directory = $disk->path(self::directory($file));
        $target = "$directory/$width.webp";

        if (is_file($target)) {
            return $target;
        }

        if (! self::available()) {
            return null;
        }

        $info = @getimagesize($original);
        // Keep oversized and unsupported originals available without decoding them on a web request.
        $memoryLimit = ini_parse_quantity(ini_get('memory_limit'));
        if (! $info || $info[0] * $info[1] > 16_000_000
            || ($memoryLimit > 0 && memory_get_usage(true) + $info[0] * $info[1] * 6 + 16_777_216 > $memoryLimit)
            || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            return null;
        }

        // Re-encoding a rotated JPEG without its orientation tag would change its appearance.
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')
            && (int) (@exif_read_data($original, 'IFD0')['Orientation'] ?? 1) !== 1) {
            return null;
        }

        if ($info[2] === IMAGETYPE_WEBP && $info[0] <= $width) {
            return null;
        }

        $bytes = @file_get_contents($original);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);
        $resized = $image === false ? false : imagescale($image, min($width, $info[0]));
        if ($resized === false || (! is_dir($directory) && ! @mkdir($directory, 0775, true) && ! is_dir($directory))) {
            return null;
        }

        imagesavealpha($resized, true);
        $temporary = @tempnam($directory, 'render-');
        if ($temporary === false) {
            return null;
        }

        try {
            $originalSize = strlen($bytes);
            if (! @imagewebp($resized, $temporary, 80)
                || ! ($size = filesize($temporary)) || $size >= $originalSize) {
                return null;
            }

            // Publish only complete conversions. Another request may have produced this size first.
            if (! is_file($original) || (! @rename($temporary, $target) && ! is_file($target))) {
                return null;
            }

            return $target;
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
    }

    public static function forget(MediaFile $file): void
    {
        Storage::disk('local')->deleteDirectory(self::directory($file));
    }

    private static function directory(MediaFile $file): string
    {
        return 'derived/covers/v1/'.hash('sha256', $file->storage_path);
    }
}
