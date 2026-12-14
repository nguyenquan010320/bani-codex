<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\User;
use App\Support\ResponsiveCover;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleImageLibraryTest extends TestCase
{
    use RefreshDatabase;

    private const LIBRARY = '/quan-tri/thu-vien-anh';

    private function webp(string $name = 'phoi-canh.jpg'): UploadedFile
    {
        return new UploadedFile(public_path('brand/banners/interior-840.webp'), $name, 'image/jpeg', null, true);
    }

    public function test_only_staff_who_can_edit_articles_can_find_upload_or_read_library_images(): void
    {
        Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $this->actingAs($editor)->get(self::LIBRARY)->assertOk()->assertSee('Thư viện ảnh');
        $first = $this->postJson(self::LIBRARY.'/tai-len', ['image' => $this->webp()])
            ->assertCreated()->assertJsonPath('name', 'phoi-canh.webp')->json('id');
        $this->postJson(self::LIBRARY.'/tai-len', ['image' => $this->webp('noi-that.png')])
            ->assertCreated()->assertJsonPath('name', 'noi-that.webp');
        $this->getJson(self::LIBRARY.'/danh-sach?q=phoi-canh')
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $first);
        $this->get(self::LIBRARY.'/anh/'.$first)->assertOk()->assertHeader('Content-Type', 'image/webp')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->postJson(self::LIBRARY.'/tai-len', ['image' => UploadedFile::fake()->createWithContent('simulated.jpg', 'plain text')])
            ->assertUnprocessable()->assertJsonPath('errors.image.0', 'Tệp không phải ảnh JPEG, PNG hoặc WebP hợp lệ. Hãy chọn ảnh khác.');
        $this->postJson(self::LIBRARY.'/tai-len', ['image' => UploadedFile::fake()->create('lon.webp', 5121, 'image/webp')])
            ->assertUnprocessable()->assertJsonPath('errors.image.0', 'Ảnh vượt quá 5 MB. Hãy giảm dung lượng hoặc chọn tệp khác.');
        $this->assertDatabaseCount('media_files', 2);

        $this->actingAs($sales)->get(self::LIBRARY)->assertForbidden();
        $this->getJson(self::LIBRARY.'/danh-sach')->assertForbidden();
        $this->postJson(self::LIBRARY.'/tai-len', ['image' => $this->webp()])->assertForbidden();
        $this->get(self::LIBRARY.'/anh/'.$first)->assertForbidden();
        $this->postJson(self::LIBRARY.'/anh/'.$first.'/xoa')->assertForbidden();
        $this->app['auth']->guard()->logout();
        $this->getJson(self::LIBRARY.'/danh-sach')->assertUnauthorized();
        $this->postJson(self::LIBRARY.'/anh/'.$first.'/xoa')->assertUnauthorized();
        $this->get(self::LIBRARY.'/anh/'.$first)->assertRedirect('/quan-tri/dang-nhap');
    }

    public function test_library_thumbnails_keep_the_original_and_enforce_the_same_permissions(): void
    {
        Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $uploaded = $this->actingAs($editor)->postJson(self::LIBRARY.'/tai-len', ['image' => $this->webp()])->assertCreated();
        $thumbnailUrl = $uploaded->json('thumbnailUrl');
        $originalUrl = $uploaded->json('url');
        $original = file_get_contents(public_path('brand/banners/interior-840.webp'));
        $this->get($originalUrl)->assertOk()->assertStreamedContent($original);
        $thumbnail = $this->get($thumbnailUrl)->assertOk()->assertHeader('Content-Type', 'image/webp');

        if (ResponsiveCover::available()) {
            $path = $thumbnail->baseResponse->getFile()->getPathname();
            $this->assertSame(240, getimagesize($path)[0]);
            $this->assertLessThan(strlen($original), filesize($path));
            $this->get($thumbnailUrl, ['If-None-Match' => $thumbnail->headers->get('ETag')])->assertStatus(304);
        } else {
            $thumbnail->assertStreamedContent($original);
        }

        $this->actingAs(User::factory()->create(['role' => 'sales']))->get($thumbnailUrl)->assertForbidden();
        $this->app['auth']->guard()->logout();
        $this->get($thumbnailUrl)->assertRedirect('/quan-tri/dang-nhap');
        $this->actingAs($editor)->postJson($uploaded->json('deleteUrl'))->assertOk();
        $this->get($thumbnailUrl)->assertNotFound();
        if (isset($path)) {
            $this->assertFileDoesNotExist($path);
        }
    }

    public function test_library_reference_is_private_in_drafts_and_reusable_after_removal_from_one_article(): void
    {
        $disk = Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $file = MediaFile::findOrFail($this->actingAs($admin)->postJson(self::LIBRARY.'/tai-len', ['image' => $this->webp()])
            ->assertCreated()->json('id'));
        $first = $this->createArea('thu-a', $file);
        $second = $this->createArea('thu-b', $file);
        $delete = self::LIBRARY.'/anh/'.$file->id.'/xoa';
        $this->getJson(self::LIBRARY.'/danh-sach')->assertJsonPath('items.0.uses', 2);
        $this->postJson($delete)->assertConflict();
        $imageA = '/linh-vuc/thu-a/anh-noi-dung/'.$file->id;
        $imageB = '/linh-vuc/thu-b/anh-noi-dung/'.$file->id;
        $this->get($imageA)->assertNotFound();
        $this->get($imageB)->assertNotFound();
        $this->get('/quan-tri/linh-vuc/'.$first->id.'/anh/'.$file->id)->assertOk();
        $this->post('/quan-tri/linh-vuc/'.$first->id.'/xuat-ban')->assertStatus(303);
        $this->get($imageA)->assertOk();
        $this->get($imageB)->assertNotFound();
        $this->post('/quan-tri/linh-vuc/'.$second->id.'/xuat-ban')->assertStatus(303);
        $this->get($imageB)->assertOk();

        $this->post('/quan-tri/linh-vuc/'.$first->id, [
            'name' => 'Lĩnh vực thử', 'slug' => 'thu-a', 'summary' => 'Mô tả',
            'sort_order' => 0, 'body' => '<p>Đã gỡ khỏi bài thứ nhất.</p>',
        ])->assertStatus(303);
        $this->get($imageA)->assertNotFound();
        $this->get($imageB)->assertOk();
        $this->get('/linh-vuc/thu-b')->assertSeeText('Chú thích thu-b');
        $this->assertSame([$file->id], $second->articleImages()->pluck('media_files.id')->all());
        $this->postJson($delete)->assertConflict();
        $this->assertDatabaseCount('media_files', 1);
        $disk->assertExists($file->storage_path);

        $this->post('/quan-tri/linh-vuc/'.$second->id, [
            'name' => 'Lĩnh vực thử', 'slug' => 'thu-b', 'summary' => 'Mô tả',
            'sort_order' => 0, 'body' => '<p>Đã gỡ khỏi bài thứ hai.</p>',
        ])->assertStatus(303);
        $this->assertDatabaseCount('article_images', 0);
        $this->assertDatabaseCount('media_files', 1);
        $disk->assertExists($file->storage_path);
        $this->getJson(self::LIBRARY.'/danh-sach')->assertJsonPath('items.0.uses', 0);
        $this->postJson($delete)->assertOk();
        $this->assertModelMissing($file);
        $disk->assertMissing($file->storage_path);
        $this->postJson($delete)->assertNotFound();
        $this->get(self::LIBRARY.'/anh/'.$file->id)->assertNotFound();
    }

    private function createArea(string $slug, MediaFile $file): BusinessArea
    {
        $body = '<p>Đoạn trước</p><figure data-project-image="'.$file->id.'" data-article-caption="Chú thích '.$slug.'"></figure><p>Đoạn sau</p>';
        $this->postJson('/quan-tri/linh-vuc', [
            'name' => 'Lĩnh vực thử', 'slug' => $slug, 'summary' => 'Mô tả',
            'sort_order' => 0, 'body' => $body,
        ])->assertOk()->assertJsonStructure(['redirect']);

        return BusinessArea::where('slug', $slug)->sole();
    }
}
