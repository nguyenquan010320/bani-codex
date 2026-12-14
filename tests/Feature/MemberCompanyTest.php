<?php

namespace Tests\Feature;

use App\Models\MemberCompany;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MemberCompanyTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_add_edit_publish_hide_and_remove_a_member_logo(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $this->get(route('staff.home'))->assertOk()->assertSee('Đối tác chiến lược');
        $this->get(route('staff.members.index'))->assertOk()->assertSee('Chưa có đối tác chiến lược.');
        $this->get(route('staff.members.create'))->assertOk();

        $this->post(route('staff.members.store'), [
            'name' => 'Công ty kiểm thử', 'website_url' => 'https://member.example.test/', 'is_visible' => '0',
            'logo' => $this->logo('logo.png'),
        ])->assertStatus(303)->assertRedirect(route('staff.members.index'));

        $member = MemberCompany::sole();
        $file = $member->logoFile;
        $publicLogo = route('website.members.logo', ['member' => $member, 'file' => $file->id]);
        Storage::disk('local')->assertExists($file->storage_path);
        $this->get(route('staff.members.edit', $member))->assertOk()->assertSee('Công ty kiểm thử');
        $this->get(route('staff.members.logo', ['member' => $member, 'file' => $file->id]))->assertOk();
        $this->get($publicLogo)->assertNotFound();
        $this->get('/')->assertOk()->assertDontSee('Công ty kiểm thử');

        $this->post(route('staff.members.visibility', $member), ['is_visible' => '1'])->assertStatus(303);
        $this->get($publicLogo)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get('/')->assertOk()->assertSee('Công ty kiểm thử')
            ->assertSee('href="https://member.example.test/"', false)->assertSee($publicLogo, false);

        $this->post(route('staff.members.update', $member), [
            'name' => 'Tên cập nhật', 'website_url' => 'https://updated.example.test/', 'is_visible' => '1',
            'logo' => $this->logo('logo-moi.png'),
        ])->assertStatus(303);
        $this->assertNotSame($file->id, $member->refresh()->logo_file_id);
        $this->get($publicLogo)->assertNotFound();
        $this->get('/')->assertOk()->assertSee('Tên cập nhật')->assertSee('https://updated.example.test/', false);

        $this->post(route('staff.members.update', $member), [
            'name' => 'Tên cập nhật', 'website_url' => '', 'is_visible' => '1', 'remove_logo' => '1',
        ])->assertStatus(303);
        $this->assertNull($member->refresh()->logo_file_id);
        $this->assertNull($member->website_url);
        $this->get('/')->assertOk()->assertSee('Logo chờ cung cấp');
        $this->post(route('staff.members.visibility', $member), ['is_visible' => '0'])->assertStatus(303);
        $this->get('/')->assertOk()->assertDontSee('Đối tác chiến lược');
    }

    public function test_members_reject_invalid_uploads_and_links_and_require_an_admin(): void
    {
        Storage::fake('local');
        $this->get(route('staff.members.index'))->assertRedirect(route('staff.login'));
        $this->actingAs(User::factory()->create(['role' => 'editor']))
            ->get(route('staff.members.index'))->assertForbidden();
        $this->post(route('staff.members.store'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('staff.members.store'), [
                'name' => 'Công ty kiểm thử', 'website_url' => 'ftp://example.test/', 'is_visible' => '0',
                'logo' => UploadedFile::fake()->createWithContent('invalid.txt', 'not an image'),
            ])->assertSessionHasErrors(['website_url', 'logo']);
        $this->assertDatabaseCount('member_companies', 0);
        $this->assertDatabaseCount('media_files', 0);
    }

    public function test_admin_can_reorder_members_and_visibility_keeps_the_original_position(): void
    {
        $members = collect(['Công ty A', 'Công ty B', 'Công ty C'])
            ->map(fn (string $name) => MemberCompany::create(['name' => $name, 'is_visible' => true]));
        [$first, $second, $third] = $members->all();
        $index = route('staff.members.index');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get($index)->assertOk()->assertSeeInOrder($members->pluck('name')->all());
        $this->post(route('staff.members.reorder', $third), ['direction' => 'up'])
            ->assertStatus(303)->assertRedirect($index.'#member-'.$third->id);
        $expected = ['Công ty A', 'Công ty C', 'Công ty B'];
        $this->get($index)->assertOk()->assertViewHas('members', fn ($list) => $list->pluck('name')->all() === $expected);
        $this->get('/')->assertOk()->assertViewHas('partners', fn ($list) => array_column($list, 'name') === $expected);

        $this->post(route('staff.members.visibility', $third), ['is_visible' => '0'])->assertStatus(303);
        $this->get('/')->assertOk()->assertViewHas('partners', fn ($list) => array_column($list, 'name') === [$first->name, $second->name]);
        $this->post(route('staff.members.visibility', $third), ['is_visible' => '1'])->assertStatus(303);
        $this->post(route('staff.members.store'), ['name' => 'Công ty D', 'is_visible' => '1'])->assertStatus(303);
        $expected[] = 'Công ty D';
        $this->get($index)->assertOk()->assertViewHas('members', fn ($list) => $list->pluck('name')->all() === $expected);
        $this->get('/')->assertOk()->assertViewHas('partners', fn ($list) => array_column($list, 'name') === $expected);

        foreach (MemberCompany::all() as $member) {
            $this->post(route('staff.members.visibility', $member), ['is_visible' => '0'])->assertStatus(303);
        }
        $this->app->instance('env', 'production');
        $this->get('/')->assertOk()->assertDontSee('<section id="cong-ty-thanh-vien"', false)
            ->assertSee('<div id="cong-ty-thanh-vien"></div>', false);
        $this->app->instance('env', 'local');
        $this->get('/')->assertOk()->assertSee('id="cong-ty-thanh-vien"', false)->assertSee('Bố cục minh họa')->assertDontSee($third->name);
    }

    public function test_reordering_requires_admin_and_rejects_invalid_directions(): void
    {
        $first = MemberCompany::create(['name' => 'Đơn vị 1']);
        MemberCompany::create(['name' => 'Đơn vị 2']);
        $action = route('staff.members.reorder', $first);
        foreach (['editor', 'sales'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('staff.members.index'))->assertForbidden();
            $this->post($action, ['direction' => 'down'])->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post($action, ['direction' => 'sideways'])->assertSessionHasErrors('direction');
        $this->post($action, ['direction' => 'up'])->assertStatus(303);
        $this->assertNull($first->refresh()->sort_order);
    }

    public function test_moving_the_first_member_on_the_second_page_returns_to_its_new_page(): void
    {
        for ($position = 1; $position <= 21; $position++) {
            MemberCompany::create(['name' => 'Đơn vị '.$position]);
        }
        $member = MemberCompany::where('name', 'Đơn vị 21')->sole();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('staff.members.index', ['page' => 2]))->assertOk()
            ->assertViewHas('members', fn ($list) => $list->pluck('name')->all() === ['Đơn vị 21']);
        $this->post(route('staff.members.reorder', $member), ['direction' => 'up'])
            ->assertRedirect(route('staff.members.index').'#member-'.$member->id);
        $this->get(route('staff.members.index'))->assertOk()
            ->assertViewHas('members', fn ($list) => $list->last()->id === $member->id);
        $this->post(route('staff.members.reorder', $member), ['direction' => 'down'])
            ->assertRedirect(route('staff.members.index', ['page' => 2]).'#member-'.$member->id);
    }

    public function test_company_changes_are_isolated_from_the_legacy_partner_directory(): void
    {
        Storage::fake('local');
        $partner = MemberCompany::create(['name' => 'Đối tác đã có', 'is_visible' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $index = route('staff.companies.index');

        $this->get($index)->assertOk()->assertSee('Chưa có công ty thành viên.');
        $this->get(route('staff.members.list'))->assertOk()->assertSee($partner->name);
        $this->post(route('staff.companies.store'), [
            'name' => 'Công ty mới', 'is_visible' => '0', 'logo' => $this->logo('company.png'),
        ])->assertStatus(303)->assertRedirect($index);
        $company = MemberCompany::where('directory', 'company')->sole();
        $logo = route('website.members.logo', ['member' => $company, 'file' => $company->logo_file_id]);
        $this->get($logo)->assertNotFound();
        $this->get('/?stitch-preview=1')->assertOk()
            ->assertViewHas('memberCompanies', [])->assertViewHas('partners', fn ($items) => count($items) === 1)
            ->assertDontSee('Bố cục minh họa');

        $this->post(route('staff.companies.update', $company), [
            'name' => 'Công ty đã duyệt', 'website_url' => 'https://company.example.test/', 'is_visible' => '1',
            'logo' => $this->logo('company-new.png'),
        ])->assertStatus(303);
        $company->refresh();
        $this->get($logo)->assertNotFound();
        $this->get(route('website.members.logo', ['member' => $company, 'file' => $company->logo_file_id]))->assertOk();
        $this->get('/')->assertOk()->assertViewHas('memberCompanies', fn ($items) => array_column($items, 'name') === ['Công ty đã duyệt'])
            ->assertViewHas('partners', fn ($items) => array_column($items, 'name') === ['Đối tác đã có'])
            ->assertSee('href="https://company.example.test/"', false);

        $this->get(route('staff.members.index'))->assertOk()->assertDontSee($company->name);
        $this->get($index)->assertOk()->assertDontSee($partner->name);
        $this->get(route('staff.members.edit', $company))->assertNotFound();
        $this->get(route('staff.companies.edit', $partner))->assertNotFound();
        $this->get(route('staff.members.logo', ['member' => $company, 'file' => $company->logo_file_id]))->assertNotFound();
        $this->post(route('staff.members.update', $company), ['name' => 'Sai nhóm'])->assertNotFound();
        $this->post(route('staff.companies.visibility', $partner), ['is_visible' => '0'])->assertNotFound();
        $this->post(route('staff.companies.reorder', $partner), ['direction' => 'up'])->assertNotFound();
        $this->assertTrue($partner->refresh()->is_visible);

        $this->post(route('staff.companies.visibility', $company), ['is_visible' => '0'])->assertStatus(303);
        $this->app->instance('env', 'production');
        $this->get('/')->assertOk()->assertViewHas('memberCompanies', [])->assertSee($partner->name);
    }

    public function test_editors_and_sales_cannot_save_member_companies_directly(): void
    {
        foreach (['editor', 'sales'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('staff.companies.index'))->assertForbidden();
            $this->post(route('staff.companies.store'), ['name' => 'Thử tạo', 'is_visible' => '1'])->assertForbidden();
            foreach (['update', 'visibility', 'reorder'] as $action) {
                $this->post(route('staff.companies.'.$action, 1))->assertForbidden();
            }
        }

        $this->assertDatabaseCount('member_companies', 0);
    }

    private function logo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jxWQAAAAASUVORK5CYII=',
        ));
    }
}
