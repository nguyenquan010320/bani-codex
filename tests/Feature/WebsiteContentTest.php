<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\Inquiry;
use App\Models\MemberCompany;
use App\Models\Page;
use App\Models\Post;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class WebsiteContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navigation_reuses_the_home_shell_and_links_to_an_available_form(): void
    {
        $contact = route('inquiries.contact');
        $about = route('website.about');
        $home = $this->get('/')->assertOk()
            ->assertSee('class="site-footer company-footer"', false)
            ->assertDontSee('class="company-footer__link" href="'.$about.'"', false)
            ->assertSeeInOrder([
                '>Trang chủ</a>', '>Giới thiệu</a>', '>Sản phẩm</a>',
                '>Trang chủ</a>', '>Giới thiệu</a>', 'aria-controls="menu-mobile-catalogue"',
                'href="'.route('catalogue.index').'" >Tất cả sản phẩm</a>',
                'href="'.$contact.'" class="mobile-nav__link" >Liên hệ</a>',
            ], false)
            ->assertDontSee('id="menu-mobile-contact"', false)
            ->assertSee('href="'.route('home').'" class="site-nav__link"', false)
            ->assertSee('href="'.route('home').'" class="mobile-nav__link"', false)
            ->assertSeeInOrder(['id="home-title"', 'id="home-about-title"', 'id="home-areas-title"', 'id="home-products-title"'], false)
            ->assertSee('href="'.$about.'">Xem thêm</a>', false);
        $this->assertCurrentPublicMenu($home, 'Trang chủ');
        $this->assertSame(2, substr_count($home->getContent(), '>KIẾN TẠO KHÔNG GIAN</span>'));
        $this->assertSame(2, substr_count($home->getContent(), '>NÂNG TẦM GIÁ TRỊ</span>'));

        foreach (['/san-pham', '/linh-vuc', '/du-an', '/tin-tuc'] as $path) {
            $this->get($path)->assertOk()
                ->assertSee('class="home-logo"', false)
                ->assertSee('class="site-footer company-footer"', false)
                ->assertDontSee('class="company-footer__link" href="'.$about.'"', false)
                ->assertSee('href="'.$about.'" class="site-nav__link"', false)
                ->assertSee('href="'.$contact.'" class="btn btn--gold btn--sm">Nhận báo giá', false);
        }
        $this->assertCurrentPublicMenu($this->get('/san-pham'), 'Sản phẩm');

        $this->get('/lien-he')->assertOk()
            ->assertSee('href="#inquiry-form" class="btn btn--gold btn--sm">Nhận báo giá', false)
            ->assertSeeInOrder(['id="thong-tin-lien-he"', 'id="contact-map"', 'id="gui-tin-nhan-hop-tac"', '<form id="inquiry-form"'], false);
        $this->get('/bao-gia')->assertOk()
            ->assertSee('href="'.$contact.'" class="btn btn--gold btn--sm">Nhận báo giá', false)
            ->assertSee('class="site-footer company-footer"', false)
            ->assertDontSee('<form id="inquiry-form"', false);
    }

    public function test_company_contact_is_shared_between_public_routes_and_error_pages(): void
    {
        $emailLink = 'href="mailto:congtybanigroup99@gmail.com"';
        foreach (['/' => 200, '/lien-he' => 200, '/bao-gia' => 200, '/trang-khong-ton-tai' => 404] as $path => $status) {
            $response = $this->get($path)->assertStatus($status)
                ->assertSee('CÔNG TY TNHH TƯ VẤN ĐẦU TƯ VÀ THƯƠNG MẠI BANIGROUP')
                ->assertSee('85 Âu Cơ, phường Kinh Bắc, thành phố Bắc Ninh')
                ->assertSee('href="tel:0962633855"', false)
                ->assertSee('href="tel:0945394388"', false)
                ->assertSee($emailLink, false)
                ->assertDontSee('href="https://maps.app.goo.gl/HwCVCSU2NeFNGJm38"', false)
                ->assertSee('src="https://www.google.com/maps/embed?', false)
                ->assertDontSee('data-contact-dock aria-label="Liên hệ nhanh"', false)
                ->assertDontSee('Nhắn tin qua Messenger')
                ->assertDontSee('Liên hệ qua Zalo')
                ->assertDontSee('Xem trên Facebook');

            $this->assertSame(in_array($path, ['/', '/lien-he'], true) ? 2 : 1, substr_count($response->getContent(), $emailLink));
        }
    }

    public function test_contact_channels_use_separate_provider_urls_and_always_offer_direct_links(): void
    {
        $this->app->instance('env', 'production');
        config([
            'bani.contact.facebook_name' => 'Bani Group kiểm thử',
            'bani.contact.facebook_url' => 'https://www.facebook.com/example',
            'bani.contact.zalo_url' => 'https://zalo.me/example',
            'bani.contact.messenger_url' => 'https://m.me/example-messenger',
            'bani.contact.maps_embed_url' => 'https://www.google.com/other',
        ]);
        $this->get('/lien-he')->assertOk()
            ->assertSeeInOrder([
                'class="contact-dock__icon" href="https://www.facebook.com/example"',
                'class="contact-dock__icon" href="https://zalo.me/example"',
                'class="contact-dock__icon" href="https://m.me/example-messenger"',
            ], false)
            ->assertDontSee('class="contact-dock__icon" href="tel:', false)
            ->assertSee('href="tel:0962633855"', false)
            ->assertSee('href="tel:0945394388"', false)
            ->assertSeeInOrder(['<h2>Thông tin liên hệ</h2>', '<h2 id="footer-facebook-title">Fanpage Facebook</h2>'], false)
            ->assertSee('title="Fanpage Bani Group kiểm thử"', false)
            ->assertSee('src="https://www.facebook.com/plugins/page.php?href=https%3A%2F%2Fwww.facebook.com%2Fexample', false)
            ->assertSee('href="https://www.facebook.com/example" target="_blank" rel="noopener">Xem trên Facebook</a>', false)
            ->assertSee('href="https://zalo.me/example" target="_blank" rel="noopener">Zalo</a>', false)
            ->assertSee('href="https://m.me/example-messenger" target="_blank" rel="noopener">Messenger</a>', false)
            ->assertDontSee('Chưa cấu hình fanpage Facebook')
            ->assertDontSee('href="https://maps.app.goo.gl/HwCVCSU2NeFNGJm38"', false)
            ->assertDontSee('class="contact-map"', false)
            ->assertDontSee('<h2>Google Maps</h2>', false)
            ->assertDontSee('Vị trí Bani Group trên Google Maps');

        config(['bani.contact.messenger_url' => 'https://www.facebook.com/example']);
        $this->get('/')->assertOk()->assertSee('Xem trên Facebook')->assertDontSee('Nhắn tin qua Messenger');
    }

    public function test_facebook_footer_placeholder_is_visible_only_on_local(): void
    {
        $this->app->instance('env', 'local');
        foreach (['/', '/lien-he'] as $path) {
            $this->get($path)->assertOk()
                ->assertSeeInOrder([
                    '<h2>Thông tin liên hệ</h2>', '<h2 id="footer-facebook-title">Fanpage Facebook</h2>', '<h2>Google Maps</h2>',
                ], false)
                ->assertSee('id="footer-map"', false)
                ->assertDontSee('Xem bản đồ')
                ->assertSee('Chưa cấu hình fanpage Facebook')
                ->assertDontSee('facebook.com/plugins/page.php', false)
                ->assertDontSee('Xem trên Facebook');
        }

        $this->app->instance('env', 'production');
        config(['bani.contact.facebook_url' => 'https://example.test/not-facebook']);
        $this->get('/?stitch-preview=1')->assertOk()
            ->assertDontSee('footer-facebook-title', false);
        $this->get('/lien-he')->assertOk()->assertDontSee('footer-facebook-title', false);
    }

    public function test_contact_dock_shows_unconfigured_channels_only_in_the_local_environment(): void
    {
        $this->get('/?stitch-preview=1')->assertOk()->assertDontSee('data-contact-dock aria-label="Liên hệ nhanh"', false);
        $this->app->instance('env', 'local');
        foreach (['/', '/linh-vuc', '/lien-he', '/bao-gia'] as $path) {
            $page = $this->get($path)->assertOk()
                ->assertSeeInOrder(['contact-dock-hint-facebook', 'contact-dock-hint-zalo', 'contact-dock-hint-messenger'], false)
                ->assertDontSee('class="contact-dock__icon" href=', false);
            $this->assertSame(3, substr_count($page->getContent(), 'class="contact-dock__icon" role="link" tabindex="0" aria-disabled="true"'));
            $this->assertSame(3, substr_count($page->getContent(), 'Chưa cấu hình liên kết'));
        }
        config(['bani.contact.zalo_url' => 'https://zalo.me/example']);
        $mixed = $this->get('/')->assertOk()
            ->assertSee('class="contact-dock__icon" href="https://zalo.me/example"', false);
        $this->assertSame(2, substr_count($mixed->getContent(), 'class="contact-dock__icon" role="link" tabindex="0" aria-disabled="true"'));

        $this->app->instance('env', 'production');
        $this->get('/')->assertOk()->assertSee('class="contact-dock__icon" href="https://zalo.me/example"', false)
            ->assertDontSee('Chưa cấu hình liên kết')->assertDontSee('Xem fanpage Facebook')->assertDontSee('Nhắn tin qua Messenger');
    }

    public function test_member_strip_uses_demo_content_on_local_and_yields_to_approved_members(): void
    {
        $this->get('/?stitch-preview=1')->assertOk()->assertDontSee('Đối tác chiến lược');
        $this->get('/?footer-preview=1')->assertOk()->assertDontSee('Đối tác chiến lược');
        $this->app->instance('env', 'local');
        $preview = $this->get('/')->assertOk()
            ->assertSee('class="site-footer company-footer"', false)
            ->assertSeeInOrder(['Công ty thành viên', 'Công ty minh họa A', 'Công ty minh họa B', 'Đối tác chiến lược', 'Đơn vị minh họa A'])
            ->assertSee('Bố cục minh họa')->assertSee('href="tel:0962633855"', false);
        foreach (['A', 'B', 'C', 'D', 'E', 'F'] as $label) {
            $preview->assertSee('src="'.asset('brand/bani-group.webp').'" alt="Logo Đơn vị minh họa '.$label.'"', false);
        }

        MemberCompany::create([
            'name' => 'Thành viên kiểm thử', 'website_url' => 'https://member.example.test/', 'is_visible' => true,
        ]);
        foreach (['/', '/?stitch-preview=1', '/?footer-preview=1'] as $path) {
            $this->get($path)->assertOk()->assertSee('Đối tác chiến lược')
                ->assertSee('href="https://member.example.test/"', false)
                ->assertDontSee('Đơn vị minh họa A');
        }
        $this->get('/lien-he')->assertOk()->assertDontSee('Đối tác chiến lược');

        config(['bani.member_companies' => [['name' => 'Công ty đã duyệt', 'url' => 'https://company.example.test/']]]);
        $this->app->instance('env', 'production');
        $this->get('/')->assertOk()
            ->assertSeeInOrder(['Công ty thành viên', 'Công ty đã duyệt', 'Đối tác chiến lược', 'Thành viên kiểm thử'])
            ->assertSee('href="https://company.example.test/"', false)
            ->assertDontSee('Bố cục minh họa');
    }

    public function test_areas_list_places_the_published_flagship_first_and_handles_missing_images(): void
    {
        $this->get('/linh-vuc')->assertOk()->assertSee('Chưa có lĩnh vực được công bố.');
        $this->app->instance('env', 'local');

        BusinessArea::create(['name' => 'Mỹ thuật', 'slug' => 'my-thuat', 'status' => 'published', 'sort_order' => 1]);
        BusinessArea::create(['name' => 'Lĩnh vực thiếu ảnh', 'slug' => 'khong-co-anh', 'status' => 'published', 'sort_order' => 2]);
        BusinessArea::create(['name' => 'Lĩnh vực nội bộ', 'slug' => 'noi-bo', 'status' => 'draft']);
        BusinessArea::create([
            'name' => 'Bê tông khí chưng áp', 'slug' => 'be-tong-khi-chung-ap', 'status' => 'published',
            'sort_order' => 9, 'summary' => 'Mô tả lĩnh vực đã công bố',
        ]);

        $page = $this->get('/linh-vuc')->assertOk()
            ->assertSeeInOrder(['Lĩnh vực chủ đạo', 'Bê tông khí chưng áp', 'Mô tả lĩnh vực đã công bố', 'Mỹ thuật', 'Lĩnh vực thiếu ảnh'])
            ->assertSee('Ảnh minh họa')
            ->assertSee('Chưa có ảnh cho lĩnh vực này')
            ->assertDontSee('Lĩnh vực nội bộ');
        foreach (['be-tong-khi-chung-ap', 'my-thuat', 'khong-co-anh'] as $slug) {
            $page->assertSee('href="'.route('website.areas.show', $slug).'"', false);
        }
        $this->assertCurrentPublicMenu($page, 'Lĩnh vực');
    }

    public function test_home_lists_only_public_products_and_approved_areas(): void
    {
        BusinessArea::create(['name' => 'Mỹ thuật', 'slug' => 'my-thuat', 'status' => 'published']);
        BusinessArea::create(['name' => 'Khu vực nháp', 'slug' => 'nhap']);
        Post::create(['title' => 'Tin nội bộ', 'slug' => 'tin-noi-bo', 'status' => 'hidden']);

        $this->get('/')->assertOk()->assertSee('Bê tông khí')->assertSee('Mỹ thuật')
            ->assertDontSee('Khu vực nháp')->assertDontSee('Tin nội bộ');
        $this->get('/linh-vuc/my-thuat')->assertOk()->assertSee('Liên hệ tư vấn');
        $this->get('/linh-vuc/nhap')->assertNotFound();
        $this->get('/tin-tuc')->assertOk()->assertSee('Chưa có bài viết được công bố.');
    }

    public function test_local_review_lists_and_links_samples_and_prefers_published_content(): void
    {
        $sampleProject = 'Hồ sơ công trình Bất động sản';
        $samplePost = 'Ứng dụng tấm panel ALC trong thi công vách ngăn công trình';
        $projectPath = '/du-an/minh-hoa-ho-so-cong-trinh-bat-dong-san';
        $postPath = '/tin-tuc/minh-hoa-ung-dung-tam-panel-alc';

        $this->app->instance('env', 'production');
        $this->get('/?stitch-preview=1&footer-preview=1')->assertOk()
            ->assertDontSee($sampleProject)->assertDontSee($samplePost)->assertDontSee('illustrations/stitch-', false);
        $this->get('/du-an?stitch-preview=1')->assertOk()->assertDontSee($sampleProject);
        $this->get('/tin-tuc?stitch-preview=1')->assertOk()->assertDontSee($samplePost);
        $this->get($projectPath.'?stitch-preview=1')->assertNotFound();
        $this->get($postPath.'?stitch-preview=1')->assertNotFound();

        $this->app->instance('env', 'local');
        $area = BusinessArea::create(['name' => 'Bất động sản', 'slug' => 'bat-dong-san', 'status' => 'published']);
        $this->get('/')->assertOk()->assertDontSee($sampleProject)->assertSee($samplePost)
            ->assertDontSee($projectPath, false)->assertSee($postPath, false)
            ->assertSee('illustrations/stitch-aac-closeup.jpg', false);
        $this->get('/du-an')->assertOk()->assertSee($sampleProject)->assertSee('Nội dung minh họa');
        $this->get('/du-an?linh_vuc=bat-dong-san')->assertOk()->assertSee($sampleProject)->assertDontSee('Hồ sơ công trình Nội thất');
        $this->get('/tin-tuc')->assertOk()->assertSee($samplePost)->assertSee('Nội dung minh họa');
        $this->get($projectPath)->assertOk()->assertSee($sampleProject)->assertSee('Nội dung minh họa');
        $this->get($postPath)->assertOk()->assertSee($samplePost)->assertSee('Nội dung minh họa');
        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('posts', 0);

        $project = Project::create(['title' => 'Dự án đã công bố', 'slug' => basename($projectPath), 'status' => 'published']);
        $project->areas()->attach($area);
        Post::create(['title' => 'Tin tức đã công bố', 'slug' => basename($postPath), 'status' => 'published']);

        $this->get('/')->assertOk()->assertSee($project->title)->assertSee('Tin tức đã công bố')
            ->assertDontSee($sampleProject)->assertDontSee($samplePost);
        $this->get('/du-an?linh_vuc=bat-dong-san')->assertOk()->assertSee($project->title)->assertDontSee($sampleProject);
        $this->get('/tin-tuc')->assertOk()->assertSee('Tin tức đã công bố')->assertDontSee($samplePost);
        $this->get($projectPath)->assertOk()->assertSee($project->title)->assertDontSee('Nội dung minh họa');
        $this->get($postPath)->assertOk()->assertSee('Tin tức đã công bố')->assertDontSee('Nội dung minh họa');
        $project->update(['status' => 'hidden']);
        $this->get($projectPath)->assertNotFound();
        $this->get('/du-an?linh_vuc=bat-dong-san')->assertOk()->assertDontSee($projectPath, false);
    }

    public function test_published_samples_keep_their_labels_outside_local_preview(): void
    {
        $this->app->instance('env', 'production');
        $area = BusinessArea::create(['name' => 'Lĩnh vực thử', 'slug' => 'linh-vuc-thu', 'status' => 'published']);
        $project = Project::create([
            'title' => 'Minh họa cách bố trí vách ngăn', 'slug' => 'minh-hoa-vach-ngan', 'status' => 'published',
        ]);
        $project->areas()->attach($area);
        $post = Post::create([
            'title' => 'Ghi chú về vật liệu', 'slug' => 'minh-hoa-ghi-chu',
            'summary' => 'Nội dung minh họa · Gợi ý chọn vật liệu.', 'status' => 'published',
        ]);

        $this->get(route('website.projects.show', $project->slug))->assertOk()->assertSee('Nội dung minh họa');
        $this->get(route('website.posts.show', $post->slug))->assertOk()->assertSee('Nội dung minh họa');
        $this->get('/')->assertOk()->assertSee('Nội dung minh họa')->assertSee($post->title);
    }

    public function test_home_recruitment_uses_approved_links_or_local_examples(): void
    {
        $sampleSlug = 'minh-hoa-tuyen-dung-tu-van-vat-lieu-xay-dung';
        $samplePath = '/tin-tuc/'.$sampleSlug;
        $this->app->instance('env', 'production');
        $this->get('/?stitch-preview=1')->assertOk()->assertDontSee('home-recruitment-title', false);
        $this->get($samplePath)->assertNotFound();

        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSeeInOrder([
            'id="home-recruitment-title">Tuyển dụng', 'Nội dung minh họa', 'Nhân viên tư vấn vật liệu xây dựng',
        ], false)->assertSee($samplePath, false);
        $this->get($samplePath)->assertOk()->assertSee('Nhân viên tư vấn vật liệu xây dựng')
            ->assertSee('Nội dung minh họa')->assertSee('Bài mẫu về vị trí');
        $this->get('/tin-tuc')->assertOk()->assertDontSee($samplePath, false);

        Post::create(['title' => 'Bài tuyển dụng nháp', 'slug' => $sampleSlug, 'status' => 'draft']);
        $this->get($samplePath)->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee($samplePath, false);

        config(['bani.recruitment' => [['title' => 'Vị trí đã duyệt', 'url' => '/tin-tuc/vi-tri-da-duyet']]]);
        foreach (['local', 'production'] as $environment) {
            $this->app->instance('env', $environment);
            $this->get('/')->assertOk()
                ->assertSee('href="/tin-tuc/vi-tri-da-duyet"', false)->assertSee('Vị trí đã duyệt')
                ->assertDontSee('Nhân viên tư vấn vật liệu xây dựng');
        }
    }

    public function test_home_testimonials_show_approved_feedback_or_local_examples(): void
    {
        $this->app->instance('env', 'production');
        $this->get('/?stitch-preview=1')->assertOk()->assertDontSee('home-testimonials-title', false);

        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSeeInOrder([
            'id="home-areas-title"', 'id="home-projects-title"', 'id="home-products-title"',
            'id="home-testimonials-title"', 'id="home-news-title"',
        ], false)->assertSee('Người nhận xét mẫu A')->assertSee('Nội dung minh họa');

        config(['bani.testimonials' => [['quote' => 'Phản hồi đã duyệt để kiểm tra.', 'name' => 'Khách hàng thử']]]);
        foreach (['local', 'production'] as $environment) {
            $this->app->instance('env', $environment);
            $this->get('/')->assertOk()->assertSee('Phản hồi đã duyệt để kiểm tra.')
                ->assertSee('Khách hàng thử')->assertDontSee('Người nhận xét mẫu A');
        }
    }

    public function test_staging_shows_only_the_two_home_examples_and_their_recruitment_pages(): void
    {
        $this->app->instance('env', 'production');
        $staging = 'https://staging.banigroup.vn';
        $main = 'https://banigroup.vn';
        $samplePath = '/tin-tuc/minh-hoa-tuyen-dung-tu-van-vat-lieu-xay-dung';

        config(['app.url' => $staging]);
        $this->get($staging)->assertOk()
            ->assertSee('id="home-testimonials-title"', false)
            ->assertSee('id="home-recruitment-title"', false)
            ->assertSee('Người nhận xét mẫu A')->assertSee('Nội dung minh họa')
            ->assertSee($samplePath, false)
            ->assertDontSee('Công ty minh họa A')->assertDontSee('Đơn vị minh họa A');
        $this->get($staging.$samplePath)->assertOk()->assertSee('Tuyển dụng')->assertSee('Nội dung minh họa');
        $this->get($staging.'/tin-tuc')->assertOk()->assertDontSee($samplePath, false);
        $this->get($main)->assertOk()->assertDontSee('home-testimonials-title', false)->assertDontSee('home-recruitment-title', false);
        $this->get($main.$samplePath)->assertNotFound();

        config(['app.url' => $main]);
        $this->get($staging.$samplePath)->assertNotFound();

        config([
            'app.url' => $staging,
            'bani.testimonials' => [['quote' => 'Nội dung đã duyệt.', 'name' => 'Khách hàng thử']],
            'bani.recruitment' => [['title' => 'Vị trí đã duyệt', 'url' => '/tin-tuc/vi-tri-da-duyet']],
        ]);
        $this->get($staging)->assertOk()->assertSee('Khách hàng thử')->assertSee('Vị trí đã duyệt')
            ->assertDontSee('Người nhận xét mẫu A')->assertDontSee($samplePath, false);
    }

    public function test_about_uses_the_company_overview_until_the_official_page_is_published(): void
    {
        $page = Page::create([
            'title' => 'Giới thiệu chính thức', 'slug' => 'gioi-thieu', 'status' => 'draft',
            'body' => '<p>Thông tin <strong>đã duyệt</strong> &amp; công bố.</p><p>Nội dung bổ sung.</p><script>Nội dung độc hại</script>',
        ]);
        $overview = config('bani.company_intro');
        $this->app->instance('env', 'production');
        $this->get('/')->assertOk()->assertSee($overview)->assertDontSee('Thông tin đã duyệt');
        $this->get('/gioi-thieu')->assertOk()->assertSee($overview)->assertDontSee($page->title);

        $page->update(['status' => 'published']);
        $this->get('/')->assertOk()->assertSee('Thông tin đã duyệt & công bố.')->assertSee('Nội dung bổ sung.')
            ->assertDontSee('Nội dung độc hại')->assertDontSee($overview);
        $this->get('/gioi-thieu')->assertOk()->assertSee($page->title)->assertSee('<strong>đã duyệt</strong>', false)
            ->assertDontSee('Nội dung độc hại')->assertDontSee($overview);

        $page->update(['status' => 'hidden']);
        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSee($overview)->assertDontSee('Thông tin đã duyệt');
        $this->get('/gioi-thieu')->assertOk()->assertSee($overview)->assertDontSee($page->title);
    }

    public function test_editor_can_create_publish_filter_and_hide_project_with_private_gallery(): void
    {
        Storage::fake('local');
        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $area = BusinessArea::create(['name' => 'Nội thất', 'slug' => 'noi-that', 'status' => 'published']);
        $other = BusinessArea::create(['name' => 'Mỹ thuật', 'slug' => 'my-thuat', 'status' => 'published']);
        $image = UploadedFile::fake()->createWithContent('anh-thu.png',
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jxWQAAAAASUVORK5CYII='));

        $this->actingAs($sales)->get('/quan-tri/du-an')->assertForbidden();
        $this->actingAs($editor)->get('/quan-tri/du-an/tao')->assertOk();
        $this->post('/quan-tri/du-an', [
            'title' => 'Hồ sơ để kiểm thử',
            'slug' => 'ho-so-kiem-thu',
            'summary' => 'Mô tả thử nghiệm',
            'bani_scope' => 'Hạng mục dùng trong kiểm thử',
            'area_ids' => [$area->id, $other->id],
            'images' => [$image],
        ])->assertStatus(303);

        $project = Project::sole();
        $media = $project->images()->sole();
        $staff = '/quan-tri/du-an/'.$project->id;
        $public = '/du-an/'.$project->slug;
        $this->get($staff.'/sua')->assertOk();
        $this->get($staff.'/xem-truoc')->assertOk()->assertSee('Xem trước')->assertSee($project->bani_scope);
        $this->get($public)->assertNotFound();
        $this->get($public.'/anh/'.$media->id)->assertNotFound();
        $this->get($staff.'/anh/'.$media->id)->assertOk();
        $this->post($staff.'/xuat-ban')->assertStatus(303);

        $this->get('/du-an?linh_vuc=noi-that')->assertOk()->assertSee($project->title);
        $this->get('/linh-vuc')->assertOk()
            ->assertSee('src="'.route('website.projects.media', ['slug' => $project->slug, 'file' => $media->id]).'"', false)
            ->assertDontSee('Ảnh minh họa');
        $this->get('/du-an?linh_vuc=my-thuat')->assertOk()->assertSee($project->title);
        $cover = route('website.projects.media', ['slug' => $project->slug, 'file' => $media->id]);
        $this->get('/linh-vuc/noi-that')->assertOk()->assertSee($project->title)
            ->assertSee('src="'.$cover.'"', false)->assertDontSee('Ảnh minh họa');
        $this->get('/quan-tri/linh-vuc/'.$area->id.'/xem-truoc')->assertOk()
            ->assertSee('src="'.$cover.'"', false)->assertDontSee('Ảnh minh họa');
        $projectPage = $this->get($public)->assertOk()->assertSee($project->bani_scope)
            ->assertSee('class="site-footer company-footer"', false);
        $this->assertCurrentPublicMenu($projectPage, 'Dự án');
        $this->get($public.'/anh/'.$media->id)->assertOk();

        $area->update(['status' => 'hidden']);
        $other->update(['status' => 'hidden']);
        $this->get($public)->assertNotFound();
        $this->get($public.'/anh/'.$media->id)->assertNotFound();
    }

    public function test_about_and_news_expose_only_published_content(): void
    {
        $editor = User::factory()->create(['role' => 'editor']);
        $this->get('/gioi-thieu')->assertOk()->assertSee(config('bani.company_intro'));
        $this->actingAs($editor)->post('/quan-tri/trang-noi-dung', [
            'title' => 'Giới thiệu thử', 'body' => '<p>Nội dung đã duyệt</p><script>forbidden()</script>',
        ])->assertStatus(303);
        $page = Page::sole();
        $this->get('/gioi-thieu')->assertOk()->assertSee(config('bani.company_intro'))
            ->assertDontSee('Nội dung đã duyệt');
        $this->post('/quan-tri/trang-noi-dung/'.$page->id.'/xuat-ban')->assertStatus(303);
        $this->app->forgetScopedInstances();
        $about = $this->get('/gioi-thieu')->assertOk()->assertSee('Nội dung đã duyệt')->assertDontSee('forbidden()')
            ->assertSee('href="'.route('website.about').'" class="site-nav__link"', false);
        $this->assertCurrentPublicMenu($about, 'Giới thiệu');

        $this->post('/quan-tri/tin-tuc', [
            'title' => 'Bài viết thử', 'slug' => 'bai-viet-thu', 'summary' => 'Tóm tắt thử', 'body' => 'Nội dung thử',
        ])->assertStatus(303);
        $post = Post::sole();
        $this->get('/tin-tuc/bai-viet-thu')->assertNotFound();
        $this->post('/quan-tri/tin-tuc/'.$post->id.'/xuat-ban')->assertStatus(303);
        $this->get('/tin-tuc')->assertSee('Bài viết thử');
        $article = $this->get('/tin-tuc/bai-viet-thu')->assertSee('Nội dung thử')
            ->assertSee('class="site-footer company-footer"', false);
        $this->assertCurrentPublicMenu($article, 'Tin tức');
    }

    public function test_admin_settings_and_account_safeguards(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $sales = User::factory()->create(['role' => 'sales']);
        $inquiry = Inquiry::create([
            'type' => 'general', 'name' => 'Khách thử', 'phone' => '0901234567',
            'submission_token' => (string) Str::uuid(), 'submission_hash' => hash('sha256', 'test'),
        ]);
        $inquiry->forceFill(['assignee_id' => $sales->id, 'status' => 'in_progress'])->save();

        $this->actingAs($sales)->get('/quan-tri/cau-hinh')->assertForbidden();
        $this->actingAs($admin)->get('/quan-tri')->assertOk()->assertSee('Cấu hình website');
        $this->get('/quan-tri/nguoi-dung')->assertOk();
        $this->get('/quan-tri/nguoi-dung/tao')->assertOk();
        $this->get('/quan-tri/cau-hinh')->assertOk();
        $this->post('/quan-tri/cau-hinh', [
            'brand_name' => 'Bani Group', 'public_email' => 'cong-khai@bani.test', 'remove_logo' => '1',
        ])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertOk()->assertSee('cong-khai@bani.test');

        $this->post('/quan-tri/nguoi-dung/'.$sales->id, [
            'name' => $sales->name, 'email' => $sales->email, 'role' => 'sales', 'is_active' => '0',
        ])->assertSessionHasErrors('is_active');
        $this->post('/quan-tri/nguoi-dung/'.$admin->id, [
            'name' => $admin->name, 'email' => $admin->email, 'role' => 'editor', 'is_active' => '1',
        ])->assertSessionHasErrors('role');
    }
}
