<?php

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Support\SiteMedia;
use Illuminate\Http\UploadedFile;

return static function (bool $publish = false): void {
    $main = ProductCategory::firstOrCreate(['slug' => 'nhom-noi-bat-thu'], ['name' => 'Nhóm nổi bật thử', 'is_active' => true]);
    $secondary = ProductCategory::firstOrCreate(['slug' => 'nhom-noi-bat-can-an'], ['name' => 'Nhóm nổi bật cần ẩn', 'is_active' => true]);
    $area = BusinessArea::firstOrCreate(['slug' => 'be-tong-khi-chung-ap'], ['name' => 'Bê tông khí chưng áp', 'status' => 'published']);
    $images = [
        'A' => 'stitch-alc-panels.jpg', 'B' => 'stitch-aac-installation.jpg',
        'C' => 'stitch-interior.jpg', 'D' => 'stitch-aac-closeup.jpg',
        'E' => 'stitch-aac-closeup.jpg', 'F' => 'stitch-interior.jpg',
    ];
    foreach ($images as $letter => $filename) {
        $fields = [
            'status' => $publish ? 'published' : 'draft',
            'published_at' => $publish ? now() : null,
            'summary' => 'Dữ liệu minh họa dành riêng cho kiểm thử.',
            'body' => 'Nội dung minh họa dành riêng cho kiểm thử.',
        ];
        $slug = 'noi-bat-thu-'.strtolower($letter);
        $group = $letter === 'A' ? $secondary : $main;
        if ($group->products()->where('slug', $slug)->exists()) {
            continue;
        }
        $image = MediaFile::create(SiteMedia::store(new UploadedFile(
            public_path('illustrations/'.$filename), $filename, test: true,
        )));
        $group->products()->create($fields + ['slug' => $slug, 'name' => 'Sản phẩm thử '.$letter, 'cover_file_id' => $image->id]);
        $project = Project::create($fields + ['slug' => $slug, 'title' => 'Dự án thử '.$letter, 'bani_scope' => 'Hạng mục minh họa']);
        $project->areas()->attach($area);
        $project->images()->attach($image, ['sort_order' => 0]);
        Post::create($fields + ['slug' => $slug, 'title' => 'Tin tức thử '.$letter, 'cover_file_id' => $image->id]);
    }
};
