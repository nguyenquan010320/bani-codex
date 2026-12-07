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

    public function test_home_shows_one_published_project_per_area_with_preference_and_no_card_limit(): void
    {
        $selected = [];
        $areas = [];
        foreach (range(1, 6) as $index) {
            $area = BusinessArea::create([
                'name' => "Lĩnh vực $index", 'slug' => "linh-vuc-$index", 'status' => 'published', 'sort_order' => $index,
            ]);
            $project = Project::create([
                'title' => "Dự án $index", 'slug' => "du-an-$index", 'status' => $index <= 4 ? 'published' : 'draft',
                'published_at' => now()->subDay(),
            ]);
            $area->projects()->attach($project);
            $areas[] = $area;
            $selected[] = $project;
        }
        $fallback = $areas[4]->projects()->create([
            'title' => 'Dự án mới hơn', 'slug' => 'du-an-moi-hon', 'status' => 'draft',
        ]);
        $this->assertOrder('projects', 'title', array_slice($selected, 0, 4));

        foreach ([$selected[4], $selected[5], $fallback] as $project) {
            $project->update(['status' => 'published', 'published_at' => now()]);
        }
        $this->assertOrder('projects', 'title', [...array_slice($selected, 0, 4), $fallback, $selected[5]]);
        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->post(route('staff.website.home.featured', 'du-an'), [
                'featured_du_an' => array_column($selected, 'id'),
            ])->assertStatus(303);
        $this->assertOrder('projects', 'title', $selected);

        $this->get('/')->assertViewHas('projects', fn ($projects) => $projects->pluck('url')->all() ===
            array_map(fn (BusinessArea $area) => route('website.projects', ['linh_vuc' => $area->slug]), $areas));
        $this->get('/du-an?linh_vuc=linh-vuc-5')->assertOk()->assertSee($selected[4]->title)->assertDontSee($selected[5]->title);

        $selected[4]->update(['status' => 'hidden']);
        $areas[5]->update(['status' => 'hidden']);
        $this->assertOrder('projects', 'title', [...array_slice($selected, 0, 4), $fallback]);
    }

    private function createPublicRecords(): array
    {
        $primary = ProductCategory::create(['name' => 'Nhóm chính', 'slug' => 'chinh', 'is_active' => true]);
        $secondary = ProductCategory::create(['name' => 'Nhóm phụ', 'slug' => 'phu', 'is_active' => true]);
        $area = BusinessArea::create(['name' => 'Lĩnh vực chính', 'slug' => 'linh-vuc-chinh', 'status' => 'published']);
        $secondArea = BusinessArea::create(['name' => 'Lĩnh vực phụ', 'slug' => 'linh-vuc-phu', 'status' => 'published']);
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
        $titles = array_map(fn ($record) => $record->{$label}, $records);
        $this->get('/')->assertOk()->assertViewHas($viewKey, fn ($items) => $items->pluck($label)->all() === $titles);
    }
}
