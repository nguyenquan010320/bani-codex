<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\HomePageSetting;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Models\Project;
use App\Models\User;
use App\Support\HomeFeaturedSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeFeaturedItemsTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_editor_can_save_the_order_of_products_and_posts_and_clear_it(): void
    {
        [$products, , $posts] = $this->createPublicRecords();
        $this->actingAs(User::factory()->create(['role' => 'editor']));

        foreach ([
            [HomeFeaturedSection::Products, $products, 'products', 'name'],
            [HomeFeaturedSection::Posts, $posts, 'posts', 'title'],
        ] as [$section, $records, $viewKey, $label]) {
            $this->assertOrder($viewKey, $label, [$records[3], $records[2], $records[1]]);
            $this->post(route('staff.website.home.featured', $section->value), [
                $section->field() => [$records[1]->id, $records[0]->id, null],
            ])->assertRedirect(route('staff.website.home').'#noi-bat-'.$section->value)
                ->assertSessionHas('homepage_featured_saved', $section->value);
            $this->assertSame([$records[1]->id, $records[0]->id], $section->saved(HomePageSetting::current()));
            $this->get(route('staff.website.home'))->assertOk()->assertSee('Đã lưu thứ tự nổi bật.');
            $this->assertOrder($viewKey, $label, [$records[1], $records[0], $records[3]]);
        }

        $this->post(route('staff.website.home.featured', 'tin-tuc'), ['featured_tin_tuc' => []])->assertStatus(303);
        $this->assertOrder('posts', 'title', [$posts[3], $posts[2], $posts[1]]);
        $this->assertSame([$products[1]->id, $products[0]->id], HomeFeaturedSection::Products->saved(HomePageSetting::current()));
    }

    public function test_hidden_deleted_and_ineligible_selections_are_replaced_at_render_time(): void
    {
        [$products, $projects, $posts, $area] = $this->createPublicRecords();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $settings = HomePageSetting::current();
        $settings->featured_items = [
            'san-pham' => [$products[0]->id, $products[3]->id],
            'du-an' => [$projects[0]->id, $projects[3]->id],
            'tin-tuc' => [$posts[0]->id, $posts[1]->id],
        ];
        $settings->save();

        $products[0]->category->update(['is_active' => false]);
        $area->update(['status' => 'hidden']);
        $posts[0]->update(['status' => 'hidden']);
        $posts[1]->delete();
        $this->assertOrder('products', 'name', [$products[3], $products[2], $products[1]]);
        $this->assertOrder('projects', 'title', [$projects[3]]);
        $this->assertOrder('posts', 'title', [$posts[3], $posts[2]]);
        $this->get(route('staff.website.home'))->assertOk()
            ->assertSee($products[0]->name.' · Không còn công khai')
            ->assertSee($projects[0]->title.' · Không còn công khai')
            ->assertSee('Mục #'.$posts[1]->id.' · Đã bị xóa');

        // An existing unavailable selection may stay saved. It is always filtered out of the public result.
        $this->post(route('staff.website.home.featured', 'san-pham'), [
            'featured_san_pham' => [$products[0]->id, $products[3]->id],
        ])->assertStatus(303);
        $this->assertOrder('products', 'name', [$products[3], $products[2], $products[1]]);
    }

    public function test_rejects_ineligible_duplicates_excess_items_and_direct_sales_updates(): void
    {
        [$products, , $posts] = $this->createPublicRecords();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('staff.website.home.featured', 'san-pham');
        $products[0]->category->update(['is_active' => false]);
        $posts[0]->update(['status' => 'draft']);
        $this->post($url, ['featured_san_pham' => [$products[0]->id]])->assertSessionHasErrors('featured_san_pham');
        $this->post($url, ['featured_san_pham' => [$products[1]->id, $products[1]->id]])->assertSessionHasErrors('featured_san_pham.0');
        $this->post($url, ['featured_san_pham' => array_column($products, 'id')])->assertSessionHasErrors('featured_san_pham');
        $this->post(route('staff.website.home.featured', 'tin-tuc'), ['featured_tin_tuc' => [$posts[0]->id]])->assertSessionHasErrors('featured_tin_tuc');
        $this->post(route('staff.website.home.featured', 'unavailable'), [])->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => 'sales']));
        $this->get(route('staff.website.home'))->assertForbidden();
        foreach (HomeFeaturedSection::cases() as $section) {
            $this->post(route('staff.website.home.featured', $section->value), [$section->field() => []])->assertForbidden();
        }
        $this->assertNull(HomePageSetting::current()->featured_items);
    }

    public function test_project_cards_follow_the_area_menu_and_keep_empty_areas(): void
    {
        $menu = [
            'be-tong-khi-chung-ap' => 'Bê tông khí chưng áp',
            'noi-that' => 'Nội thất & kiến trúc',
            'my-thuat' => 'Mỹ thuật',
            'bat-dong-san' => 'Bất động sản',
        ];
        $areas = $projects = [];
        foreach ($menu + ['linh-vuc-5' => 'Lĩnh vực 5', 'linh-vuc-6' => 'Lĩnh vực 6'] as $slug => $label) {
            $area = BusinessArea::create([
                'name' => $slug === 'noi-that' ? 'Nội thất' : $label,
                'slug' => $slug, 'status' => 'published', 'sort_order' => 10 - count($areas),
            ]);
            $areas[$slug] = $area;
            $projects[$slug] = $area->projects()->create([
                'title' => 'Dự án '.$label, 'slug' => 'du-an-'.$slug,
                'status' => $slug === 'bat-dong-san' ? 'draft' : 'published', 'published_at' => now()->subDay(),
            ]);
        }
        $newestInterior = $areas['noi-that']->projects()->create([
            'title' => 'Dự án Nội thất mới nhất', 'slug' => 'du-an-noi-that-moi', 'status' => 'published', 'published_at' => now(),
        ]);
        $this->assertOrder('projects', 'title', [$projects['be-tong-khi-chung-ap'], $newestInterior, $projects['my-thuat'], null]);
        $this->get('/')->assertOk()->assertSee('Chưa có dự án được công bố')
            ->assertViewHas('areas', fn ($cards) => $cards->keys()->all() === array_keys($menu))
            ->assertViewHas('projects', fn ($cards) => $cards->pluck('area')->all() === array_values($menu)
                && $cards->pluck('url')->all() === array_map(
                    fn (string $slug) => route('website.projects', ['linh_vuc' => $slug]), array_keys($menu)
                ));

        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->post(route('staff.website.home.featured', 'du-an'), [
                'featured_du_an' => [$projects['linh-vuc-5']->id, $projects['noi-that']->id],
            ])->assertStatus(303);
        $this->assertOrder('projects', 'title', [$projects['be-tong-khi-chung-ap'], $projects['noi-that'], $projects['my-thuat'], null]);
        $this->get('/du-an?linh_vuc=noi-that')->assertOk()->assertSee($projects['noi-that']->title)
            ->assertDontSee($projects['linh-vuc-5']->title);
        $this->get('/du-an?linh_vuc=linh-vuc-5')->assertOk()->assertSee($projects['linh-vuc-5']->title);

        $projects['noi-that']->update(['status' => 'hidden']);
        $projects['my-thuat']->update(['status' => 'hidden']);
        $this->assertOrder('projects', 'title', [$projects['be-tong-khi-chung-ap'], $newestInterior, null, null]);
    }

    private function createPublicRecords(): array
    {
        $primary = ProductCategory::create(['name' => 'Nhóm chính', 'slug' => 'chinh', 'is_active' => true]);
        $secondary = ProductCategory::create(['name' => 'Nhóm phụ', 'slug' => 'phu', 'is_active' => true]);
        $area = BusinessArea::create(['name' => 'Lĩnh vực chính', 'slug' => 'be-tong-khi-chung-ap', 'status' => 'published']);
        $secondArea = BusinessArea::create(['name' => 'Lĩnh vực phụ', 'slug' => 'noi-that', 'status' => 'published']);
        $products = $projects = $posts = [];
        foreach (range(0, 3) as $index) {
            $fields = ['slug' => 'muc-'.$index, 'status' => 'published', 'published_at' => now()->addSeconds($index)];
            $products[] = ($index === 0 ? $secondary : $primary)->products()->create($fields + ['name' => 'Sản phẩm '.$index]);
            $project = Project::create($fields + ['title' => 'Dự án '.$index]);
            $project->areas()->attach($index === 0 ? $secondArea : $area);
            $projects[] = $project;
            $posts[] = Post::create($fields + ['title' => 'Tin tức '.$index]);
        }

        return [$products, $projects, $posts, $secondArea];
    }

    private function assertOrder(string $viewKey, string $label, array $records): void
    {
        $titles = array_map(fn ($record) => $record?->{$label}, $records);
        $this->get('/')->assertOk()->assertViewHas($viewKey, fn ($items) => $items->pluck($label)->all() === $titles);
    }
}
