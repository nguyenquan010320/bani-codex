<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\ProductCategory;
use App\Models\PublicMenuSetting;
use App\Models\User;
use App\Support\PublicMenu;
use Database\Seeders\PublicNavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaffMenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_initial_menu_uses_the_existing_public_links_in_their_original_order(): void
    {
        BusinessArea::create(['name' => 'Nội thất', 'slug' => 'noi-that', 'status' => 'published']);
        ProductCategory::create(['name' => 'Gạch AAC', 'slug' => 'gach-aac-cu', 'is_active' => true]);
        $this->seed(PublicNavigationSeeder::class);

        $this->assertNull(PublicMenuSetting::findOrFail(1)->groups);
        $menu = collect(PublicMenu::forPublic())->keyBy('id');
        $this->assertSame(['Trang chủ', 'Giới thiệu', 'Sản phẩm', 'Lĩnh vực', 'Dự án', 'Tin tức', 'Liên hệ'], $menu->pluck('label')->all());
        $this->assertSame(['Gạch AAC', 'Tấm panel ALC', 'Vật tư phụ bê tông khí chưng áp', 'Nội thất', 'Tranh sơn mài', 'Phù điêu', 'Tượng', 'Bất động sản'],
            array_column($menu['catalogue']['children'], 'label'));
        $this->assertSame(['Bê tông khí chưng áp', 'Nội thất & kiến trúc', 'Mỹ thuật', 'Bất động sản'],
            array_column($menu['areas']['children'], 'label'));
        $this->assertSame(route('catalogue.category', 'gach-aac-cu'), $menu['catalogue']['children'][0]['url']);
        $this->assertSame(route('website.areas.show', 'noi-that'), $menu['areas']['children'][1]['url']);
    }

    public function test_admin_edits_two_levels_and_home_project_cards_do_not_use_the_managed_menu(): void
    {
        $this->seed(PublicNavigationSeeder::class);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('staff.menu.index'))->assertOk()->assertSee('Quản lý menu');

        $groups = PublicMenu::configured();
        $first = $groups['catalogue'][0];
        $parameters = ['group' => 'catalogue', 'item' => $first['id']];
        $this->post(route('staff.menu.update', $parameters), [
            'label' => 'Gạch bê tông AAC', 'target' => $first['target'], 'visible' => true,
        ])->assertStatus(303);
        $this->post(route('staff.menu.reorder', $parameters), ['direction' => 'down'])->assertStatus(303);
        $this->assertSame('Gạch bê tông AAC', PublicMenu::forPublic()[2]['children'][1]['label']);
        $this->assertSame(route('catalogue.category', 'gach-aac'), PublicMenu::forPublic()[2]['children'][1]['url']);

        $area = BusinessArea::where('slug', 'my-thuat')->firstOrFail();
        $this->post(route('staff.menu.store', ['group' => 'main']), [
            'target' => 'area:'.$area->id, 'visible' => true,
        ])->assertStatus(303);
        $newParent = collect(PublicMenu::forPublic())->last();
        $this->assertSame('Mỹ thuật', $newParent['label']);
        $this->post(route('staff.menu.store', ['group' => $newParent['id']]), [
            'target' => 'page:posts', 'visible' => true,
        ])->assertStatus(303);
        $this->assertSame('Tin tức', collect(PublicMenu::forPublic())->last()['children'][0]['label']);
        $this->post(route('staff.menu.store', ['group' => $first['id']]), [
            'target' => 'page:posts', 'visible' => true,
        ])->assertNotFound();

        $project = $area->projects()->create([
            'title' => 'Dự án từ lĩnh vực đã công bố', 'slug' => 'du-an-mau', 'status' => 'published',
        ]);
        $parent = ['group' => PublicMenu::ROOT, 'item' => 'areas'];
        $this->post(route('staff.menu.visibility', $parent), ['visible' => false])->assertStatus(303);
        $this->assertNotContains('areas', array_column(PublicMenu::forPublic(), 'id'));
        $this->get('/')->assertOk()
            ->assertViewHas('areas', fn ($cards) =>
                $cards->pluck('label')->all() === ['Bê tông khí chưng áp', 'Nội thất & kiến trúc', 'Mỹ thuật', 'Bất động sản'])
            ->assertViewHas('projects', fn ($cards) =>
                $cards->pluck('url')->all() === [route('website.projects.show', $project->slug)]);
        $this->post(route('staff.menu.reorder', $parent), ['direction' => 'up'])->assertStatus(303);
        $this->post(route('staff.menu.visibility', $parent), ['visible' => true])->assertStatus(303);
        $this->assertSame('areas', PublicMenu::forPublic()[2]['id']);

        $this->post(route('staff.menu.update', $parameters), [
            'target' => 'page:missing', 'label' => 'Sai đích', 'visible' => true,
        ])->assertSessionHasErrors('target');
        $this->assertSame('Gạch bê tông AAC', PublicMenu::configured()['catalogue'][1]['label']);

        $this->post(route('staff.menu.update', $parameters), [
            'target' => $first['target'], 'label' => '', 'visible' => true,
        ])->assertStatus(303);
        $this->assertSame('Gạch AAC', collect(PublicMenu::forPublic())->firstWhere('id', 'catalogue')['children'][1]['label']);
        ProductCategory::where('slug', 'gach-aac')->firstOrFail()->update(['is_active' => false]);
        $this->assertNotContains('Gạch AAC', array_column(collect(PublicMenu::forPublic())->firstWhere('id', 'catalogue')['children'], 'label'));
        $this->get(route('staff.menu.index'))->assertOk()->assertSee('Đích chưa công khai');
    }

    public function test_editors_and_sales_cannot_view_or_save_the_menu(): void
    {
        $group = ['group' => 'main'];
        $item = $group + ['item' => 'home'];

        foreach (['editor', 'sales'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('staff.home'))->assertOk()->assertDontSee('Quản lý menu');
            $this->get(route('staff.menu.index'))->assertForbidden();
            $this->get(route('staff.menu.create'))->assertForbidden();
            $this->get(route('staff.menu.edit', $item))->assertForbidden();
            $this->post(route('staff.menu.store', $group), ['target' => 'page:home', 'visible' => true])->assertForbidden();
            $this->post(route('staff.menu.update', $item), ['target' => 'page:home', 'visible' => false])->assertForbidden();
            $this->post(route('staff.menu.visibility', $item), ['visible' => false])->assertForbidden();
            $this->post(route('staff.menu.reorder', $item), ['direction' => 'down'])->assertForbidden();
        }

        $this->assertNull(PublicMenuSetting::findOrFail(1)->groups);
    }
}
