<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\Inquiry;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class ArticleDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_an_area_unlinks_projects_and_keeps_shared_library_images(): void
    {
        $disk = Storage::fake('local');
        $area = BusinessArea::create(['name' => 'Thử xóa lĩnh vực', 'slug' => 'thu-xoa-linh-vuc', 'status' => 'published']);
        $project = Project::create(['title' => 'Công trình đang dùng lĩnh vực', 'slug' => 'du-an-dang-dung', 'status' => 'published']);
        $project->areas()->attach($area);
        $image = MediaFile::create([
            'storage_path' => 'website/dung-chung.webp', 'original_name' => 'dung-chung.webp',
            'mime_type' => 'image/webp', 'size_bytes' => 10, 'in_article_library' => true,
        ]);
        $disk->put($image->storage_path, 'test image');
        $area->articleImages()->attach($image);
        $this->get('/du-an/du-an-dang-dung')->assertOk();

        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->delete('/quan-tri/linh-vuc/'.$area->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->delete('/quan-tri/linh-vuc/'.$area->id)->assertRedirect('/quan-tri/linh-vuc');
        $this->assertModelMissing($area);
        $this->assertModelExists($project);
        $this->assertCount(0, $project->areas()->get());
        $this->assertDatabaseCount('article_images', 0);
        $this->assertModelExists($image);
        $disk->assertExists($image->storage_path);
        $this->get('/linh-vuc/thu-xoa-linh-vuc')->assertNotFound();
        $this->get('/du-an/du-an-dang-dung')->assertNotFound();
    }

    public function test_deleting_a_product_keeps_the_existing_quote_details_and_removes_unused_files(): void
    {
        $disk = Storage::fake('local');
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu', 'is_active' => true]);
        $catalogue = MediaFile::create([
            'storage_path' => 'catalogue/thu.pdf', 'original_name' => 'thu.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 8,
        ]);
        $disk->put($catalogue->storage_path, 'test pdf');
        $product = Product::create([
            'name' => 'Sản phẩm thử', 'slug' => 'san-pham-thu', 'status' => 'published',
            'category_id' => $category->id, 'catalogue_file_id' => $catalogue->id,
        ]);
        $variant = $product->variants()->create(['label' => 'Quy cách A']);
        $quote = Inquiry::create([
            'type' => 'quote', 'name' => 'Khách thử', 'phone' => '0900000000',
            'product_id' => $product->id, 'product_variant_id' => $variant->id,
            'product_name_snapshot' => $product->name, 'variant_label_snapshot' => $variant->label,
            'submission_token' => (string) Str::uuid(), 'submission_hash' => str_repeat('0', 64),
        ]);

        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->delete('/quan-tri/san-pham/'.$product->id)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete('/quan-tri/san-pham/'.$product->id)->assertRedirect('/quan-tri/san-pham');
        $this->assertModelMissing($product);
        $this->assertModelMissing($variant);
        $this->assertModelMissing($catalogue);
        $disk->assertMissing($catalogue->storage_path);
        $this->assertDatabaseHas('inquiries', [
            'id' => $quote->id, 'product_id' => null, 'product_variant_id' => null,
            'product_name_snapshot' => 'Sản phẩm thử', 'variant_label_snapshot' => 'Quy cách A',
        ]);
        $this->get('/quan-tri/yeu-cau/'.$quote->id)->assertOk()->assertSee('Sản phẩm thử')->assertSee('Quy cách A');
        $this->get('/san-pham/san-pham-thu')->assertNotFound();
    }

    public function test_deleting_a_news_post_removes_unused_cover_keeps_shared_library_images_and_blocks_recruitment_posts(): void
    {
        $disk = Storage::fake('local');
        $cover = MediaFile::create([
            'storage_path' => 'website/bia-tin-tuc.webp', 'original_name' => 'bia-tin-tuc.webp',
            'mime_type' => 'image/webp', 'size_bytes' => 12,
        ]);
        $libraryImage = MediaFile::create([
            'storage_path' => 'website/anh-thu-vien-tin.webp', 'original_name' => 'anh-thu-vien-tin.webp',
            'mime_type' => 'image/webp', 'size_bytes' => 14, 'in_article_library' => true,
        ]);
        $disk->put($cover->storage_path, 'cover bytes');
        $disk->put($libraryImage->storage_path, 'library bytes');

        $post = Post::create([
            'title' => 'Bài tin cần xóa', 'slug' => 'bai-tin-can-xoa',
            'summary' => 'Mô tả ngắn', 'body' => '<p>Nội dung</p>',
            'status' => 'published', 'published_at' => now(), 'cover_file_id' => $cover->id,
        ]);
        $post->articleImages()->attach($libraryImage);

        $recruitment = Post::create([
            'title' => 'Tin tuyển dụng không được xóa nhầm', 'slug' => 'tin-tuyen-dung-khong-xoa',
            'status' => 'published', 'published_at' => now(),
        ]);
        $recruitment->forceFill(['kind' => Post::RECRUITMENT])->save();

        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get('/quan-tri/tin-tuc/tao')->assertOk()->assertDontSee('Xóa bài viết');
        $this->get('/quan-tri/tin-tuc/'.$post->id.'/sua')->assertOk()
            ->assertSee('action="'.url('/quan-tri/tin-tuc/'.$post->id).'"', false)
            ->assertSee('Xóa bài viết');

        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->delete('/quan-tri/tin-tuc/'.$post->id)->assertForbidden();

        $this->actingAs($editor)->delete('/quan-tri/tin-tuc/'.$recruitment->id)->assertNotFound();
        $this->assertModelExists($recruitment);

        $this->delete('/quan-tri/tin-tuc/'.$post->id)->assertRedirect('/quan-tri/tin-tuc');
        $this->assertModelMissing($post);
        $this->assertModelMissing($cover);
        $disk->assertMissing($cover->storage_path);
        $this->assertDatabaseCount('article_images', 0);
        $this->assertModelExists($libraryImage);
        $disk->assertExists($libraryImage->storage_path);
        $this->get('/tin-tuc/bai-tin-can-xoa')->assertNotFound();
    }
}
