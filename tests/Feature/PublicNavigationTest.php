<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\ProductCategory;
use Database\Seeders\PublicNavigationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class PublicNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_reuses_existing_public_records_and_preserves_legacy_urls(): void
    {
        BusinessArea::create(['name' => 'Nội thất', 'slug' => 'noi-that', 'status' => 'published', 'body' => 'Nội dung đã công bố.']);
        ProductCategory::create(['name' => 'Bê tông khí chưng áp', 'slug' => 'be-tong-khi-chung-ap', 'is_active' => true]);
        ProductCategory::create(['name' => 'Gạch AAC', 'slug' => 'gach-aac-cu', 'is_active' => true]);

        $this->seed(PublicNavigationSeeder::class);
        $this->seed(PublicNavigationSeeder::class);

        $this->assertDatabaseCount('business_areas', 4);
        $this->assertDatabaseCount('product_categories', 9);
        $this->assertDatabaseHas('business_areas', ['slug' => 'noi-that', 'body' => 'Nội dung đã công bố.']);
        $this->get('/')->assertOk()
            ->assertSee(route('website.areas.show', 'noi-that'))
            ->assertSee(route('catalogue.category', 'gach-aac-cu'));
        $this->get('/linh-vuc/noi-that')->assertOk();
        $this->get('/san-pham/nhom/be-tong-khi-chung-ap')->assertOk();
        $this->get('/san-pham/nhom/gach-aac-cu')->assertOk()->assertSee('Chưa có sản phẩm trong nhóm này');
    }

    public function test_drafts_and_hidden_groups_are_omitted_and_never_published_by_the_seeder(): void
    {
        BusinessArea::create(['name' => 'Mỹ thuật', 'slug' => 'my-thuat', 'status' => 'draft']);
        ProductCategory::create(['name' => 'Gạch AAC', 'slug' => 'gach-aac', 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertDontSee(route('website.areas.show', 'my-thuat'))
            ->assertDontSee(route('catalogue.category', 'gach-aac'));

        try {
            $this->seed(PublicNavigationSeeder::class);
            $this->fail('Bản nháp phải được giữ riêng.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('my-thuat', $exception->getMessage());
        }

        $this->assertDatabaseCount('business_areas', 1);
        $this->assertDatabaseCount('product_categories', 1);
        $this->assertDatabaseHas('business_areas', ['slug' => 'my-thuat', 'status' => 'draft']);
        $this->assertDatabaseHas('product_categories', ['slug' => 'gach-aac', 'is_active' => false]);
    }
}
