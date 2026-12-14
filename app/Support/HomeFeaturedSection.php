<?php

namespace App\Support;

use App\Models\HomePageSetting;
use App\Models\Post;
use App\Models\Product;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;

enum HomeFeaturedSection: string
{
    public const LIMIT = 3;

    public const PROJECT_LIMIT = 8;

    public const POST_LIMIT = 4;

    case Products = 'san-pham';
    case Projects = 'du-an';
    case Posts = 'tin-tuc';

    public function model(): string
    {
        return match ($this) {
            self::Products => Product::class,
            self::Projects => Project::class,
            self::Posts => Post::class,
        };
    }

    public function published(): Builder
    {
        return $this === self::Posts ? ContentSection::Posts->query()->published() : $this->model()::published();
    }

    public function field(): string
    {
        return 'featured_'.str_replace('-', '_', $this->value);
    }

    public function saved(?HomePageSetting $settings): array
    {
        return $settings?->featured_items[$this->value] ?? [];
    }

    public function selectionLimit(array $saved): int
    {
        return match ($this) {
            self::Products => self::LIMIT,
            self::Projects => max(self::PROJECT_LIMIT, count($saved)),
            self::Posts => self::POST_LIMIT,
        };
    }

    public function formOptions(array $saved): array
    {
        $label = $this === self::Products ? 'name' : 'title';
        $options = $this->published()->orderBy($label)->orderBy('id')->pluck($label, 'id')->all();
        $missing = array_diff($saved, array_keys($options));
        if ($missing !== []) {
            $query = $this === self::Posts ? ContentSection::Posts->query() : $this->model()::query();
            $old = $query->whereKey($missing)->pluck($label, 'id');
            foreach ($missing as $id) {
                $options[$id] = $old->has($id) ? $old[$id].' · Không còn công khai' : "Mục #$id · Đã bị xóa";
            }
        }

        return ['items' => $options, 'hasUnavailable' => $missing !== [], 'limit' => $this->selectionLimit($saved)];
    }

    public function homepageQuery(?HomePageSetting $settings): Builder
    {
        $query = $this->published();
        $ids = array_values(array_unique(array_map('intval', $this->saved($settings))));
        if ($ids !== []) {
            $cases = [];
            foreach (array_keys($ids) as $position) {
                $cases[] = 'WHEN ? THEN '.$position;
            }

            $key = $query->getModel()->getQualifiedKeyName();
            $query->orderByRaw('CASE '.$key.' '.implode(' ', $cases).' ELSE '.count($ids).' END', $ids);
        }

        return $query;
    }
}
