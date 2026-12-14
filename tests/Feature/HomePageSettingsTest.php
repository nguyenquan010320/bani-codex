<?php

namespace Tests\Feature;

use App\Models\HomeBannerSlide;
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
            ->assertSeeInOrder([
                asset('brand/banners/aac.webp'), asset('brand/banners/interior.webp'), asset('brand/banners/art.webp'),
            ], false)
            ->assertSee('class="home-card home-about__brand"', false)
            ->assertDontSee('home-hero__copy', false)->assertDontSee('home-hero__bottom', false)
            ->assertSee(route('inquiries.contact'))->assertSee(route('website.about'));
        $this->app->instance('env', 'testing');

        foreach (['admin', 'editor'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('staff.website.home'))
                ->assertOk()->assertSee('Tiêu đề trang chủ cho trình đọc màn hình')->assertSee('Slide <span data-banner-position>3</span>', false)
                ->assertSee('Đang dùng ảnh mặc định')->assertSee('Đang dùng logo mặc định')
                ->assertSee(route('staff.website.home.banner'))->assertSee(route('staff.website.home.about'));
        }

        $this->actingAs(User::factory()->create(['role' => 'sales']))->get(route('staff.website.home'))->assertForbidden();
        $this->post(route('staff.website.home.banner'), ['banner_title' => 'Không có quyền'])->assertForbidden();
        $this->post(route('staff.website.home.about'), ['about_mode' => 'youtube'])->assertForbidden();
        $this->assertNull(HomePageSetting::current()->banner_title);
        $this->assertSame('logo', HomePageSetting::current()->about_mode);
    }

    public function test_editor_can_order_slides_and_manage_each_device_image_independently(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $url = route('staff.website.home.banner');
        $this->post($url, $this->bannerData([
            'interior' => [
                'desktop' => $this->image('desktop.png'),
                'mobile' => $this->image('mobile.png'),
                'alt' => 'Ảnh nội thất kiểm thử',
            ],
        ], ['art', 'aac', 'interior']))
            ->assertRedirect(route('staff.website.home').'#sua-banner')
            ->assertSessionHas('homepage_saved', 'banner');

        $this->assertSame(['art', 'aac', 'interior'], HomeBannerSlide::orderBy('position')->pluck('slot')->all());
        $slide = HomeBannerSlide::findOrFail('interior');
        $desktop = $slide->desktopImage;
        $mobile = $slide->mobileImage;
        $desktopUrl = route('home.image', ['block' => 'banner', 'file' => $desktop->id]);
        $mobileUrl = route('home.image', ['block' => 'banner', 'file' => $mobile->id]);
        $disk->assertExists([$desktop->storage_path, $mobile->storage_path]);
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['data-hero-slide="art"', 'data-hero-slide="aac"', 'data-hero-slide="interior"'], false)
            ->assertSee($desktopUrl)->assertSee($mobileUrl)->assertSee('alt="Ảnh nội thất kiểm thử"', false)
            ->assertDontSee('home-hero__copy', false)->assertDontSee('home-hero__bottom', false);
        $this->get($desktopUrl)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get($mobileUrl)->assertOk();
        $this->get(route('staff.website.home'))->assertOk()->assertSee('desktop.png')->assertSee('mobile.png');

        $this->post($url, $this->bannerData([
            'interior' => ['desktop' => $this->image('moi.png'), 'remove_desktop' => '1'],
        ]))->assertSessionHasErrors('slides.interior.desktop');
        $this->post($url, $this->bannerData([], ['aac', 'aac', 'art']))->assertSessionHasErrors('slide_order.0');
        $this->assertSame(['art', 'aac', 'interior'], HomeBannerSlide::orderBy('position')->pluck('slot')->all());
        $this->get($desktopUrl)->assertOk();

        $this->post($url, $this->bannerData([
            'interior' => ['desktop' => $this->image('thay-desktop.png')],
        ]))->assertStatus(303);
        $replacement = $slide->refresh()->desktopImage;
        $this->assertSame($mobile->id, $slide->mobile_image_id);
        $disk->assertMissing($desktop->storage_path);
        $this->get($desktopUrl)->assertNotFound();
        $this->get($mobileUrl)->assertOk();

        $this->post($url, $this->bannerData(['interior' => ['remove_desktop' => '1']]))->assertStatus(303);
        $disk->assertMissing($replacement->storage_path);
        $this->assertNull($slide->refresh()->desktop_image_id);
        $this->assertSame($mobile->id, $slide->mobile_image_id);
        $this->get('/')->assertSee('interior-wide-1280.webp')->assertSee($mobileUrl);
    }

    public function test_replacing_a_legacy_desktop_and_mobile_reference_keeps_it_until_neither_uses_it(): void
    {
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('staff.website.home.banner');
        $this->post($url, $this->bannerData(['aac' => ['desktop' => $this->image('anh-cu.png')]]))->assertStatus(303);
        $slide = HomeBannerSlide::findOrFail('aac');
        $shared = $slide->desktopImage;
        $slide->mobile_image_id = $shared->id;
        $slide->save();

        $this->post($url, $this->bannerData(['aac' => ['remove_desktop' => '1']]))->assertStatus(303);
        $this->assertNull(HomePageSetting::current()->banner_image_id);
        $disk->assertExists($shared->storage_path);
        $this->get(route('home.image', ['block' => 'banner', 'file' => $shared->id]))->assertOk();

        $this->post($url, $this->bannerData(['aac' => ['remove_mobile' => '1']]))->assertStatus(303);
        $disk->assertMissing($shared->storage_path);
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

    public function test_failed_save_keeps_the_previous_order_and_images_and_removes_all_uncommitted_uploads(): void
    {
        Exceptions::fake();
        $disk = Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('staff.website.home.banner');
        $this->post($url, $this->bannerData(['interior' => ['desktop' => $this->image('da-luu.png')]]))->assertStatus(303);
        $slide = HomeBannerSlide::findOrFail('interior');
        $path = $slide->desktopImage->storage_path;

        HomePageSetting::saving(fn () => throw new RuntimeException('Simulated save failure'));
        $this->post($url, $this->bannerData([
            'interior' => ['desktop' => $this->image('chua-luu.png'), 'mobile' => $this->image('mobile-moi.png')],
        ], ['art', 'aac', 'interior']) + ['banner_title' => 'Bản sửa chưa lưu'])
            ->assertSessionHasErrors('homepage')->assertSessionHasInput('banner_title', 'Bản sửa chưa lưu');

        $this->assertSame(['aac', 'interior', 'art'], HomeBannerSlide::orderBy('position')->pluck('slot')->all());
        $this->assertSame($path, $slide->refresh()->desktopImage->storage_path);
        $this->assertNull($slide->mobile_image_id);
        $this->assertSame([$path], $disk->allFiles('website'));
        $this->assertDatabaseCount('media_files', 1);
    }

    private function bannerData(array $changes = [], array $order = ['aac', 'interior', 'art']): array
    {
        $defaults = array_fill_keys(['aac', 'interior', 'art'], ['alt' => null]);

        return ['slide_order' => $order, 'slides' => array_replace_recursive($defaults, $changes)];
    }

    private function image(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRXYAAAAASUVORK5CYII='
        ));
    }
}
