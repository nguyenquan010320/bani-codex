<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ArticleMedia
{
    public const MAX_NEW_IMAGES = 20;

    public static function saveResponse(Request $request, RedirectResponse $redirect): RedirectResponse|JsonResponse
    {
        return $request->expectsJson()
            ? response()->json(['redirect' => $redirect->getTargetUrl()])
            : $redirect;
    }

    public static function rules(): array
    {
        return [
            'article_images' => ['sometimes', 'array', 'max:'.self::MAX_NEW_IMAGES],
            'article_images.*' => SiteMedia::imageRules(),
        ];
    }

    public static function store(array $files, array &$uploads): void
    {
        foreach (array_filter($files) as $key => $image) {
            if (! ProjectArticle::isPendingImage($key)) {
                throw ValidationException::withMessages(['body' => 'Chọn lại ảnh chèn trong bài.']);
            }

            $uploads[$key] = SiteMedia::store($image);
        }
    }

    public static function sync(Page|BusinessArea|Product|Post|Project $record, array $uploads, array $extraAllowedIds = []): array
    {
        $body = $record->body ?? '';
        $references = ProjectArticle::imageReferences($body);
        $pending = array_filter($references, ProjectArticle::isPendingImage(...));
        $files = Arr::where($uploads, fn (array $image, string|int $key) => ProjectArticle::isPendingImage((string) $key));
        $images = $record->articleImages();
        $existing = $images->pluck('media_files.id')->all();

        if (array_diff($pending, array_keys($files)) || array_diff(array_keys($files), $pending)) {
            // PHP silently drops every file past max_file_uploads, which reads as missing images.
            $limit = (int) ini_get('max_file_uploads');
            if ($limit > 0 && count(Arr::flatten(request()->allFiles())) >= $limit) {
                throw ValidationException::withMessages(['body' => "Máy chủ chỉ nhận tối đa {$limit} tệp mỗi lần lưu, tính cả ảnh đại diện và ảnh dự án. Hãy gỡ bớt ảnh mới, lưu lại, rồi chèn tiếp phần còn lại."]);
            }
            throw ValidationException::withMessages(['body' => 'Chọn lại tệp cho các vị trí ảnh chèn chưa được tải.']);
        }
        $added = array_values(array_diff($references, $pending, $existing, $extraAllowedIds));
        if ($added !== []) {
            $eligible = MediaFile::inArticleLibrary()->whereKey($added)->orderBy('id')->lockForUpdate()->get(['id', 'storage_path']);
            $disk = Storage::disk('local');
            if ($eligible->count() !== count($added) || $eligible->contains(fn (MediaFile $file) => ! $disk->exists($file->storage_path))) {
                throw ValidationException::withMessages(['body' => 'Ảnh chèn phải thuộc bài này hoặc có trong Thư viện ảnh. Hãy chọn lại ảnh chưa có quyền sử dụng hoặc đã mất tệp.']);
            }
        }

        $detached = array_diff($existing, $references);
        $images->detach($detached);
        $uploaded = [];
        foreach ($files as $key => $metadata) {
            $file = MediaFile::create($metadata);
            $uploaded[$key] = $file->id;
        }
        $images->attach([...$added, ...array_values($uploaded)]);
        if ($uploaded !== []) {
            $record->update(['body' => ProjectArticle::replaceImages($body, fn (string $id, string $caption) => ProjectArticle::imageMarker($uploaded[$id] ?? $id, $caption))]);
        }

        return $detached;
    }

    public static function deleteArticle(BusinessArea|Product|Post $record): void
    {
        $fileIds = DB::transaction(function () use ($record): array {
            $current = $record->newQuery()->lockForUpdate()->findOrFail($record->getKey());
            $images = $current->articleImages();
            $files = [$current->cover_file_id, ...$images->pluck('media_files.id')->all()];
            if ($current instanceof Product) {
                $files[] = $current->catalogue_file_id;
                $files = [...$files, ...$current->galleryImages()->pluck('media_files.id')->all()];
            }
            $images->detach();
            $current->delete();

            return array_unique(array_filter($files));
        }, 3);

        foreach ($fileIds as $id) {
            SiteMedia::deleteIfUnused($id);
        }
    }

    public static function render(Page|BusinessArea|Product|Post|Project $record, string $body, bool $preview = false): string
    {
        return self::renderWithImages($record, $body, $preview)['html'];
    }

    public static function renderWithImages(Page|BusinessArea|Product|Post|Project $record, string $body, bool $preview = false): array
    {
        $body = str_replace(['<table>', '</table>'], ['<div class="article-table-wrap"><table>', '</table></div>'], $body);
        $references = array_filter(ProjectArticle::imageReferences($body), fn (string $id) => ! ProjectArticle::isPendingImage($id));
        if ($references === []) {
            return ['html' => ProjectArticle::replaceImages($body, fn () => ''), 'images' => []];
        }

        $images = $record->articleImages()->whereKey($references)->get()->keyBy('id');
        if ($record instanceof Project) {
            $images = $record->images()->whereKey($references)->get()->keyBy('id')->union($images);
        }
        $disk = Storage::disk('local');

        $renderedImages = [];
        $html = ProjectArticle::replaceImages($body, function (string $id, string $caption) use ($record, $preview, $images, $disk, &$renderedImages): string {
            $file = $images->get($id);
            if (! $file || ! $disk->exists($file->storage_path)) {
                return '';
            }

            $resolvedCaption = $caption !== '' ? $caption : (string) ($file->pivot->caption ?? '');
            $image = [
                'id' => $file->id,
                'url' => self::url($record, $file->id, $preview),
                'alt' => $file->alt_text ?: ($resolvedCaption !== '' ? $resolvedCaption : ($record->title ?? $record->name)),
                'caption' => $resolvedCaption,
            ];
            $renderedImages[$id] ??= $image;

            return view('public.content.project-figure', ['image' => $image])->render();
        });

        return ['html' => $html, 'images' => array_values($renderedImages)];
    }

    public static function url(Page|BusinessArea|Product|Post|Project $record, int $file, bool $preview): string
    {
        return match (true) {
            $record instanceof Product => $preview
                ? route('staff.products.article-media', ['product' => $record->id, 'file' => $file])
                : route('catalogue.article-media', ['slug' => $record->slug, 'file' => $file]),
            $record instanceof Page => $preview
                ? ContentSection::Pages->route('media', ['id' => $record->id, 'file' => $file])
                : route('website.about.article-media', $file),
            $record instanceof Project => $preview
                ? ContentSection::Projects->route('media', ['id' => $record->id, 'file' => $file])
                : route('website.projects.media', ['slug' => $record->slug, 'file' => $file]),
            $record instanceof Post => $record->kind === Post::RECRUITMENT
                ? ($preview
                    ? ContentSection::Recruitment->route('media', ['id' => $record->id, 'file' => $file])
                    : route('website.recruitment.article-media', ['slug' => $record->slug, 'file' => $file]))
                : ($preview
                    ? ContentSection::Posts->route('media', ['id' => $record->id, 'file' => $file])
                    : route('website.posts.article-media', ['slug' => $record->slug, 'file' => $file])),
            default => $preview
                ? ContentSection::Areas->route('media', ['id' => $record->id, 'file' => $file])
                : route('website.areas.article-media', ['slug' => $record->slug, 'file' => $file]),
        };
    }
}
