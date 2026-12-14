<?php

namespace App\Support;

use App\Models\MediaFile;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SiteMedia
{
    public const MAX_IMAGE_KB = 5120;

    public static function imageRules(): array
    {
        return ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB];
    }

    public static function store(UploadedFile $file): array
    {
        $path = $file->store('website', 'local');
        if ($path === false) {
            throw new RuntimeException('Không lưu được ảnh.');
        }

        return [
            'storage_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 255, ''),
            'mime_type' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
        ];
    }

    public static function image(?MediaFile $file): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->storage_path), 404);

        return $disk->response($file->storage_path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], 'inline');
    }

    public static function removeFiles(MediaFile $file): bool
    {
        try {
            $disk = Storage::disk('local');
            $removed = $disk->delete($file->storage_path) || ! $disk->exists($file->storage_path);
            ResponsiveCover::forget($file);

            if (! $removed) {
                report(new RuntimeException('Không xóa được tệp ảnh '.$file->id));
            }

            return $removed;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    public static function deleteIfUnused(int $fileId): void
    {
        try {
            $file = MediaFile::find($fileId);
            // Restrictive foreign keys protect references from every section.
            if ($file && ! $file->in_article_library && $file->delete()) {
                self::removeFiles($file);
            }
        } catch (Throwable $exception) {
            if (! ($exception instanceof QueryException && ($exception->errorInfo[0] ?? null) === '23000')) {
                report($exception);
            }
        }
    }
}
