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
        $this->get(route('staff.home'))->assertOk()->assertSee('Công ty thành viên');
        $this->get(route('staff.members.index'))->assertOk()->assertSee('Chưa có công ty thành viên.');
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
        $this->get('/')->assertOk()->assertDontSee('Công ty thành viên');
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

    private function logo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jxWQAAAAASUVORK5CYII=',
        ));
    }
}
