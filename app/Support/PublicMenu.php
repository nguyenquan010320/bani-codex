<?php

namespace App\Support;

use App\Models\BusinessArea;
use App\Models\ProductCategory;
use App\Models\PublicMenuSetting;
use Illuminate\Support\Facades\DB;

class PublicMenu
{
    public const ROOT = 'main';

    private const DEFAULT_CHILD_TARGETS = ['catalogue' => 'category', 'areas' => 'area'];

    private const PAGES = [
        'home' => ['Trang chủ', 'home'],
        'about' => ['Giới thiệu', 'website.about'],
        'catalogue' => ['Sản phẩm', 'catalogue.index'],
        'areas' => ['Lĩnh vực', 'website.areas'],
        'projects' => ['Dự án', 'website.projects'],
        'posts' => ['Tin tức', 'website.posts'],
        'contact' => ['Liên hệ', 'inquiries.contact'],
    ];

    public static function pageUrls(): array
    {
        return array_map(fn (array $page) => route($page[1]), self::PAGES);
    }

    public static function destinations(bool $withRecords = true): array
    {
        $pages = [];
        foreach (self::PAGES as $key => [$label, $route]) {
            $pages['page:'.$key] = ['label' => $label, 'url' => route($route), 'section' => $key];
        }

        return [
            'Trang' => $pages,
            'Lĩnh vực' => $withRecords ? BusinessArea::published()->orderBy('name')->orderBy('id')
                ->get(['id', 'name', 'slug'])->mapWithKeys(fn (BusinessArea $area) => [
                    'area:'.$area->id => ['label' => $area->name, 'url' => route('website.areas.show', $area->slug)],
                ])->all() : [],
            'Nhóm sản phẩm' => $withRecords ? ProductCategory::where('is_active', true)->orderBy('name')->orderBy('id')
                ->get(['id', 'name', 'slug'])->mapWithKeys(fn (ProductCategory $category) => [
                    'category:'.$category->id => ['label' => $category->name, 'url' => route('catalogue.category', $category->slug)],
                ])->all() : [],
        ];
    }

    public static function configured(): array
    {
        return PublicMenuSetting::findOrFail(1)->groups ?? self::defaults(PublicNavigation::links());
    }

    public static function change(callable $change): void
    {
        DB::transaction(function () use ($change): void {
            $setting = PublicMenuSetting::query()->lockForUpdate()->findOrFail(1);
            $setting->groups = $change($setting->groups ?? self::defaults(PublicNavigation::links()));
            $setting->save();
        }, 3);
    }

    public static function forPublic(bool $withRecords = true, ?array $defaultAreaLinks = null): array
    {
        $groups = $withRecords ? PublicMenuSetting::findOrFail(1)->groups : null;
        $targets = array_merge(...array_values(self::destinations($groups !== null)));

        if ($groups === null) {
            $legacy = $withRecords ? PublicNavigation::links($defaultAreaLinks) : [];
            $groups = self::defaults($legacy);
            foreach (self::DEFAULT_CHILD_TARGETS as $parent => $type) {
                foreach ($legacy[$parent] ?? [] as $entry) {
                    $targets[$type.':'.$entry['id']] = ['label' => $entry['label'], 'url' => $entry['url']];
                }
            }
        }
        $link = function (array $item) use ($targets): ?array {
            $target = $targets[$item['target']] ?? null;
            if (! $item['visible'] || $target === null) {
                return null;
            }

            return array_replace($target, ['id' => $item['id'], 'target' => $item['target'], 'label' => $item['label'] ?? $target['label']]);
        };

        $menu = [];
        foreach ($groups[self::ROOT] as $item) {
            if ($entry = $link($item)) {
                $entry['children'] = array_values(array_filter(array_map($link, $groups[$item['id']] ?? [])));
                $menu[] = $entry;
            }
        }

        return $menu;
    }

    private static function defaults(array $legacy): array
    {
        $groups = [self::ROOT => []];
        foreach (array_keys(self::PAGES) as $key) {
            $groups[self::ROOT][] = ['id' => $key, 'target' => 'page:'.$key, 'label' => null, 'visible' => true];
        }
        foreach (self::DEFAULT_CHILD_TARGETS as $parent => $type) {
            if (isset($legacy[$parent])) {
                $groups[$parent] = array_map(fn (array $entry) => [
                    'id' => $type.'-'.$entry['id'],
                    'target' => $type.':'.$entry['id'],
                    'label' => $type === 'area' ? $entry['label'] : null,
                    'visible' => true,
                ], $legacy[$parent]);
            }
        }

        return $groups;
    }
}
