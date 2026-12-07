<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_alias_redirects_a_guest_to_the_existing_login(): void
    {
        $this->get('/admin')
            ->assertRedirectToRoute('staff.login')
            ->assertSessionHas('url.intended', url('/admin'));
    }

    public function test_admin_alias_redirects_active_staff_to_the_dashboard_with_existing_permissions(): void
    {
        foreach (User::ROLES as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $response = $this->get('/admin')->assertRedirectToRoute('staff.home');
            $this->assertTrue(str_contains($response->headers->get('Cache-Control'), 'no-store'));
            $this->get(route('staff.home'))->assertOk()->assertSee('Tổng quan');
            $this->get('/quan-tri/cau-hinh')->assertStatus($role === 'admin' ? 200 : 403);
        }
    }

    public function test_admin_alias_rejects_an_inactive_account(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => false]));

        $this->get('/admin')->assertRedirectToRoute('staff.login');
        $this->assertGuest();
    }

    public function test_about_links_to_the_exact_record_or_its_create_form(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        Page::create(['title' => 'Nội dung khác', 'slug' => 'noi-dung-khac', 'status' => 'draft']);

        $this->get(route('staff.website.home'))->assertOk()
            ->assertSee('href="'.route('staff.content.pages.create').'"', false);
        $this->get(route('staff.content.pages.create'))->assertOk();

        $about = Page::create(['title' => 'Giới thiệu mới', 'slug' => Page::ABOUT_SLUG, 'status' => 'draft']);
        $this->get(route('staff.website.home'))->assertOk()
            ->assertSee('href="'.route('staff.content.pages.edit', $about->id).'"', false)
            ->assertDontSee('href="'.route('staff.content.pages.create').'"', false);
        $this->get(route('staff.content.pages.edit', $about->id))->assertOk()
            ->assertSee('Xem trước')->assertDontSee('Xem trên website');
    }

    public function test_member_links_use_the_review_origin_and_report_a_hidden_strip(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->app->instance('env', 'production');
        foreach (['/quan-tri', '/quan-tri/cong-ty-thanh-vien'] as $path) {
            $this->get('http://127.0.0.1:8091'.$path)->assertOk()
                ->assertSee('href="http://127.0.0.1:8091/#cong-ty-thanh-vien" target="_blank"', false)
                ->assertSee('Đang ẩn trên website công khai')
                ->assertDontSee('Bản local hiển thị bố cục minh họa');
        }
    }
}
