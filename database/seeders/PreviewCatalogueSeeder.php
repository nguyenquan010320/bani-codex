<?php

namespace Database\Seeders;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PreviewCatalogueSeeder extends Seeder
{
    public function run(): void
    {
        abort_unless(app()->environment('local', 'browser-testing') && DB::connection()->getDatabaseName() === (app()->environment('local') ? 'banigroup_preview' : 'banigroup_browser_test'), 403);
        $password = getenv('BANI_PREVIEW_PASSWORD');
        abort_unless(is_string($password) && strlen($password) >= 12, 403);

        $path = 'preview/aac-material.jpg';
        if (Storage::disk('local')->missing($path)) {
            Storage::disk('local')->put($path, file_get_contents(public_path('illustrations/aac-material.jpg')));
        }
        $cover = MediaFile::firstOrCreate(['storage_path' => $path], [
            'original_name' => 'aac-material.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => Storage::disk('local')->size($path),
            'alt_text' => 'Hình minh họa khối bê tông khí chưng áp',
        ]);

        $category = ProductCategory::firstOrCreate(['slug' => 'be-tong-khi-chung-ap'], [
            'name' => 'Bê tông khí chưng áp',
            'description' => 'Danh mục sản phẩm và yêu cầu báo giá.',
            'is_active' => true,
        ]);

        foreach ([
            'minh-hoa-gach-aac' => ['Gạch bê tông khí chưng áp AAC', 'Mẫu catalogue để xem cách chọn quy cách và gửi yêu cầu báo giá.'],
            'minh-hoa-tam-be-tong-khi' => ['Tấm bê tông khí chưng áp', 'Mẫu catalogue để xem cách gửi yêu cầu ở cấp sản phẩm.'],
        ] as $slug => [$name, $summary]) {
            $product = $category->products()->firstOrCreate(['slug' => $slug], [
                'name' => $name,
                'summary' => $summary,
                'body' => '<p>Đây là dữ liệu minh họa. Thông số và tài liệu sản phẩm sẽ được bổ sung khi Bani Group cung cấp nội dung đã duyệt.</p>',
                'cover_file_id' => $slug === 'minh-hoa-gach-aac' ? $cover->id : null,
                'status' => 'published',
                'published_at' => now(),
            ]);

            if ($slug === 'minh-hoa-gach-aac') {
                if ($product->cover_file_id === null) {
                    $product->update(['cover_file_id' => $cover->id]);
                }
                foreach (['Quy cách minh họa A', 'Quy cách minh họa B'] as $index => $label) {
                    $product->variants()->firstOrCreate(['label' => $label], ['is_active' => true, 'sort_order' => $index]);
                }
            }
        }

        $areas = [
            ['be-tong-khi-chung-ap', 'Bê tông khí chưng áp', 'Xem danh mục sản phẩm, chọn quy cách nếu có và gửi yêu cầu để Bani Group liên hệ tư vấn.'],
            ['bat-dong-san', 'Bất động sản', 'Gửi nhu cầu trao đổi về lĩnh vực bất động sản.'],
            ['noi-that', 'Nội thất', 'Gửi thông tin về nhu cầu nội thất và không gian của bạn.'],
            ['my-thuat', 'Mỹ thuật', 'Liên hệ Bani Group để trao đổi về nhu cầu mỹ thuật.'],
        ];
        foreach ($areas as $index => [$slug, $name, $summary]) {
            BusinessArea::firstOrCreate(compact('slug'), [
                'name' => $name,
                'summary' => $summary,
                'body' => '<p>'.$summary.'</p>',
                'sort_order' => $index,
                'status' => 'published',
                'published_at' => now(),
            ]);
        }

        foreach (['admin' => 'Quản trị xem thử', 'sales' => 'Kinh doanh xem thử'] as $role => $name) {
            User::firstOrCreate(['email' => "$role@bani.test"], compact('name', 'role', 'password') + ['is_active' => true]);
        }
    }
}
