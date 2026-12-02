<?php

namespace Tests\Feature;

use App\Models\HomePageSetting;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class HomePageSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_homepage_defaults_and_edit_permissions(): void
    {
        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSee(HomePageSetting::BANNER_TITLE)
            ->assertSee('trên toàn quốc')->assertSee('Ảnh minh họa')->assertSee('Cận cảnh bề mặt bê tông khí chưng áp')
            ->assertSee('class="home-card home-about__brand"', false)
            ->assertSee('href="#san-pham"', false)->assertSee(route('inquiries.contact'))->assertSee(route('website.about'));
        $this->app->instance('env', 'testing');

        foreach (['admin', 'editor'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('staff.website.home'))
                ->assertOk()->assertSee('Đang dùng tiêu đề mặc định.')->assertSee('Đang dùng mô tả mặc định.')
                ->assertSee('Đang dùng ảnh mặc định')->assertSee('Đang dùng logo mặc định')
                ->assertSee(route('staff.website.home.banner'))->assertSee(route('staff.website.home.about'));
        }

        $this->actingAs(User::factory()->create(['role' => 'sales']))->get(route('staff.website.home'))->assertForbidden();
        $this->post(route('staff.website.home.banner'), ['banner_title' => 'Không có quyền'])->assertForbidden();
        $this->post(route('staff.website.home.about'), ['about_mode' => 'youtube'])->assertForbidden();
        $this->assertNull(HomePageSetting::current()->banner_title);
        $this->assertSame('logo', HomePageSetting::current()->about_mode);
    }

    public function test_editor_can_edit_banner_replace_and_remove_its_image(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $url = route('staff.website.home.banner');
        $this->post($url, [
            'banner_title' => 'Banner kiểm thử', 'banner_description' => 'Mô tả mới',
            'banner_image' => $this->image('banner.png'), 'banner_image_alt' => 'Ảnh banner kiểm thử',
        ])->assertRedirect(route('staff.website.home').'#sua-banner')->assertSessionHas('homepage_saved', 'banner');
        $image = HomePageSetting::current()->bannerImage;
        $src = route('home.image', ['block' => 'banner', 'file' => $image->id]);
        $disk->assertExists($image->storage_path);
        $this->get('/')->assertOk()->assertSee('Banner kiểm thử')->assertSee('Mô tả mới')
            ->assertSee($src)->assertSee('alt="Ảnh banner kiểm thử"', false);
        $this->get($src)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('staff.website.home'))->assertOk()->assertSee('banner.png')->assertSee('Banner kiểm thử');

        $this->post($url, [
            'banner_title' => 'Banner đã sửa', 'banner_image' => $this->image('moi.png'), 'remove_banner_image' => '1',
        ])->assertSessionHasErrors('banner_image');
        $this->get($src)->assertOk();
        $this->post($url, ['banner_title' => 'Banner đã sửa', 'banner_image' => $this->image('moi.png')])->assertStatus(303);
        $replacement = HomePageSetting::current()->bannerImage;
        $disk->assertMissing($image->storage_path);
        $disk->assertExists($replacement->storage_path);
        $this->get($src)->assertNotFound();

        $this->post($url, ['remove_banner_image' => '1'])->assertStatus(303);
        $disk->assertMissing($replacement->storage_path);
        $this->assertNull(HomePageSetting::current()->banner_image_id);
        $this->get('/')->assertOk()->assertSee(HomePageSetting::BANNER_TITLE)->assertDontSee('Banner đã sửa');
    }

    public function test_about_switches_between_saved_image_youtube_and_logo_without_changing_its_summary(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $about = Page::create(['slug' => Page::ABOUT_SLUG, 'title' => 'Giới thiệu thử', 'body' => 'Đây là đoạn giới thiệu đã xuất bản.', 'status' => 'published']);
        $url = route('staff.website.home.about');
        $this->post($url, ['about_mode' => 'image'])->assertSessionHasErrors('about_image');
        $this->post($url, [
            'about_mode' => 'image', 'about_image' => $this->image('gioi-thieu.png'), 'about_image_alt' => 'Nhà máy kiểm thử',
        ])->assertStatus(303);
        $image = HomePageSetting::current()->aboutImage;
        $src = route('home.image', ['block' => 'about', 'file' => $image->id]);
        $this->get($src)->assertOk();
        $this->get('/')->assertSee($src)->assertSee('alt="Nhà máy kiểm thử"', false);
        $this->get(route('staff.website.home'))->assertSee(route('staff.content.pages.edit', $about->id));

        foreach ([
            'https://youtube.com.example.test/watch?v=M7lc1UVf-VE',
            'https://www.youtube.com/watch?v[]=M7lc1UVf-VE',
            'https://www.youtube.com/channel/M7lc1UVf-VE',
            'http://youtu.be/M7lc1UVf-VE',
        ] as $invalid) {
            $this->post($url, ['about_mode' => 'youtube', 'about_video_url' => $invalid])->assertSessionHasErrors('about_video_url');
            $this->assertSame('image', HomePageSetting::current()->about_mode);
        }

        $this->post($url, ['about_mode' => 'youtube', 'about_video_url' => 'https://youtu.be/M7lc1UVf-VE?si=example'])->assertStatus(303);
        $this->get('/')->assertSee('https://www.youtube-nocookie.com/embed/M7lc1UVf-VE')
            ->assertSee('https://www.youtube.com/watch?v=M7lc1UVf-VE')->assertDontSee('si=example')
            ->assertSee('Đây là đoạn giới thiệu đã xuất bản.')->assertSee(route('website.about'));
        $this->get($src)->assertNotFound();
        $this->get(route('staff.website.home.image', ['block' => 'about', 'file' => $image->id]))->assertOk();

        $this->post($url, ['about_mode' => 'logo'])->assertStatus(303);
        $this->get('/')->assertSee('class="home-card home-about__brand"', false)->assertDontSee('youtube-nocookie.com');
        $this->post($url, ['about_mode' => 'image', 'about_image_alt' => 'Nhà máy kiểm thử'])->assertStatus(303);
        $this->get($src)->assertOk();
        $this->assertSame($image->id, HomePageSetting::current()->aboutImage->id);
    }

    public function test_failed_save_keeps_the_previous_content_and_removes_the_uncommitted_upload(): void
    {
        Exceptions::fake();
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('staff.website.home.banner');
        $this->post($url, ['banner_title' => 'Tiêu đề đã lưu', 'banner_image' => $this->image('da-luu.png')])->assertStatus(303);
        $settings = HomePageSetting::current();
        $path = $settings->bannerImage->storage_path;

        HomePageSetting::saving(fn () => throw new RuntimeException('Simulated save failure'));
        $this->post($url, ['banner_title' => 'Bản sửa chưa lưu', 'banner_image' => $this->image('chua-luu.png')])
            ->assertSessionHasErrors('homepage')->assertSessionHasInput('banner_title', 'Bản sửa chưa lưu');

        $this->assertSame('Tiêu đề đã lưu', $settings->refresh()->banner_title);
        $this->assertSame([$path], $disk->allFiles('website'));
        $this->assertDatabaseCount('media_files', 1);
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRXYAAAAASUVORK5CYII='
        ));
    }
}
