<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use App\Support\HomeFeaturedSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecruitmentArticleTest extends TestCase
{
    use RefreshDatabase;

    public function test_recruitment_has_its_own_admin_and_public_posts(): void
    {
        $news = Post::create(['title' => 'Tin công ty đã công bố', 'slug' => 'tin-cong-ty', 'status' => 'published']);
        $editor = User::factory()->create(['role' => 'editor']);
        $sales = User::factory()->create(['role' => 'sales']);
        $adminPath = '/quan-tri/tuyen-dung';
        $url = '/tuyen-dung/viec-lam-thu';
        $title = 'Tuyển nhân viên tư vấn thử';
        $fields = [
            'title' => $title, 'slug' => 'viec-lam-thu', 'summary' => 'Thông tin vị trí.',
            'body' => '<h2 style="text-align: center">Mô tả công việc</h2><p>Hỗ trợ khách hàng.</p>',
            'kind' => Post::NEWS,
        ];

        $this->actingAs($sales)->get($adminPath)->assertForbidden();
        $this->postJson($adminPath, $fields)->assertForbidden();
        $this->actingAs($editor)->get($adminPath)->assertOk()->assertSee('Viết bài tuyển dụng');
        $this->get($adminPath.'/'.$news->id.'/sua')->assertNotFound();
        $this->postJson($adminPath, $fields)->assertOk()->assertJsonStructure(['redirect']);
        $position = Post::where('slug', 'viec-lam-thu')->sole();
        $this->assertSame(Post::RECRUITMENT, $position->kind);
        $this->assertSame('draft', $position->status);
        $this->get('/quan-tri/tin-tuc')->assertOk()->assertDontSee($title);
        $this->get('/quan-tri/tin-tuc/'.$position->id.'/sua')->assertNotFound();
        $this->get($adminPath.'/'.$position->id.'/xem-truoc')->assertOk()->assertSee($title);
        $this->get($url)->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee($title);

        $this->post($adminPath.'/'.$position->id.'/xuat-ban')->assertRedirect($adminPath.'/'.$position->id.'/sua');
        $this->get('/')->assertOk()->assertSee($url, false)->assertSee($title);
        $this->get('/tuyen-dung')->assertOk()->assertSee($title);
        $this->get($url)->assertOk()->assertSee('<h2 style="text-align: center">Mô tả công việc</h2>', false);
        $this->get('/tin-tuc/viec-lam-thu')->assertNotFound();
        $this->get('/tin-tuc')->assertOk()->assertSee($news->title)->assertDontSee($title);
        $this->assertSame([$news->id], HomeFeaturedSection::Posts->published()->pluck('id')->all());

        $fields['title'] = 'Vị trí tuyển dụng đã sửa';
        $this->postJson($adminPath.'/'.$position->id, $fields)->assertOk();
        $this->get($url)->assertOk()->assertSee($fields['title']);
        $this->post($adminPath.'/'.$position->id.'/an')->assertRedirect();
        $this->get($url)->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee($fields['title']);
    }
}
