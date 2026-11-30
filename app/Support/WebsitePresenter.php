<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;

class WebsitePresenter
{
    public function __construct(private CataloguePresenter $catalogue) {}

    public function area(BusinessArea $area): array
    {
        return [
            'title' => $area->name,
            'summary' => $area->summary,
            'url' => route('website.areas.show', $area->slug),
        ];
    }

    public function project(Project $project, bool $preview = false): array
    {
        $images = $project->images->map(fn (MediaFile $image) => [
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
            'cover' => $images->first(),
            'images' => $images,

        ];
    }

    public function post(Post $post, bool $preview = false): array
    {
        return [
            'title' => $post->title,
            'summary' => $post->summary,
            'url' => route('website.posts.show', $post->slug),
            'date' => $post->published_at?->copy()->tz(config('bani.display_timezone'))->format('d/m/Y'),
            'cover' => $post->coverFile ? [
                'url' => $preview
                    ? route('staff.content.posts.media', ['id' => $post->id, 'file' => $post->coverFile->id])
                    : route('website.posts.media', $post->slug),
                'alt' => $post->coverFile->alt_text ?: $post->title,
            ] : null,
        ];
    }

    public function article(BusinessArea|Project|Post|Page $record, bool $preview = false): array
    {
        $data = match (true) {
            $record instanceof BusinessArea => $this->area($record),
            $record instanceof Project => $this->project($record, $preview),
            $record instanceof Post => $this->post($record, $preview),
            default => ['title' => $record->title],
        };

        if ($record instanceof Project) {
            $data += [
                'scope' => $record->bani_scope,
                'location' => $record->location,
                'areas' => $record->areas->where('status', 'published')->map(fn (BusinessArea $area) => $this->area($area)),
            ];
        }

        return $data + [
            'bodyHtml' => $this->catalogue->cleanBody($record->body ?? ''),
            'previewStatus' => $preview ? $record->status : null,
        ];
    }
}
