<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\MediaFile;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use App\Support\SiteMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_area_cover_is_private_until_publication_and_can_be_replaced_or_removed(): void
    {
        $disk = Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $fields = ['name' => 'Bê tông khí chưng áp', 'slug' => 'be-tong-khi-chung-ap', 'summary' => 'Mô tả lĩnh vực', 'body' => 'Nội dung lĩnh vực', 'sort_order' => 0];
        $imageUrl = '/linh-vuc/be-tong-khi-chung-ap/anh';

        $this->actingAs($sales)->post('/quan-tri/linh-vuc', $fields)->assertForbidden();
        $this->actingAs($editor)->post('/quan-tri/linh-vuc', $fields + ['cover' => $this->upload('linh-vuc.jpg')])->assertStatus(303);
        $area = BusinessArea::sole();
        $original = $area->coverFile;
        $edit = '/quan-tri/linh-vuc/'.$area->id;
        $this->get($imageUrl)->assertNotFound();
        $this->get($edit.'/anh/'.$original->id)->assertOk();
        $this->get($edit.'/xem-truoc')->assertOk()->assertSee($edit.'/anh/'.$original->id, false);
        $this->post($edit.'/xuat-ban')->assertStatus(303);
        foreach (['/', '/linh-vuc', '/linh-vuc/be-tong-khi-chung-ap'] as $page) {
            $this->get($page)->assertOk()->assertSee('src="'.url($imageUrl).'"', false);
        }
        $this->get($imageUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $this->post($edit, array_replace($fields, ['body' => '', 'remove_cover' => 1]))->assertSessionHasErrors('body');
        $this->assertSame($original->id, $area->refresh()->cover_file_id);
        $disk->assertExists($original->storage_path);
        $this->post($edit, $fields + ['cover' => $this->upload('linh-vuc-moi.jpg')])->assertStatus(303);
        $replacement = $area->refresh()->coverFile;
        $this->assertSame('linh-vuc-moi.jpg', $replacement->original_name);
        $disk->assertMissing($original->storage_path);
        $this->get($imageUrl)->assertOk();

        $this->post($edit, $fields + ['remove_cover' => 1])->assertStatus(303);
        $this->assertNull($area->refresh()->cover_file_id);
        $disk->assertMissing($replacement->storage_path);
        $this->get($imageUrl)->assertNotFound();
        $this->app->instance('env', 'local');
        foreach (['/linh-vuc', '/linh-vuc/be-tong-khi-chung-ap', $edit.'/xem-truoc'] as $page) {
            $this->get($page)->assertOk()->assertSee('Ảnh minh họa')
                ->assertSee('src="'.asset('illustrations/stitch-aac-installation.jpg').'"', false);
        }
        $this->app->instance('env', 'production');
        foreach (['/linh-vuc', '/linh-vuc/be-tong-khi-chung-ap', $edit.'/xem-truoc'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('stitch-aac-installation.jpg', false);
        }
    }

    public function test_projects_keep_gallery_order_separate_from_cover_and_fall_back_when_the_cover_is_removed(): void
    {
        $disk = Storage::fake('local');
        $area = BusinessArea::create(['name' => 'Mỹ thuật', 'slug' => 'my-thuat', 'status' => 'published']);
        $project = Project::create(['title' => 'Dự án thử', 'slug' => 'du-an-thu', 'status' => 'published']);
        $other = Project::create(['title' => 'Dự án khác', 'slug' => 'du-an-khac']);
        $project->areas()->attach($area);
        $first = $this->stored('anh-dau.jpg');
        $second = $this->stored('anh-thu-hai.jpg');
        $foreign = $this->stored('khong-thuoc-du-an.jpg');
        $project->images()->attach([
            $first->id => ['sort_order' => 2, 'caption' => 'Thứ tự cũ đầu tiên'],
            $second->id => ['sort_order' => 8, 'caption' => 'Thứ tự cũ thứ hai'],
        ]);
        $other->images()->attach([$first->id, $foreign->id]);
        $public = '/du-an/'.$project->slug;
        $firstUrl = url($public.'/anh/'.$first->id);
        $secondUrl = url($public.'/anh/'.$second->id);
        $edit = '/quan-tri/du-an/'.$project->id;
        $fields = ['title' => $project->title, 'slug' => $project->slug, 'summary' => 'Mô tả dự án', 'bani_scope' => 'Hạng mục kiểm thử', 'area_ids' => [$area->id]];

        $this->get('/du-an')->assertOk()->assertSee('src="'.$firstUrl.'"', false);
        $this->get($public)->assertOk()->assertSeeInOrder(['Thứ tự cũ đầu tiên', 'Thứ tự cũ thứ hai']);
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post($edit, $fields + [
            'cover_image_id' => $first->id,
            'gallery' => [$first->id => ['sort_order' => 9, 'caption' => 'Chú thích A'], $second->id => ['sort_order' => 1, 'caption' => 'Chú thích B']],
            'images' => [$this->upload('anh-them.jpg')],
        ])->assertStatus(303);
        $this->get('/')->assertOk()->assertSee('src="'.$firstUrl.'"', false);
        $this->get('/du-an')->assertOk()->assertSee('src="'.$firstUrl.'"', false);
        $this->get($public)->assertOk()->assertSeeInOrder(['Chú thích B', 'Chú thích A']);
        $this->get($edit.'/xem-truoc')->assertOk()->assertSeeInOrder(['Chú thích B', 'Chú thích A']);
        $this->assertSame(3, $project->images()->count());

        $files = $disk->allFiles();
        $this->post($edit, $fields + ['cover_image_id' => $foreign->id, 'remove_images' => [$first->id], 'images' => [$this->upload('khong-luu.jpg')]])
            ->assertSessionHasErrors('cover_image_id');
        $this->post($edit, $fields + ['gallery' => [$foreign->id => ['sort_order' => 0]]])->assertSessionHasErrors('gallery');
        $this->assertSame($files, $disk->allFiles());
        $this->assertSame($first->id, $project->refresh()->cover_file_id);

        $this->post($edit, $fields + ['cover_image_id' => $first->id, 'remove_images' => [$first->id]])->assertStatus(303);
        $this->assertNull($project->refresh()->cover_file_id);
        $this->get($firstUrl)->assertNotFound();
        $this->get('/du-an')->assertSee('src="'.$secondUrl.'"', false)->assertDontSee('src="'.$firstUrl.'"', false);
        $this->assertTrue($other->images()->whereKey($first->id)->exists());
        $disk->assertExists($first->storage_path);
        $this->post($edit, $fields + ['remove_images' => $project->images()->pluck('media_files.id')->all()])->assertStatus(303);
        $this->get($public)->assertOk()->assertSee('Chưa có ảnh');
        $this->get('/du-an')->assertOk()->assertSee('Chưa có ảnh');
    }

    public function test_project_article_image_must_belong_to_the_project_and_be_removed_from_the_body_before_deleting_the_file(): void
    {
        $disk = Storage::fake('local');
        $image = $this->stored('anh-chen.jpg');
        $other = $this->stored('anh-du-an-khac.jpg');
        $project = Project::create(['title' => 'Bài dự án', 'slug' => 'bai-du-an']);
        $project->images()->attach($image);
        $marker = '<figure data-project-image="'.$image->id.'"></figure>';
        $project->update(['body' => $marker]);
        $fields = ['title' => $project->title, 'slug' => $project->slug];
        $edit = '/quan-tri/du-an/'.$project->id;

        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->post($edit, $fields + ['body' => 'Thay nội dung'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->post($edit, $fields + [
                'body' => '<figure data-project-image="'.$other->id.'"></figure>',
                'project_cover' => $this->upload('bia-khong-luu.jpg'),
            ])->assertSessionHasErrors('body');
        $this->post($edit, $fields + ['body' => $marker, 'remove_images' => [$image->id]])
            ->assertSessionHasErrors('body');
        $disk->assertExists([$image->storage_path, $other->storage_path]);
        $this->assertCount(2, $disk->allFiles());
        $this->assertSame($marker, $project->refresh()->body);

        $this->post($edit, $fields + ['body' => '<p>Ảnh đã được gỡ khỏi bài.</p>', 'remove_images' => [$image->id]])
            ->assertStatus(303);
        $disk->assertMissing($image->storage_path);
        $disk->assertExists($other->storage_path);
    }

    public function test_news_rejects_conflicting_or_failed_edits_and_removes_only_its_own_reference(): void
    {
        $disk = Storage::fake('local');
        $cover = $this->stored('anh-tin-va-linh-vuc.jpg');
        $area = BusinessArea::create(['name' => 'Bất động sản', 'slug' => 'bat-dong-san', 'status' => 'published']);
        $area->cover_file_id = $cover->id;
        $area->save();
        $fields = ['title' => 'Tin thử', 'slug' => 'tin-thu', 'summary' => 'Mô tả tin', 'body' => 'Nội dung tin'];
        $post = Post::create($fields + ['status' => 'published', 'cover_file_id' => $cover->id]);
        $edit = '/quan-tri/tin-tuc/'.$post->id;
        $this->actingAs(User::factory()->create(['role' => 'sales']))->post($edit, $fields + ['remove_cover' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'editor']))->post($edit, $fields + ['remove_cover' => 1, 'cover' => $this->upload('xung-dot.jpg')])
            ->assertSessionHasErrors('cover');
        $this->post($edit, array_replace($fields, ['body' => '', 'cover' => $this->upload('luu-loi.jpg')]))->assertSessionHasErrors('body');
        $this->get('/tin-tuc/tin-thu/anh')->assertOk();
        $this->assertSame($cover->id, $post->refresh()->cover_file_id);
        $this->assertSame([$cover->storage_path], $disk->allFiles());

        $this->post($edit, $fields + ['remove_cover' => 1])->assertStatus(303);
        $this->assertNull($post->refresh()->cover_file_id);
        $disk->assertExists($cover->storage_path);
        $this->get('/linh-vuc/bat-dong-san/anh')->assertOk();
        $this->get('/tin-tuc/tin-thu/anh')->assertNotFound();
        $this->get('/tin-tuc/tin-thu')->assertOk()->assertSee('Chưa có ảnh');
    }

    private function upload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('brand/bani-group.jpg')));
    }

    private function stored(string $name): MediaFile
    {
        return MediaFile::create(SiteMedia::store($this->upload($name)));
    }
}
