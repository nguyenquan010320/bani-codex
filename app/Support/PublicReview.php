<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Project;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class PublicReview
{
    public static function enabled(): bool
    {
        return app()->isLocal();
    }

    public static function homeExamplesEnabled(): bool
    {
        return self::enabled()
            || (rtrim((string) config('app.url'), '/') === 'https://staging.banigroup.vn'
                && request()->getHost() === 'staging.banigroup.vn');
    }

    public static function isPublishedSample(string $slug, string $title, ?string $summary): bool
    {
        return Str::startsWith($slug, 'minh-hoa-')
            && (Str::startsWith(Str::lower($title), 'minh họa')
                || Str::contains(Str::lower($summary ?? ''), 'nội dung minh họa'));
    }

    public static function cards(string $section): Collection
    {
        $enabled = $section === 'recruitment' ? self::homeExamplesEnabled() : self::enabled();
        if (! $enabled) {
            return collect();
        }

        $route = match ($section) {
            'projects' => 'website.projects.show',
            'posts', 'recruitment' => 'website.posts.show',
        };

        $entries = collect(config('bani-home-preview.'.$section));
        $model = match ($section) {
            'projects' => Project::class,
            'recruitment' => Post::class,
            default => null,
        };
        if ($model && $entries->isNotEmpty()) {
            $reservedSlugs = $model::whereIn('slug', $entries->pluck('slug'))->pluck('slug')->all();
            $entries = $entries->whereNotIn('slug', $reservedSlugs);
        }

        return $entries->map(fn (array $entry) => $entry + [
            'isIllustration' => true,
            'label' => $entry['area'] ?? $entry['category'],
            'url' => route($route, $entry['slug']),
            'cover' => ['url' => asset($entry['image']), 'alt' => 'Ảnh minh họa: '.$entry['title']],
            'bodyHtml' => '<p>'.e($entry['body']).'</p>',
        ]);
    }
}
