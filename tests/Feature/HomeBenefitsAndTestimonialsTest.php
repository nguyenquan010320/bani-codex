<?php

namespace Tests\Feature;

use App\Models\HomeBenefit;
use App\Models\HomeTestimonial;
use App\Models\User;
use App\Support\HomeBenefits;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeBenefitsAndTestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_benefits_keep_defaults_and_save_text_order_and_image_without_losing_them_on_validation_error(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'editor']));
        $page = route('staff.website.home');
        $action = route('staff.website.home.benefits');
        $this->get($page)->assertOk()->assertSee('Tư vấn chọn vật liệu')->assertSee('Logo mặc định');

        $values = HomeBenefits::DEFAULTS;
        $values['selection']['title'] = 'Chọn vật liệu theo nhu cầu';
        $values['selection']['description'] = 'Nội dung cập nhật trong quản trị.';
        $values['selection']['alt'] = 'Ảnh mô tả vật liệu';
        $values['selection']['image'] = $this->photo('benefit.png');
        $payload = [
            'benefits_heading' => 'Lợi ích khi hợp tác cùng Bani Group',
            'benefits_intro' => 'Giới thiệu ba lợi ích kiểm thử.',
            'benefit_order' => ['supply', 'selection', 'specifications'],
            'benefits' => $values,
        ];
        $this->post($action, $payload)->assertStatus(303)->assertRedirect($page.'#sua-loi-ich');
        $this->get($page)->assertOk()->assertSee('Chọn vật liệu theo nhu cầu')->assertSee('Ảnh đang dùng');
        $this->get('/')->assertOk()->assertSee('Giới thiệu ba lợi ích kiểm thử.')
            ->assertSeeInOrder(['Trao đổi kế hoạch cung ứng', 'Chọn vật liệu theo nhu cầu', 'Hỗ trợ rà soát quy cách']);
        $file = HomeBenefit::findOrFail('selection')->image;
        $this->get(route('home.image', ['block' => 'benefit', 'file' => $file->id]))->assertOk();
        Storage::disk('local')->assertExists($file->storage_path);

        $payload['benefit_order'] = ['selection', 'selection', 'specifications'];
        $payload['benefits']['selection']['image'] = UploadedFile::fake()->createWithContent('invalid.txt', 'Not an image');
        $this->from($page)->post($action, $payload)->assertRedirect($page)
            ->assertSessionHasErrors(['benefit_order.0', 'benefits.selection.image']);
        $this->assertSame($file->id, HomeBenefit::findOrFail('selection')->image_id);
        $this->assertSame('supply', HomeBenefit::orderBy('position')->first()->slot);
        Storage::disk('local')->assertExists($file->storage_path);
    }

    public function test_public_reflections_are_limited_ordered_and_hide_unapproved_avatars(): void
    {
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(route('staff.website.home.copy', 'khach-hang'), ['testimonials_heading' => 'Phản hồi đã duyệt'])->assertStatus(303);
        foreach (['A', 'B', 'C', 'D'] as $letter) {
            $this->post(route('staff.website.home.testimonial'), ['feedback' => ['new' => [
                'name' => 'Người thử '.$letter, 'role' => 'Đơn vị thử', 'quote' => 'Nội dung '.$letter,
                'avatar' => $this->photo('avatar-'.$letter.'.png'),
            ]]])->assertStatus(303);
        }
        $records = HomeTestimonial::orderBy('position')->get();
        $first = $records->first();
        $avatar = ['block' => 'testimonial', 'file' => $first->avatar_id];
        $this->get(route('staff.website.home.image', $avatar))->assertOk();
        $this->get(route('home.image', $avatar))->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('home-testimonials-title', false);
        foreach ($records as $record) {
            $this->post(route('staff.website.home.testimonial.visibility', $record), ['is_published' => '1'])->assertStatus(303);
        }
        $this->get(route('home.image', $avatar))->assertOk();
        $this->post(route('staff.website.home.testimonial.reorder', $records->last()), ['direction' => 'up'])->assertStatus(303);
        $this->get('/')->assertOk()->assertSee('Phản hồi đã duyệt')
            ->assertViewHas('testimonials', fn ($items) => array_column($items, 'name') === ['Người thử A', 'Người thử B', 'Người thử D']);
        foreach ($records as $record) {
            $this->post(route('staff.website.home.testimonial.visibility', $record), ['is_published' => '0'])->assertStatus(303);
        }
        $this->app->instance('env', 'production');
        $this->get('/?stitch-preview=1')->assertOk()->assertDontSee('home-testimonials-title', false);
        $this->get(route('home.image', $avatar))->assertNotFound();
        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSee('Người nhận xét mẫu A')->assertSee('Nội dung minh họa')->assertDontSee('Người thử A');
    }

    public function test_sales_cannot_open_or_save_either_homepage_section(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'sales']));
        $this->get(route('staff.website.home'))->assertForbidden();
        $this->post(route('staff.website.home.benefits'))->assertForbidden();
        $this->post(route('staff.website.home.copy', 'khach-hang'))->assertForbidden();
        $this->post(route('staff.website.home.testimonial'))->assertForbidden();
        $this->post(route('staff.website.home.testimonial', 1))->assertForbidden();
        $this->post(route('staff.website.home.testimonial.visibility', 1))->assertForbidden();
        $this->post(route('staff.website.home.testimonial.reorder', 1))->assertForbidden();
    }

    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jxWQAAAAASUVORK5CYII=',
        ));
    }
}
