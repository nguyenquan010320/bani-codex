<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\User;
use App\Support\ArticleMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArticleMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_article_image_ownership_and_failed_edits_preserve_files(): void
    {
        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $fields = [
            'name' => 'Lĩnh vực thử', 'slug' => 'linh-vuc-thu', 'sort_order' => 0,
            'summary' => 'Mô tả', 'body' => '<p>Nội dung có <u>gạch chân</u>.</p>'
                .'<figure data-project-image="new-1" data-article-caption="Ảnh &lt;b&gt;minh họa&lt;/b&gt;"></figure>',
        ];

        $this->actingAs($editor)->post('/quan-tri/linh-vuc', $fields + [
            'article_images' => ['new-1' => new UploadedFile(
                public_path('illustrations/stitch-aac-closeup.jpg'), 'anh.jpg', 'image/jpeg', null, true,
            )],
        ])->assertStatus(303);
        $area = BusinessArea::sole();
        $file = $area->articleImages()->sole();
        $edit = "/quan-tri/linh-vuc/{$area->id}";
        $public = "/linh-vuc/linh-vuc-thu/anh-noi-dung/{$file->id}";

        $this->get($edit.'/anh/'.$file->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->get($edit.'/xem-truoc')->assertOk()->assertSee('Ảnh &lt;b&gt;minh họa&lt;/b&gt;', false);
        $this->get($public)->assertNotFound();
        $this->actingAs($sales)->get($edit.'/anh/'.$file->id)->assertForbidden();
        $this->actingAs($editor)->post($edit.'/xuat-ban')->assertStatus(303);
        $this->get($public)->assertOk();
        $this->get('/linh-vuc/linh-vuc-thu')->assertSee('<u>gạch chân</u>', false);

        $this->post('/quan-tri/linh-vuc', array_replace($fields, [
            'slug' => 'linh-vuc-khac', 'body' => $area->body,
        ]))->assertSessionHasErrors('body');
        $this->assertDatabaseCount('article_images', 1);

        $this->post($edit, array_replace($fields, [
            'body' => '<p>Thay đổi chưa lưu.</p><figure data-project-image="new-2"></figure>',
        ]))->assertSessionHasErrors('body');
        $this->get($public)->assertOk();
        $disk->assertExists($file->storage_path);

        $this->post($edit.'/an')->assertStatus(303);
        $this->get($public)->assertNotFound();
        $this->post($edit, array_replace($fields, ['body' => '<p>Đã gỡ ảnh trong bài.</p>']))->assertStatus(303);
        $this->assertDatabaseCount('article_images', 0);
        $disk->assertMissing($file->storage_path);
    }

    public function test_images_rejected_by_the_server_limit_explain_it_once_in_vietnamese(): void
    {
        Storage::fake('local');
        config(['app.locale' => 'vi']);
        app()->setLocale('vi');
        $tooLarge = fn () => new UploadedFile(
            public_path('illustrations/stitch-aac-closeup.jpg'), 'anh-docs.jpg', 'image/jpeg', UPLOAD_ERR_INI_SIZE, true,
        );

        $page = $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->from('/quan-tri/linh-vuc/tao')
            ->followingRedirects()
            ->post('/quan-tri/linh-vuc', [
                'name' => 'Lĩnh vực thử', 'slug' => 'linh-vuc-thu', 'sort_order' => 0, 'summary' => 'Mô tả',
                'body' => '<p>Dán từ Docs.</p><figure data-project-image="new-1"></figure><figure data-project-image="new-2"></figure>',
                'article_images' => ['new-1' => $tooLarge(), 'new-2' => $tooLarge()],
            ])
            ->assertDontSee('validation.uploaded')
            ->assertSeeText('Không tải được tệp lên: máy chủ chỉ nhận tệp tối đa');

        // Both images fail the same way; the summary says so once.
        $this->assertSame(1, substr_count($page->getContent(), '<li>Không tải được tệp lên'));
        $this->assertDatabaseCount('business_areas', 0);
    }

    public function test_rejected_article_images_explain_the_limit_in_vietnamese(): void
    {
        Storage::fake('local');
        config(['app.locale' => 'vi']);
        app()->setLocale('vi');
        $editor = User::factory()->create(['role' => 'editor']);
        $jpeg = fn (string $name) => UploadedFile::fake()->createWithContent(
            $name, file_get_contents(public_path('illustrations/stitch-aac-closeup.jpg')),
        );
        $fields = ['name' => 'Lĩnh vực thử', 'slug' => 'linh-vuc-thu', 'sort_order' => 0, 'summary' => 'Mô tả'];
        $post = fn (array $images) => $this->actingAs($editor)->from('/quan-tri/linh-vuc/tao')->followingRedirects()
            ->post('/quan-tri/linh-vuc', $fields + [
                'body' => collect(array_keys($images))->map(fn ($key) => '<figure data-project-image="'.$key.'"></figure>')->join(''),
                'article_images' => $images,
            ]);

        $post(['new-1' => $jpeg('docs.jpg')->size(6000)])
            ->assertDontSee('validation.')
            ->assertSeeText('Mỗi ảnh trong bài có dung lượng tối đa 5 MB.');

        $tooMany = collect(range(1, ArticleMedia::MAX_NEW_IMAGES + 1))->mapWithKeys(fn ($i) => ['new-'.$i => $jpeg("anh-$i.jpg")])->all();
        $post($tooMany)
            ->assertDontSee('validation.')
            ->assertSeeText('Mỗi lần lưu chỉ nhận tối đa 20 ảnh mới trong bài.');

        // PHP keeps only the first max_file_uploads files and drops the rest without an error.
        $limit = (int) ini_get('max_file_uploads');
        $kept = collect(range(1, $limit))->mapWithKeys(fn ($i) => ['new-'.$i => $jpeg("anh-$i.jpg")])->all();
        $this->actingAs($editor)->from('/quan-tri/linh-vuc/tao')->followingRedirects()
            ->post('/quan-tri/linh-vuc', $fields + [
                'body' => collect(range(1, $limit + 1))->map(fn ($i) => '<figure data-project-image="new-'.$i.'"></figure>')->join(''),
                'article_images' => $kept,
            ])
            ->assertSeeText("Máy chủ chỉ nhận tối đa {$limit} tệp mỗi lần lưu");

        $this->assertDatabaseCount('business_areas', 0);
        $this->assertDatabaseCount('media_files', 0);
    }
}
