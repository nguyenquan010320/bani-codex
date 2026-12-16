<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class WebsitePresenter
{
    public function __construct(private CataloguePresenter $catalogue) {}

    public function aboutSummary(string $body): string
    {
        $html = $this->catalogue->cleanBody($body);
        $html = preg_replace('~</(?:p|h[1-6]|li|blockquote|t[dh])>|<br\s*/?>~i', ' ', $html);
        $text = Str::squish(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $text !== '' ? Str::limit($text, 240, '…', preserveWords: true) : config('bani.company_intro');
    }

    public function area(BusinessArea $area): array
    {
        return [
            'title' => $area->name,
            'summary' => $area->summary,
            'url' => route('website.areas.show', $area->slug),
        ];
    }

    public function areaCard(BusinessArea $area, bool $preview = false): array
    {
        if ($cover = $this->areaCover($area, $preview)) {
            return $this->area($area) + ['cover' => $cover];
        }

        $project = $area->projects->first();
        $cover = $project?->images->first(fn (MediaFile $file) => Storage::disk('local')->exists($file->storage_path));

        if ($cover) {
            return $this->area($area) + ['cover' => [
                'url' => route('website.projects.media', ['slug' => $project->slug, 'file' => $cover->id]),
                'alt' => $cover->alt_text ?? '',
                'isIllustration' => PublicReview::isPublishedSample($project->slug, $project->title, $project->summary),
            ]];
        }

        $illustration = match ($area->slug) {
            'be-tong-khi-chung-ap' => 'illustrations/stitch-aac-installation.jpg',
            'bat-dong-san' => 'illustrations/stitch-real-estate.jpg',
            'noi-that', 'noi-that-kien-truc' => 'illustrations/stitch-interior.jpg',
            'my-thuat' => 'illustrations/stitch-fine-art.jpg',
            default => null,
        };

        return $this->area($area) + [
            'cover' => PublicReview::enabled() && $illustration && is_file(public_path($illustration))
                ? ['url' => asset($illustration), 'alt' => '', 'isIllustration' => true]
                : null,
        ];
    }

    private function areaCover(BusinessArea $area, bool $preview = false): ?array
    {
        $file = $area->coverFile;
        if (! $file || ! Storage::disk('local')->exists($file->storage_path)) {
            return null;
        }

        return [
            'url' => $preview
                ? route('staff.content.areas.media', ['id' => $area->id, 'file' => $file->id])
                : route('website.areas.media', $area->slug),
            'alt' => $file->alt_text ?: $area->name,
            'isIllustration' => false,
        ];
    }

    public function project(Project $project, bool $preview = false): array
    {
        $disk = Storage::disk('local');
        $images = $project->images->filter(fn (MediaFile $image) => $disk->exists($image->storage_path));
        $coverId = $images->firstWhere('id', $project->cover_file_id)?->id ?? $images->first()?->id;
        $images = $images->keyBy('id')->map(fn (MediaFile $image) => [
            'url' => $preview
                ? route('staff.content.projects.media', ['id' => $project->id, 'file' => $image->id])
                : route('website.projects.media', ['slug' => $project->slug, 'file' => $image->id]),
            'alt' => $image->alt_text ?: $project->title,
            'caption' => $image->pivot->caption,
        ]);

        return [
            'title' => $project->title,
            'summary' => $project->summary,
            'url' => route('website.projects.show', $project->slug),
            'isIllustration' => PublicReview::isPublishedSample($project->slug, $project->title, $project->summary),
            'cover' => $coverId !== null ? $images->get($coverId) : null,
            'coverId' => $coverId,
            'images' => $images,
        ];
    }

    public function post(Post $post, bool $preview = false): array
    {
        $section = $post->kind === Post::RECRUITMENT ? ContentSection::Recruitment : ContentSection::Posts;

        return [
            'title' => $post->title,
            'summary' => $post->summary,
            'url' => route('website.'.$section->value.'.show', $post->slug),
            'isIllustration' => PublicReview::isPublishedSample($post->slug, $post->title, $post->summary),
            'date' => $post->published_at?->copy()->tz(config('bani.display_timezone'))->format('d/m/Y'),
            'cover' => $post->coverFile && Storage::disk('local')->exists($post->coverFile->storage_path) ? [
                'url' => $preview
                    ? $section->route('media', ['id' => $post->id, 'file' => $post->coverFile->id])
                    : route('website.'.$section->value.'.media', $post->slug),
                'alt' => $post->coverFile->alt_text ?: $post->title,
            ] : null,
        ];
    }

    public function article(BusinessArea|Project|Post|Page $record, bool $preview = false): array
    {
        $usesArticleEditor = $record instanceof Page || $record instanceof BusinessArea
            || ($record instanceof Post && $record->kind === Post::RECRUITMENT);
        $body = $usesArticleEditor
            ? ArticleMedia::render($record, $this->catalogue->editorBody($record->body ?? ''), $preview)
            : $this->catalogue->cleanBody($record->body ?? '', projectImages: $record instanceof Project);
        $data = match (true) {
            $record instanceof BusinessArea => $this->areaCard($record, $preview),
            $record instanceof Project => $this->project($record, $preview),
            $record instanceof Post => $this->post($record, $preview),
            default => ['title' => $record->title],
        };

        if ($record instanceof BusinessArea && $data['cover'] === null) {
            unset($data['cover']);
        }

        if ($record instanceof Project) {
            $images = $data['images'];
            $placed = $images->only(ProjectArticle::imageReferences($body));
            $body = ProjectArticle::replaceImages($body, fn (string $id) => $placed->has($id)
                ? view('public.content.project-figure', ['image' => $placed->get($id)])->render()
                : '');
            $data['images'] = $images->except($placed->keys()->all());
            if ($placed->isNotEmpty()) {
                $data['showCover'] = $data['coverId'] !== null && ! $placed->has($data['coverId']);
                if ($data['showCover']) {
                    $data['images']->forget($data['coverId']);
                }
            }
            $data += [
                'scope' => $record->bani_scope,
                'location' => $record->location,
                'areas' => $record->areas->where('status', 'published')->map(fn (BusinessArea $area) => $this->area($area)),
            ];
        }

        return $data + [
            'bodyHtml' => $body,
            'usesArticleEditor' => $usesArticleEditor,
            'previewStatus' => $preview ? $record->status : null,
        ];
    }
}
