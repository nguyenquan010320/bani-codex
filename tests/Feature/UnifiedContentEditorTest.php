<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnifiedContentEditorTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_admin_content_sections_share_the_same_unified_article_editor(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor);

        foreach ([
            '/quan-tri/linh-vuc/tao',
            '/quan-tri/tin-tuc/tao',
            '/quan-tri/du-an/tao',
            '/quan-tri/tuyen-dung/tao',
            '/quan-tri/trang-noi-dung/tao',
            '/quan-tri/san-pham/tao',
        ] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('data-editor-captions', false)
                ->assertSee('data-article-mount', false)
                ->assertSee('Chèn ảnh từ thư viện')
                ->assertSee('Chèn bảng')
                ->assertSee('data-align="center"', false);
        }
    }

    public function test_news_article_supports_rich_formatting_tables_and_library_images(): void
    {
        $disk = Storage::fake('local');
        $image = MediaFile::create([
            'storage_path' => 'website/tin-tuc-thu-vien.webp',
            'original_name' => 'tin-tuc-thu-vien.webp',
            'mime_type' => 'image/webp',
            'size_bytes' => 16,
            'in_article_library' => true,
        ]);
        $disk->put($image->storage_path, 'webp-image-bytes');

        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $body = '<h2 style="text-align: center">Tiêu đề tin</h2>'
            .'<table><tbody><tr><th>Chỉ tiêu</th><th>Giá trị</th></tr><tr><td>Độ dày</td><td>100 mm</td></tr></tbody></table>'
            .'<figure data-project-image="'.$image->id.'" data-article-caption="Ảnh minh họa thi công"></figure>';

        $payload = [
            'title' => 'Bài tin dùng trình soạn thống nhất',
            'slug' => 'bai-tin-thong-nhat',
            'summary' => 'Tóm tắt tin tức kỹ thuật.',
            'body' => $body,
        ];

        $this->actingAs($sales)->postJson('/quan-tri/tin-tuc', $payload)->assertForbidden();
        $this->actingAs($editor)->postJson('/quan-tri/tin-tuc', $payload)
            ->assertOk()->assertJsonStructure(['redirect']);

        $post = Post::ofKind(Post::NEWS)->where('slug', 'bai-tin-thong-nhat')->sole();
        $this->assertTrue($post->articleImages()->whereKey($image->id)->exists());

        $previewImageUrl = '/quan-tri/tin-tuc/'.$post->id.'/anh/'.$image->id;
        $publicImageUrl = '/tin-tuc/bai-tin-thong-nhat/anh-noi-dung/'.$image->id;

        $this->get('/quan-tri/tin-tuc/'.$post->id.'/xem-truoc')->assertOk()
            ->assertSee('prose article-prose', false)
            ->assertSee('<h2 style="text-align: center">Tiêu đề tin</h2>', false)
            ->assertSee('class="article-table-wrap"', false)
            ->assertSee($previewImageUrl, false)
            ->assertSee('Ảnh minh họa thi công');
        $this->get($previewImageUrl)->assertOk();
        $this->get($publicImageUrl)->assertNotFound();

        $this->post('/quan-tri/tin-tuc/'.$post->id.'/xuat-ban')->assertStatus(303);
        $this->get('/tin-tuc/bai-tin-thong-nhat')->assertOk()
            ->assertSee('prose article-prose', false)
            ->assertSee('<h2 style="text-align: center">Tiêu đề tin</h2>', false)
            ->assertSee('class="article-table-wrap"', false)
            ->assertSee($publicImageUrl, false)
            ->assertSee('Ảnh minh họa thi công');
        $this->get($publicImageUrl)->assertOk();

        $this->post('/quan-tri/tin-tuc/'.$post->id.'/an')->assertStatus(303);
        $this->get($publicImageUrl)->assertNotFound();
    }

    public function test_project_article_supports_rich_formatting_tables_and_library_images(): void
    {
        $disk = Storage::fake('local');
        $area = BusinessArea::create(['name' => 'Bê tông khí chưng áp', 'slug' => 'be-tong-khi-chung-ap', 'status' => 'published']);
        $image = MediaFile::create([
            'storage_path' => 'website/du-an-thu-vien.webp',
            'original_name' => 'du-an-thu-vien.webp',
            'mime_type' => 'image/webp',
            'size_bytes' => 16,
            'in_article_library' => true,
        ]);
        $disk->put($image->storage_path, 'webp-project-bytes');

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->postJson('/quan-tri/du-an', [
            'title' => 'Công trình dùng trình soạn thống nhất',
            'slug' => 'cong-trinh-thong-nhat',
            'summary' => 'Mô tả ngắn công trình.',
            'area_ids' => [$area->id],
            'body' => '<p style="text-align: right">Ghi chú kỹ thuật</p>'
                .'<table><tbody><tr><td>Hạng mục</td><td>Vách ALC</td></tr></tbody></table>'
                .'<figure data-project-image="'.$image->id.'" data-article-caption="Ảnh thực tế công trình"></figure>',
        ])->assertOk()->assertJsonStructure(['redirect']);

        $project = Project::where('slug', 'cong-trinh-thong-nhat')->sole();
        $this->post('/quan-tri/du-an/'.$project->id.'/xuat-ban')->assertStatus(303);

        $publicImageUrl = '/du-an/cong-trinh-thong-nhat/anh/'.$image->id;
        $this->get('/du-an/cong-trinh-thong-nhat')->assertOk()
            ->assertSee('prose article-prose', false)
            ->assertSee('<p style="text-align: right">Ghi chú kỹ thuật</p>', false)
            ->assertSee('class="article-table-wrap"', false)
            ->assertSee($publicImageUrl, false)
            ->assertSee('Ảnh thực tế công trình');
        $this->get($publicImageUrl)->assertOk();
    }

    public function test_public_news_listing_matches_business_areas_layout(): void
    {
        Post::create([
            'title' => 'Bài tin cũ hơn',
            'slug' => 'bai-tin-cu-hon',
            'summary' => 'Tóm tắt bài tin cũ hơn.',
            'body' => '<p>Nội dung cũ hơn.</p>',
            'status' => 'published',
            'published_at' => now()->subDay(),
        ]);
        Post::create([
            'title' => 'Bài tin mới nhất',
            'slug' => 'bai-tin-moi-nhat',
            'summary' => 'Tóm tắt bài tin mới nhất.',
            'body' => '<p>Nội dung mới nhất.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $this->get('/tin-tuc')->assertOk()
            ->assertSee('bani-public areas-page', false)
            ->assertSee('class="areas-intro"', false)
            ->assertSee('class="container areas-list"', false)
            ->assertSee('class="areas-card areas-card--primary"', false)
            ->assertSee('class="areas-grid"', false)
            ->assertSeeInOrder(['Tin mới nhất', 'Bài tin mới nhất', 'Bài tin cũ hơn']);
    }
}
