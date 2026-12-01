<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogueTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalogue_filters_products_and_links_each_card_to_its_quote(): void
    {
        $disk = Storage::fake('local');
        $cover = MediaFile::create([
            'storage_path' => 'covers/preview.jpg',
            'original_name' => 'preview.jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1,
            'alt_text' => 'Ảnh bìa dùng để kiểm thử',
        ]);
        $disk->put($cover->storage_path, 'x');
        $category = ProductCategory::create(['name' => 'Nhóm có sản phẩm', 'slug' => 'nhom-co-san-pham']);
        ProductCategory::create(['name' => 'Nhóm trống', 'slug' => 'nhom-trong']);

        $this->get('/san-pham')->assertOk()->assertSee('Chưa có sản phẩm được công bố');
        $this->get('/san-pham/nhom/nhom-trong')->assertOk()
            ->assertSee('Chưa có sản phẩm trong nhóm này')
            ->assertSee('Xem tất cả sản phẩm');

        $product = $category->products()->create([
            'name' => 'Tấm bê tông minh họa',
            'slug' => 'minh-hoa-kiem-thu',
            'status' => 'published',
            'cover_file_id' => $cover->id,
        ]);
        $showUrl = route('catalogue.show', $product->slug);
        $quoteUrl = route('inquiries.quote', ['product_id' => $product->id]);
        $coverUrl = route('catalogue.media', ['slug' => $product->slug, 'kind' => 'cover']);
        $listing = $this->get(route('catalogue.category', $category->slug))->assertOk()
            ->assertSee('1 sản phẩm')
            ->assertSee('Dữ liệu minh họa')
            ->assertSee('href="'.$showUrl.'" class="product-card__cta"', false)
            ->assertSee('href="'.$quoteUrl.'" class="btn btn--gold product-card__quote"', false)
            ->assertSee('src="'.$coverUrl.'" alt="'.$cover->alt_text.'"', false);
        $this->assertCurrentPublicMenu($listing, 'Sản phẩm');

        $disk->delete($cover->storage_path);
        $this->get('/san-pham')->assertOk()
            ->assertSee('Chưa có ảnh sản phẩm')
            ->assertDontSee('src="'.$coverUrl.'"', false);
    }

    public function test_editor_can_publish_a_product_and_only_authorized_readers_can_access_draft_media(): void
    {
        Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $category = ProductCategory::create(['name' => 'Bê tông khí chưng áp', 'slug' => 'be-tong-khi-chung-ap']);
        $pdf = UploadedFile::fake()->createWithContent('catalogue.pdf', "%PDF-1.4\n%%EOF\n");

        $this->actingAs($editor)->get('/quan-tri/san-pham/tao')->assertOk();
        $this->post('/quan-tri/san-pham', [
            'category_id' => $category->id, 'name' => 'Sản phẩm mẫu',
            'summary' => 'Mô tả đã duyệt', 'body' => '<p>Nội dung duyệt</p><script>bad()</script>',
            'catalogue' => $pdf, 'variants' => [['label' => 'Quy cách mẫu', 'unit' => 'tấm']],
        ])->assertStatus(303);

        $product = Product::sole();
        $public = '/san-pham/'.$product->slug;
        $preview = '/quan-tri/san-pham/'.$product->id;
        $this->get($public)->assertNotFound();
        $this->get($public.'/tep/catalogue')->assertNotFound();
        $this->get($preview.'/sua')->assertOk();
        $this->get($preview.'/xem-truoc')->assertOk()->assertViewHas('preview', true);
        $this->get($preview.'/tep/catalogue')->assertOk()->assertDownload('catalogue.pdf');
        $this->post($preview.'/xuat-ban')->assertRedirect($preview.'/sua');

        $detail = $this->get($public)->assertOk()->assertSee('Nội dung duyệt')->assertSee('Tải catalogue PDF')->assertDontSee('bad()')
            ->assertSee('form="product-quote"', false);
        $this->assertCurrentPublicMenu($detail, 'Sản phẩm');
        $this->get($public.'/tep/catalogue')->assertDownload('catalogue.pdf');
        $group = $this->get('/san-pham/nhom/'.$category->slug)->assertSee('Sản phẩm mẫu');
        $this->assertCurrentPublicMenu($group, 'Sản phẩm');
        Storage::disk('local')->delete($product->catalogueFile->storage_path);
        $this->get($public)->assertOk()->assertDontSee('Tải catalogue PDF');
        $this->post($preview.'/an')->assertRedirect($preview.'/sua');
        $this->get($public)->assertNotFound();
    }

    public function test_slug_is_kept_after_publication_and_category_routes_require_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $editor = User::factory()->create(['role' => 'editor']);
        $this->actingAs($editor)->get('/quan-tri/nhom-san-pham')->assertForbidden();
        $this->actingAs($admin)->get('/quan-tri/nhom-san-pham')->assertOk();
        $this->post('/quan-tri/nhom-san-pham', [
            'name' => 'Bê tông khí chưng áp', 'slug' => 'aac', 'is_active' => 1, 'sort_order' => 0,
        ])->assertStatus(303);

        $category = ProductCategory::sole();
        $product = $category->products()->create([
            'name' => 'Sản phẩm', 'slug' => 'san-pham', 'summary' => 'Mô tả đã duyệt', 'body' => 'Nội dung',
            'status' => 'published', 'published_at' => now(),
        ]);
        $this->actingAs($editor)->post('/quan-tri/san-pham/'.$product->id, [
            'category_id' => $category->id, 'name' => 'Sản phẩm mới', 'slug' => 'slug-moi',
        ])->assertSessionHasErrors('slug');

        $this->actingAs($admin)->post('/quan-tri/nhom-san-pham/'.$category->id, [
            'name' => $category->name, 'slug' => $category->slug, 'is_active' => 0, 'sort_order' => 0,
        ])->assertStatus(303);
        $this->get('/san-pham/san-pham')->assertNotFound();
    }
}
