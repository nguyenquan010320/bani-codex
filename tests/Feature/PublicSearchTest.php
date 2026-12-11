<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_matches_titles_and_summaries_of_public_content_only(): void
    {
        $category = ProductCategory::create(['name' => 'Nhóm công khai', 'slug' => 'nhom-cong-khai', 'is_active' => true]);
        $hiddenCategory = ProductCategory::create(['name' => 'Nhóm ẩn', 'slug' => 'nhom-an', 'is_active' => false]);
        $category->products()->create(['name' => 'Gạch AAC thử nghiệm', 'slug' => 'gach-aac-thu', 'status' => 'published']);
        $category->products()->create(['name' => 'Gạch AAC bản nháp', 'slug' => 'gach-aac-nhap', 'status' => 'draft']);
        $hiddenCategory->products()->create(['name' => 'Gạch AAC trong nhóm ẩn', 'slug' => 'gach-aac-nhom-an', 'status' => 'published']);

        $area = BusinessArea::create(['name' => 'Lĩnh vực thử', 'slug' => 'linh-vuc-thu', 'status' => 'published']);
        $project = Project::create([
            'title' => 'Dự án vách ngăn', 'slug' => 'du-an-vach-ngan',
            'summary' => 'Hồ sơ có sử dụng gạch AAC.', 'status' => 'published',
        ]);
        $project->areas()->attach($area);
        Project::create(['title' => 'Gạch AAC chưa có lĩnh vực công khai', 'slug' => 'du-an-thieu-linh-vuc', 'status' => 'published']);
        Post::create(['title' => 'Hướng dẫn chọn gạch AAC', 'slug' => 'chon-gach-aac', 'status' => 'published']);
        Post::create(['title' => 'Gạch AAC đã ẩn', 'slug' => 'gach-aac-da-an', 'status' => 'hidden']);
        Post::create(['title' => 'Chỉ khớp nội dung dài', 'slug' => 'chi-co-noi-dung-dai', 'body' => 'Gạch AAC', 'status' => 'published']);

        $this->get(route('website.search', ['q' => 'GẠCH AAC']))
            ->assertOk()
            ->assertSee('3 kết quả cho “GẠCH AAC”')
            ->assertSee('value="GẠCH AAC"', false)
            ->assertSee(route('catalogue.show', 'gach-aac-thu'))
            ->assertSee(route('website.projects.show', $project->slug))
            ->assertSee(route('website.posts.show', 'chon-gach-aac'))
            ->assertDontSee('Gạch AAC bản nháp')
            ->assertDontSee('Gạch AAC trong nhóm ẩn')
            ->assertDontSee('Gạch AAC chưa có lĩnh vực công khai')
            ->assertDontSee('Gạch AAC đã ẩn')
            ->assertDontSee('Chỉ khớp nội dung dài');
    }

    public function test_search_handles_empty_input_and_treats_wildcards_as_literal_characters(): void
    {
        Post::create(['title' => 'Quy cách mẫu', 'slug' => 'quy-cach-mau', 'status' => 'published']);

        $this->get(route('website.search'))->assertOk()->assertSee('Nhập từ khóa để tìm sản phẩm, dự án hoặc tin tức.');
        $this->get(route('website.search', ['q' => ['invalid']]))->assertOk()->assertSee('Nhập từ khóa');
        $this->get(route('website.search', ['q' => '%_']))
            ->assertOk()->assertSee('Không tìm thấy kết quả cho “%_”.')->assertDontSee('Quy cách mẫu');
    }
}
