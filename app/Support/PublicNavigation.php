<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Builder;

class PublicNavigation
{
    public const AREAS = [
        ['label' => 'Bê tông khí chưng áp', 'slugs' => ['be-tong-khi-chung-ap']],
        ['label' => 'Nội thất & kiến trúc', 'slugs' => ['noi-that-kien-truc', 'noi-that']],
        ['label' => 'Mỹ thuật', 'slugs' => ['my-thuat']],
        ['label' => 'Bất động sản', 'slugs' => ['bat-dong-san']],
    ];

    public const CATEGORIES = [
        ['label' => 'Gạch AAC', 'slugs' => ['gach-aac']],
        ['label' => 'Tấm panel ALC', 'slugs' => ['tam-panel-alc']],
        ['label' => 'Vật tư phụ bê tông khí chưng áp', 'slugs' => ['vat-tu-phu-be-tong-khi-chung-ap']],
        ['label' => 'Nội thất', 'slugs' => ['noi-that']],
        ['label' => 'Tranh sơn mài', 'slugs' => ['tranh-son-mai']],
        ['label' => 'Phù điêu', 'slugs' => ['phu-dieu']],
        ['label' => 'Tượng', 'slugs' => ['tuong']],
        ['label' => 'Bất động sản', 'slugs' => ['bat-dong-san']],
    ];

    public static function links(?array $areaLinks = null): array
    {
        return [
            'areas' => $areaLinks ?? self::areaLinks(),
            'catalogue' => self::publishedLinks(self::CATEGORIES, ProductCategory::where('is_active', true), 'catalogue.category', useCategoryNames: true),
        ];
    }

    public static function areaLinks(): array
    {
        return self::publishedLinks(self::AREAS, BusinessArea::published(), 'website.areas.show');
    }

    public static function legacyCategorySlot(ProductCategory $category): ?string
    {
        foreach (self::CATEGORIES as $item) {
            if ($category->slug !== $item['slugs'][0]
                && mb_strtolower($category->name) === mb_strtolower($item['label'])
                && ! ProductCategory::where('navigation_slot', $item['slugs'][0])->exists()) {
                return $item['slugs'][0];
            }
        }

        return null;
    }

    private static function publishedLinks(array $items, Builder $query, string $route, bool $useCategoryNames = false): array
    {
        $slugs = array_merge(...array_column($items, 'slugs'));
        $records = $query->where(function (Builder $candidates) use ($items, $slugs, $useCategoryNames): void {
            $candidates->whereIn('slug', $slugs)->orWhereIn('name', array_column($items, 'label'));
            if ($useCategoryNames) {
                $candidates->orWhereIn('navigation_slot', $slugs);
            }
        })->orderBy('id')->get($useCategoryNames ? ['id', 'slug', 'name', 'navigation_slot'] : ['id', 'slug', 'name']);
        $links = [];

        foreach ($items as $item) {
            $match = array_intersect($item['slugs'], $records->pluck('slug')->all());
            $record = $match === [] ? null : $records->firstWhere('slug', reset($match));
            $record ??= $useCategoryNames ? $records->firstWhere('navigation_slot', $item['slugs'][0]) : null;
            $record ??= $records->first(fn ($candidate) => mb_strtolower($candidate->name) === mb_strtolower($item['label']));
            if ($record !== null) {
                $links[] = [
                    'id' => $record->id,
                    'label' => $useCategoryNames ? $record->name : $item['label'],
                    'slug' => $record->slug,
                    'url' => route($route, ['slug' => $record->slug]),
                ];
            }
        }

        return $links;
    }
}
