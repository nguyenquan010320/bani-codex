<?php

namespace App\Support;

use Illuminate\Support\Collection;

class PublicReview
{
    public static function enabled(): bool
    {
        return app()->isLocal();
    }

    public static function cards(string $section): Collection
    {
        if (! self::enabled()) {
            return collect();
        }

        $route = match ($section) {
            'projects' => 'website.projects.show',
            'posts' => 'website.posts.show',
        };

        return collect(config('bani-home-preview.'.$section))->map(fn (array $entry) => $entry + [
            'isIllustration' => true,
            'label' => $entry['area'] ?? $entry['category'],
            'url' => route($route, $entry['slug']),
            'cover' => ['url' => asset($entry['image']), 'alt' => 'Ảnh minh họa: '.$entry['title']],
            'bodyHtml' => '<p>'.e($entry['body']).'</p>',
        ]);
    }

    public static function about(): ?array
    {
        if (! self::enabled()) {
            return null;
        }

        $entry = config('bani-home-preview.about');

        return [
            'title' => $entry['title'],
            'bodyHtml' => '<p>'.e($entry['body']).'</p>',
            'isIllustration' => true,
        ];
    }
}
