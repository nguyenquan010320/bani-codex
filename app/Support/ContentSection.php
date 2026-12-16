<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;

enum ContentSection: string
{
    case Areas = 'areas';
    case Projects = 'projects';
    case Posts = 'posts';
    case Recruitment = 'recruitment';
    case Pages = 'pages';

    public function label(): string
    {
        return match ($this) {
            self::Areas => 'Lĩnh vực',
            self::Projects => 'Dự án',
            self::Posts => 'Tin tức',
            self::Recruitment => 'Tuyển dụng',
            self::Pages => 'Giới thiệu',
        };
    }

    public function model(): string
    {
        return match ($this) {
            self::Areas => BusinessArea::class,
            self::Projects => Project::class,
            self::Posts, self::Recruitment => Post::class,
            self::Pages => Page::class,
        };
    }

    public function query(): Builder
    {
        return match ($this) {
            self::Posts => Post::ofKind(Post::NEWS),
            self::Recruitment => Post::ofKind(Post::RECRUITMENT),
            default => $this->model()::query(),
        };
    }

    public function titleField(): string
    {
        return $this === self::Areas ? 'name' : 'title';
    }

    public function hasArticleImages(): bool
    {
        return in_array($this, [self::Pages, self::Areas, self::Recruitment], true);
    }

    public function hasCoverUpload(): bool
    {
        return in_array($this, [self::Areas, self::Posts, self::Recruitment], true);
    }

    public function route(string $action, mixed $parameters = []): string
    {
        return route('staff.content.'.$this->value.'.'.$action, $parameters);
    }
}
