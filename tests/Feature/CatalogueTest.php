<?php

namespace Tests\Feature;

use App\Models\MediaFile;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Support\ResponsiveCover;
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
            ->assertSee('Sản phẩm minh họa')
            ->assertSee('href="'.$showUrl.'" class="btn btn--outline product-card__cta"', false)
            ->assertSee('href="'.$quoteUrl.'" class="btn btn--gold product-card__quote"', false)
            ->assertSee('src="'.$coverUrl.'" alt="'.$cover->alt_text.'"', false);
        $this->assertCurrentPublicMenu($listing, 'Sản phẩm');
        $this->app->instance('env', 'local');
        $this->get($showUrl)->assertOk()->assertSee('Sản phẩm minh họa')->assertSee('Ảnh minh họa')
            ->assertDontSee('product-detail__thumbnails', false);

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
        $this->get($preview.'/tep/catalogue?view=1')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');
        $this->get($public.'/tep/catalogue?view=1')->assertNotFound();
        $this->post($preview.'/xuat-ban')->assertRedirect($preview.'/sua');

        $detail = $this->get($public)->assertOk()->assertSee('Nội dung duyệt')->assertSee('Xem catalogue PDF')->assertDontSee('bad()')
            ->assertSee('form="product-quote"', false);
        $this->assertCurrentPublicMenu($detail, 'Sản phẩm');
        $this->get($public.'/tep/catalogue')->assertDownload('catalogue.pdf');
        $this->get($public.'/tep/catalogue?view=1', ['Range' => 'bytes=0-7'])->assertStatus(206)
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline')
            ->assertHeaderContains('Content-Range', 'bytes 0-7/');
        $group = $this->get('/san-pham/nhom/'.$category->slug)->assertSee('Sản phẩm mẫu');
        $this->assertCurrentPublicMenu($group, 'Sản phẩm');
        Storage::disk('local')->delete($product->catalogueFile->storage_path);
        $this->get($public)->assertOk()->assertDontSee('Xem catalogue PDF');
        $this->get($public.'/tep/catalogue?view=1')->assertNotFound();
        $this->post($preview.'/an')->assertRedirect($preview.'/sua');
        $this->get($public)->assertNotFound();
    }

    public function test_product_gallery_uploads_are_private_in_drafts_and_can_be_removed_individually(): void
    {
        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $category = ProductCategory::create(['name' => 'Phù điêu', 'slug' => 'phu-dieu']);
        $bytes = file_get_contents(public_path('illustrations/stitch-aac-closeup.jpg'));
        $upload = fn (string $filename) => UploadedFile::fake()->createWithContent($filename, $bytes);
        $fields = [
            'category_id' => $category->id, 'name' => 'Phù điêu thử bộ ảnh',
            'summary' => 'Mô tả bộ ảnh', 'body' => '<p>Nội dung giới thiệu sản phẩm.</p>',
        ];

        $this->actingAs($editor)->post('/quan-tri/san-pham', $fields + [
            'gallery_images' => [$upload('anh-1.jpg'), $upload('anh-2.jpg')],
        ])->assertStatus(303);

        $product = Product::sole();
        [$first, $second] = $product->galleryImages->all();
        $this->assertSame(['anh-1.jpg', 'anh-2.jpg'], $product->galleryImages->pluck('original_name')->all());
        $edit = '/quan-tri/san-pham/'.$product->id;
        $public = '/san-pham/'.$product->slug;
        $this->get($public.'/bo-anh/'.$first->id)->assertNotFound();
        $this->get($edit.'/bo-anh/'.$first->id)->assertOk();
        $this->get($edit.'/xem-truoc')->assertOk()->assertSee($edit.'/bo-anh/'.$second->id);

        $this->post($edit, $fields + ['remove_gallery_images' => [999999]])->assertSessionHasErrors('gallery_images');
        $this->post($edit, $fields + [
            'gallery_images' => array_map(fn ($index) => $upload('them-'.$index.'.jpg'), range(1, Product::MAX_GALLERY_IMAGES)),
        ])->assertSessionHasErrors('gallery_images');
        $this->assertDatabaseCount('product_images', 2);
        $this->assertDatabaseCount('media_files', 2);
        $this->assertCount(2, $disk->allFiles());

        $this->post($edit.'/xuat-ban')->assertRedirect($edit.'/sua');
        $this->get($public)->assertOk()->assertSeeInOrder([$public.'/bo-anh/'.$first->id, $public.'/bo-anh/'.$second->id])
            ->assertDontSee('Bảng quy cách sản phẩm');
        $this->get($public.'/bo-anh/'.$second->id)->assertOk();

        $this->post($edit, $fields + ['remove_gallery_images' => [$first->id]])->assertStatus(303);
        $this->get($public.'/bo-anh/'.$first->id)->assertNotFound();
        $this->get($public.'/bo-anh/'.$second->id)->assertOk();
        $this->get('/bao-gia?product_id='.$product->id)->assertOk()->assertSee($public.'/bo-anh/'.$second->id);
        $disk->assertMissing($first->storage_path);

        $this->delete($edit)->assertRedirect('/quan-tri/san-pham');
        $disk->assertMissing($second->storage_path);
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

        $this->actingAs($editor)->post('/quan-tri/nhom-san-pham/'.$category->id)->assertForbidden();
    }

    public function test_hiding_a_published_group_requires_confirmation_and_reopening_does_not_publish_drafts(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu']);
        $published = $category->products()->create(['name' => 'Sản phẩm công bố', 'slug' => 'cong-bo', 'status' => 'published']);
        $draft = $category->products()->create(['name' => 'Sản phẩm nháp', 'slug' => 'ban-nhap', 'status' => 'draft']);
        $edit = '/quan-tri/nhom-san-pham/'.$category->id;
        $hide = [
            'name' => $category->name, 'slug' => $category->slug, 'is_active' => 0, 'sort_order' => 0,
        ];

        $this->get('/san-pham')->assertSee($published->name)->assertDontSee($draft->name);
        $this->actingAs($admin)->post($edit, $hide + ['confirmed_product_count' => 1])->assertStatus(303)
            ->assertRedirect('/quan-tri/nhom-san-pham#nhom-'.$category->id);
        $this->assertTrue($category->refresh()->is_active);
        $this->get('/quan-tri/nhom-san-pham')->assertOk()
            ->assertSee('1 sản phẩm đang công khai sẽ bị ảnh hưởng')
            ->assertSee('Khách sẽ không mở được trang chi tiết');
        $this->post($edit, ['cancel_hide' => 1])->assertSessionMissing('categoryHideConfirmation');
        $this->assertTrue($category->refresh()->is_active);
        $this->post($edit, $hide)->assertStatus(303);
        $this->get('/quan-tri/nhom-san-pham')->assertSee('1 sản phẩm đang công khai sẽ bị ảnh hưởng');

        $category->products()->create(['name' => 'Sản phẩm vừa công bố', 'slug' => 'vua-cong-bo', 'status' => 'published']);
        $this->post($edit, $hide + ['confirmed_product_count' => 1])->assertStatus(303);
        $this->assertTrue($category->refresh()->is_active);
        $this->get('/quan-tri/nhom-san-pham')->assertSee('2 sản phẩm đang công khai sẽ bị ảnh hưởng');
        $this->get('/lien-he')->assertOk();
        $this->post($edit, $hide + ['confirmed_product_count' => 2])->assertRedirect('/quan-tri/nhom-san-pham');

        $this->assertFalse($category->refresh()->is_active);
        $this->get('/san-pham')->assertDontSee($published->name);
        $this->get('/san-pham/nhom/'.$category->slug)->assertNotFound();
        $this->get('/san-pham/'.$published->slug)->assertNotFound();

        $this->post($edit, array_replace($hide, ['is_active' => 1]))->assertRedirect('/quan-tri/nhom-san-pham');
        $this->get('/san-pham/nhom/'.$category->slug)->assertOk()->assertSee($published->name)->assertDontSee($draft->name);
        $this->get('/san-pham/'.$published->slug)->assertOk();
        $this->get('/san-pham/'.$draft->slug)->assertNotFound();
        $this->assertSame('draft', $draft->refresh()->status);

        $categoryWithDraftsOnly = ProductCategory::create(['name' => 'Nhóm nháp', 'slug' => 'nhom-nhap']);
        $categoryWithDraftsOnly->products()->create(['name' => 'Bản nháp khác', 'slug' => 'ban-nhap-khac', 'status' => 'draft']);
        $this->post('/quan-tri/nhom-san-pham/'.$categoryWithDraftsOnly->id, array_replace($hide, [
            'name' => $categoryWithDraftsOnly->name, 'slug' => $categoryWithDraftsOnly->slug,
        ]))->assertRedirect('/quan-tri/nhom-san-pham');
        $this->assertFalse($categoryWithDraftsOnly->refresh()->is_active);
    }

    public function test_product_files_can_be_kept_replaced_and_removed_independently(): void
    {
        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $admin = User::factory()->create(['role' => 'admin']);
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu']);
        $fields = ['name' => 'Sản phẩm thử', 'category_id' => $category->id, 'summary' => 'Giới thiệu thử', 'body' => 'Nội dung thử'];
        $product = $category->products()->create($fields + ['slug' => 'san-pham-thu', 'status' => 'published']);
        $edit = '/quan-tri/san-pham/'.$product->id;
        $public = '/san-pham/'.$product->slug;
        $coverBytes = file_get_contents(public_path('brand/bani-group.jpg'));
        $pdfBytes = "%PDF-1.4\n%%EOF\n";

        $this->actingAs($editor)->post($edit, $fields + [
            'cover' => UploadedFile::fake()->createWithContent('cover.jpg', $coverBytes),
            'catalogue' => UploadedFile::fake()->createWithContent('catalogue.pdf', $pdfBytes),
        ])->assertStatus(303);
        $originalCover = $product->refresh()->coverFile;
        $originalPdf = $product->catalogueFile;
        $this->get($edit.'/sua')->assertOk()->assertSee('Gỡ ảnh bìa')->assertSee('Gỡ catalogue PDF');
        $this->post($edit, $fields)->assertStatus(303);
        $this->assertSame($originalCover->id, $product->refresh()->cover_file_id);
        $this->assertSame($originalPdf->id, $product->catalogue_file_id);

        $post = Post::create(['title' => 'Tin thử', 'slug' => 'tin-thu', 'cover_file_id' => $originalCover->id]);
        $otherProduct = $category->products()->create(['name' => 'Sản phẩm khác', 'slug' => 'san-pham-khac', 'catalogue_file_id' => $originalPdf->id]);
        $this->post($edit, $fields + ['remove_cover' => 1])->assertStatus(303);
        $this->assertNull($product->refresh()->cover_file_id);
        $this->assertSame($originalCover->id, $post->refresh()->coverFile->id);
        $disk->assertExists($originalCover->storage_path);
        $this->get($public)->assertOk()->assertSee('Chưa có ảnh sản phẩm')->assertSee('Xem catalogue PDF');
        $this->get($public.'/tep/catalogue')->assertDownload('catalogue.pdf');

        $this->actingAs($admin)->post($edit, $fields + [
            'cover' => UploadedFile::fake()->createWithContent('cover-moi.jpg', $coverBytes),
            'catalogue' => UploadedFile::fake()->createWithContent('catalogue-moi.pdf', $pdfBytes),
        ])->assertStatus(303);
        $replacementCover = $product->refresh()->coverFile;
        $replacementPdf = $product->catalogueFile;
        $this->assertSame('cover-moi.jpg', $replacementCover->original_name);
        $this->assertSame('catalogue-moi.pdf', $replacementPdf->original_name);
        $this->assertSame($originalPdf->id, $otherProduct->refresh()->catalogueFile->id);
        $disk->assertExists($originalPdf->storage_path);

        $this->post($edit, $fields + ['remove_catalogue' => 1])->assertStatus(303);
        $this->assertSame($replacementCover->id, $product->refresh()->cover_file_id);
        $this->assertNull($product->catalogue_file_id);
        $disk->assertExists($replacementCover->storage_path);
        $disk->assertMissing($replacementPdf->storage_path);
        $this->get($public)->assertOk()->assertDontSee('Chưa có ảnh sản phẩm')->assertDontSee('Xem catalogue PDF');
        $this->get($public.'/tep/cover')->assertOk();
        $this->get($public.'/tep/catalogue')->assertNotFound();
    }

    public function test_public_cover_variants_follow_replacements_and_keep_originals_available(): void
    {
        if (! ResponsiveCover::available()) {
            $this->markTestSkipped('GD with WebP support is required to exercise image conversion.');
        }

        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu']);
        $fields = ['name' => 'Sản phẩm thử', 'category_id' => $category->id, 'summary' => 'Giới thiệu thử', 'body' => 'Nội dung thử'];
        $original = file_get_contents(public_path('illustrations/aac-material.jpg'));
        $disk->put('covers/legacy.jpg', $original);
        $file = MediaFile::create([
            'storage_path' => 'covers/legacy.jpg', 'original_name' => 'legacy.jpg',
            'mime_type' => 'image/jpeg', 'size_bytes' => strlen($original),
        ]);
        $product = $category->products()->create($fields + ['slug' => 'san-pham-thu', 'status' => 'published', 'cover_file_id' => $file->id]);
        $productPage = '/san-pham/'.$product->slug;
        $cover = $productPage.'/tep/cover';
        $variant = $cover.'?w=768&v='.$file->id;

        $this->get($productPage)->assertOk()->assertSee('type="image/webp"', false)->assertSee($variant);
        $this->assertSame($original, $this->get($cover)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->streamedContent());
        $optimized = $this->get($variant)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $oldVariant = $optimized->baseResponse->getFile()->getPathname();
        $this->assertSame(768, getimagesize($oldVariant)[0]);
        $this->assertLessThan(strlen($original), filesize($oldVariant));
        $this->get($variant, ['If-None-Match' => $optimized->headers->get('ETag')])->assertStatus(304);

        $edit = '/quan-tri/san-pham/'.$product->id;
        $upload = file_get_contents(public_path('brand/bani-group.jpg'));
        $this->actingAs($editor)->post($edit, $fields + [
            'cover' => UploadedFile::fake()->createWithContent('moi.jpg', $upload),
        ])->assertStatus(303);
        $replacement = $product->refresh()->coverFile;
        $newVariant = $cover.'?w=768&v='.$replacement->id;
        $disk->assertMissing($file->storage_path);
        $this->assertFileDoesNotExist($oldVariant);
        $this->get($variant)->assertNotFound();
        $this->get($newVariant)->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame($upload, $this->get($cover)->assertOk()->streamedContent());

        $this->post($edit, $fields + ['remove_cover' => 1])->assertStatus(303);
        $this->get($newVariant)->assertNotFound();
        $this->get($productPage)->assertOk()->assertSee('Chưa có ảnh sản phẩm')->assertSee('Nhận báo giá');
    }

    public function test_unconvertible_cover_still_returns_the_original_bytes(): void
    {
        $disk = Storage::fake('local');
        $disk->put('covers/legacy.jpg', 'legacy bytes');
        $file = MediaFile::create([
            'storage_path' => 'covers/legacy.jpg', 'original_name' => 'legacy.jpg', 'mime_type' => 'image/jpeg', 'size_bytes' => 12,
        ]);
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu']);
        $category->products()->create([
            'name' => 'Sản phẩm thử', 'slug' => 'san-pham-thu', 'status' => 'published', 'cover_file_id' => $file->id,
        ]);

        $response = $this->get('/san-pham/san-pham-thu/tep/cover?w=768&v='.$file->id)
            ->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->assertSame('legacy bytes', $response->streamedContent());
    }

    public function test_product_file_removal_and_new_upload_are_rolled_back_on_failed_save(): void
    {
        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $category = ProductCategory::create(['name' => 'Nhóm thử', 'slug' => 'nhom-thu']);
        $product = $category->products()->create(['name' => 'Sản phẩm thử', 'slug' => 'san-pham-thu', 'status' => 'draft']);
        $edit = '/quan-tri/san-pham/'.$product->id;
        $fields = ['name' => $product->name, 'category_id' => $category->id];
        $cover = UploadedFile::fake()->createWithContent('cover.jpg', file_get_contents(public_path('brand/bani-group.jpg')));
        $uploadPdf = fn (string $name) => UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n%%EOF\n");

        $this->actingAs($editor)->post($edit, $fields + ['cover' => $cover, 'catalogue' => $uploadPdf('cu.pdf')])->assertStatus(303);
        $old = $product->refresh()->only('cover_file_id', 'catalogue_file_id');
        $files = $disk->allFiles();

        $this->post($edit, $fields + ['remove_catalogue' => 1, 'catalogue' => $uploadPdf('xung-dot.pdf')])->assertSessionHasErrors('catalogue');
        $this->post($edit, $fields + [
            'remove_cover' => 1, 'catalogue' => $uploadPdf('moi.pdf'),
            'variants' => [['id' => 999, 'label' => 'Quy cách không thuộc sản phẩm']],
        ])->assertSessionHasErrors('variants.0.id');

        $this->assertSame($old, $product->refresh()->only('cover_file_id', 'catalogue_file_id'));
        $this->assertSame($files, $disk->allFiles());
        $this->assertDatabaseCount('media_files', 2);
        $this->get($edit.'/tep/cover')->assertOk();
        $this->get($edit.'/tep/catalogue')->assertDownload('cu.pdf');
    }
}
