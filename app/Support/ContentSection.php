<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;

enum ContentSection: string
{
    case Areas = 'areas';
    case Projects = 'projects';
    case Posts = 'posts';
    case Pages = 'pages';

    public function label(): string
    {
        return match ($this) {
            self::Areas => 'Lĩnh vực',
            self::Projects => 'Dự án',
            self::Posts => 'Tin tức',
            self::Pages => 'Giới thiệu',
        };
    }

    public function model(): string
    {
        return match ($this) {
            self::Areas => BusinessArea::class,
            self::Projects => Project::class,
            self::Posts => Post::class,
            self::Pages => Page::class,
        };
    }

    public function titleField(): string
    {
        return $this === self::Areas ? 'name' : 'title';
    }

    public function hasArticleImages(): bool
    {
        return $this === self::Pages || $this === self::Areas;
    }

    public function hasCoverUpload(): bool
    {
        return $this === self::Areas || $this === self::Posts;
    }

    public function route(string $action, mixed $parameters = []): string
    {
        return route('staff.content.'.$this->value.'.'.$action, $parameters);
    }
}
