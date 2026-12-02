<?php

namespace Tests\Feature;

use App\Models\HomePageSetting;
use App\Models\Page;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteCopyTest extends TestCase
{
    use RefreshDatabase;

    public function test_editor_updates_and_resets_homepage_copy_with_original_destinations(): void
    {
        Page::create(['slug' => Page::ABOUT_SLUG, 'title' => 'Giới thiệu', 'body' => 'Tóm tắt từ bài đã công bố.', 'status' => 'published']);
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->get(route('staff.website.home'))->assertOk()->assertSee('value="Nhận báo giá"', false)
            ->assertSee('value="Xem thêm"', false)->assertSee('value="Sản phẩm bê tông khí chưng áp"', false);

        $this->post(route('staff.website.home.banner'), [
            'banner_title' => HomePageSetting::BANNER_TITLE, 'banner_description' => HomePageSetting::BANNER_DEFAULT_DESCRIPTION,
            'banner_quote_label' => 'Hỏi giá vật liệu', 'banner_products_label' => 'Xem các dòng sản phẩm',
        ])->assertStatus(303);
        $this->assertNull(HomePageSetting::current()->banner_description);
        $this->post(route('staff.website.home.about'), [
            'about_mode' => 'logo', 'about_heading' => 'Bani Group tại Bắc Ninh', 'about_more_label' => 'Về doanh nghiệp',
        ])->assertStatus(303);
        $this->post(route('staff.website.home.copy', 'lien-he'), [
            'contact_heading' => 'Trao đổi về công trình', 'contact_lead' => 'Đội ngũ sẽ hỗ trợ bạn chọn giải pháp phù hợp.',
            'contact_quote_label' => 'Gửi thông tin để được tư vấn',
        ])->assertRedirect(route('staff.website.home').'#sua-lien-he');

        foreach (['san-pham' => 'products', 'linh-vuc' => 'areas', 'du-an' => 'projects', 'tin-tuc' => 'news', 'cong-ty-thanh-vien' => 'members'] as $slug => $prefix) {
            $this->post(route('staff.website.home.copy', $slug), [$prefix.'_heading' => 'Tiêu đề thử '.$slug])->assertStatus(303);
        }
        $this->get(route('staff.website.home'))->assertOk()->assertSee('value="Trao đổi về công trình"', false);
        $this->get('/')->assertOk()->assertSee('href="'.route('inquiries.contact').'">Hỏi giá vật liệu', false)
            ->assertSee('href="#san-pham"><span>Xem các dòng sản phẩm', false)
            ->assertSee('href="'.route('website.about').'">Về doanh nghiệp', false)
            ->assertSee('Tóm tắt từ bài đã công bố.')->assertSee('Trao đổi về công trình')
            ->assertSee('Đội ngũ sẽ hỗ trợ bạn chọn giải pháp phù hợp.')
            ->assertSee('href="'.route('inquiries.contact').'">Gửi thông tin để được tư vấn', false)
            ->assertSee('Tiêu đề thử san-pham')->assertSee('Tiêu đề thử linh-vuc')->assertSee('Tiêu đề thử tin-tuc');
        $this->get(route('website.about'))->assertOk()->assertDontSee('Bani Group tại Bắc Ninh');

        $this->post(route('staff.website.home.copy', 'lien-he'), [
            'contact_heading' => '', 'contact_lead' => '', 'contact_quote_label' => '',
        ])->assertStatus(303);
        $this->get('/')->assertSee('Cần tư vấn quy cách ALC/AA cho công trình?')->assertSee('Liên hệ tư vấn báo giá')
            ->assertDontSee('Trao đổi về công trình')->assertSee('Hỏi giá vật liệu');
    }

    public function test_footer_copy_is_shared_and_preserves_contact_destinations_and_the_header_slogan(): void
    {
        $settings = new SiteSetting(['id' => 1, 'brand_name' => 'Bani Group']);
        $settings->contact_overrides = [
            'public_phone' => '0962 633 855', 'public_email' => 'info@example.test',
            'maps_url' => 'https://maps.app.goo.gl/HwCVCSU2NeFNGJm38', 'facebook_url' => 'https://www.facebook.com/bani-thu',
        ];
        $settings->save();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('staff.settings.update', ['nhom' => 'chan-trang']), [
            'brand_name' => 'Bani Group', 'footer_slogan_first' => 'Kiến tạo bền vững', 'footer_slogan_second' => 'Cùng công trình Việt',
            'footer_about_label' => 'Về Bani', 'footer_maps_label' => 'Đường đến văn phòng',
            'footer_facebook_label' => 'Theo dõi Bani', 'footer_hotline_1' => 'Tư vấn công trình', 'footer_email_label' => 'Thư điện tử',
        ])->assertRedirect(route('staff.settings.edit', ['nhom' => 'chan-trang']).'#chu-chan-trang');
        $this->get(route('staff.settings.edit'))->assertOk()->assertSee('value="Kiến tạo bền vững"', false);
        foreach (['/', '/gioi-thieu'] as $url) {
            $this->get($url)->assertOk()->assertSeeInOrder(['id="header-slogan"', 'KIẾN TẠO KHÔNG GIAN',
                'id="footer-slogan"', 'Kiến tạo bền vững', 'Cùng công trình Việt'], false)
                ->assertSee('Tư vấn công trình</dt><dd><a href="tel:0962633855">0962 633 855', false)
                ->assertSee('Thư điện tử</dt><dd><a href="mailto:info@example.test">info@example.test', false)
                ->assertSee('href="'.route('website.about').'">Về Bani', false)
                ->assertSee('href="https://maps.app.goo.gl/HwCVCSU2NeFNGJm38" target="_blank" rel="noopener">Đường đến văn phòng', false)
                ->assertSee('href="https://www.facebook.com/bani-thu" target="_blank" rel="noopener">Theo dõi Bani', false);
        }

        $this->post(route('staff.settings.update'), ['brand_name' => 'Bani Group', 'footer_slogan_first' => '', 'footer_about_label' => ''])
            ->assertStatus(303);
        $this->assertArrayNotHasKey('footer_slogan_first', $settings->refresh()->contact_overrides);
        $this->assertSame('0962 633 855', $settings->contact_overrides['public_phone']);
        $this->app->forgetScopedInstances();
        $this->get('/')->assertSee('Giới thiệu Bani Group')->assertDontSee('Kiến tạo bền vững')->assertSee('Cùng công trình Việt');
    }

    public function test_copy_validates_lengths_and_preserves_role_boundaries(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $this->post(route('staff.website.home.copy', 'san-pham'), ['products_heading' => str_repeat('ấ', 101)])
            ->assertSessionHasErrors('products_heading');
        $this->post(route('staff.settings.update'), ['brand_name' => 'Bani Group', 'footer_slogan_first' => 'Không có quyền'])
            ->assertForbidden();
        $this->assertNull(HomePageSetting::current()->copy_overrides);
        $this->actingAs(User::factory()->create(['role' => 'sales']));
        $this->post(route('staff.website.home.copy', 'san-pham'), ['products_heading' => 'Không có quyền'])->assertForbidden();
        $this->assertDatabaseCount('site_settings', 0);
    }
}
