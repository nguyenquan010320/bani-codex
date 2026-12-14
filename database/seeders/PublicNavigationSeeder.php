<?php

namespace Database\Seeders;

use App\Models\BusinessArea;
use App\Models\ProductCategory;
use App\Support\PublicNavigation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PublicNavigationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $nextAreaOrder = (int) BusinessArea::max('sort_order') + 1;
            foreach (PublicNavigation::AREAS as $item) {
                $matches = BusinessArea::whereIn('slug', $item['slugs'])->orWhere('name', $item['label'])->get(['slug', 'status']);
                if ($matches->isEmpty()) {
                    BusinessArea::create([
                        'name' => $item['label'],
                        'slug' => $item['slugs'][0],
                        'body' => 'Thông tin chi tiết về lĩnh vực này đang được cập nhật.',
                        'status' => 'published',
                        'published_at' => now(),
                        'sort_order' => $nextAreaOrder++,
                    ]);
                } elseif (! $matches->contains('status', 'published')) {
                    throw new RuntimeException('Lĩnh vực chưa công bố: '.$matches->pluck('slug')->implode(', '));
                }
            }

            $nextCategoryOrder = (int) ProductCategory::max('sort_order') + 1;
            foreach (PublicNavigation::CATEGORIES as $item) {
                $matches = ProductCategory::whereIn('slug', $item['slugs'])->orWhere('name', $item['label'])
                    ->orWhere('navigation_slot', $item['slugs'][0])->get(['slug', 'is_active']);
                if ($matches->isEmpty()) {
                    ProductCategory::create([
                        'name' => $item['label'],
                        'slug' => $item['slugs'][0],
                        'is_active' => true,
                        'sort_order' => $nextCategoryOrder++,
                    ]);
                } elseif (! $matches->contains('is_active', true)) {
                    throw new RuntimeException('Nhóm sản phẩm đang ẩn: '.$matches->pluck('slug')->implode(', '));
                }
            }
        });
    }
}
