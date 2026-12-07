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

    public static function links(): array
    {
        return [
            'areas' => self::publishedLinks(self::AREAS, BusinessArea::published(), 'website.areas.show'),
            'catalogue' => self::publishedLinks(self::CATEGORIES, ProductCategory::where('is_active', true), 'catalogue.category'),
        ];
    }

    private static function publishedLinks(array $items, Builder $query, string $route): array
    {
        $records = $query->where(function (Builder $candidates) use ($items): void {
            $candidates->whereIn('slug', array_merge(...array_column($items, 'slugs')))
                ->orWhereIn('name', array_column($items, 'label'));
        })->orderBy('id')->get(['slug', 'name']);
        $links = [];

        foreach ($items as $item) {
            $match = array_intersect($item['slugs'], $records->pluck('slug')->all());
            $slug = $match === []
                ? $records->first(fn ($record) => mb_strtolower($record->name) === mb_strtolower($item['label']))?->slug
                : reset($match);
            if ($slug !== null) {
                $links[] = ['label' => $item['label'], 'url' => route($route, ['slug' => $slug])];
            }
        }

        return $links;
    }
}
