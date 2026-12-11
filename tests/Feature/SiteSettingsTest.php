<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\InquiryNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = '/quan-tri/cau-hinh';

    public function test_legacy_defaults_survive_and_saved_nulls_stay_cleared(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SiteSetting::create(['id' => 1, 'brand_name' => 'Bani Group', 'public_phone' => '09 6263 3855']);
        config(['bani.contact.facebook_url' => 'https://www.facebook.com/configured-default']);

        $this->actingAs($admin)->get(self::SETTINGS)->assertOk()->assertViewHas('values', fn (array $values) =>
            $values['public_phone'] === '09 6263 3855' && $values['second_phone'] === config('bani.contact.second_phone')
            && $values['address'] === config('bani.contact.address') && $values['maps_url'] === config('bani.contact.maps_url')
            && $values['maps_embed_url'] === config('bani.contact.maps_embed_url')
        );
        $this->post(self::SETTINGS, ['brand_name' => 'Bani Group', 'public_phone' => '0901 234 567',
            'second_phone' => '+84 (945) 394-388', 'facebook_url' => 'https://www.facebook.com/bani-test',
        ])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertOk()->assertSee('href="tel:0901234567"', false)
            ->assertSee('href="tel:+84945394388"', false)->assertSee('https://www.facebook.com/bani-test');

        $this->post(self::SETTINGS, ['brand_name' => 'Bani Group', 'public_phone' => '', 'facebook_url' => ''])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $cleared = $this->get(self::SETTINGS)->viewData('clearedFields');
        $this->assertEqualsCanonicalizing(['public_phone', 'facebook_url'], $cleared);
        $this->app->instance('env', 'production');
        $this->get('/lien-he?stitch-preview=1')->assertOk()->assertDontSee('tel:0962633855')
            ->assertDontSee('configured-default')->assertDontSee('Xem fanpage Facebook');
        $this->app->instance('env', 'local');
        $this->get('/lien-he')->assertSee('Chưa cấu hình liên kết')->assertDontSee('configured-default');
    }

    public function test_contact_bar_uses_published_channels_and_the_primary_hotline(): void
    {
        $this->app->instance('env', 'local');
        config([
            'bani.contact.zalo_url' => null,
            'bani.contact.facebook_url' => null,
        ]);
        $this->get('/')->assertOk()->assertSeeInOrder([
            'Zalo — Chưa cấu hình', 'Facebook — Chưa cấu hình',
            'Gọi hotline 09 6263 3855',
        ]);

        $this->app->instance('env', 'testing');
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        $values = ['brand_name' => 'Bani Group', 'public_phone' => '0901 234 567',
            'second_phone' => '0902 345 678', 'zalo_url' => 'https://zalo.me/oa-test',
            'facebook_url' => 'https://www.facebook.com/fanpage-test',
        ];
        $this->post(self::SETTINGS, $values)->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertOk()->assertSeeInOrder([
            'href="https://zalo.me/oa-test"', 'href="https://www.facebook.com/fanpage-test"',
            'href="tel:0901234567"',
        ], false)->assertDontSee('Gọi hotline 0902 345 678');

        $this->post(self::SETTINGS, array_replace($values, ['facebook_url' => '', 'public_phone' => '']))->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->app->instance('env', 'local');
        $this->get('/')->assertSee('Facebook — Chưa cấu hình')->assertSee('Hotline — Chưa cấu hình');
        $this->app->instance('env', 'production');
        $this->get('/')->assertDontSee('Facebook — Chưa cấu hình')
            ->assertDontSee('Hotline — Chưa cấu hình')->assertDontSee('Gọi hotline 0902 345 678');
    }

    public function test_invalid_phone_preserves_the_attempt_and_the_previous_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        SiteSetting::create(['id' => 1, 'brand_name' => 'Bani Group', 'public_phone' => '09 6263 3855']);

        $this->actingAs($admin)->from(self::SETTINGS)->followingRedirects()->post(self::SETTINGS, [
            'brand_name' => 'Tên chưa lưu', 'public_phone' => '1-----2', 'second_phone' => '1-----2',
        ])->assertOk()->assertSee('id="settings-public_phone-error"', false)
            ->assertSee('id="settings-second_phone-error"', false)->assertSee('value="1-----2"', false);
        $this->assertSame('Bani Group', SiteSetting::sole()->brand_name);
        $this->assertNull(SiteSetting::sole()->contact_overrides);
        $this->get('/lien-he')->assertSee('href="tel:0962633855"', false);
    }

    public function test_map_confirmation_replacement_and_removal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $data = ['brand_name' => 'Bani Group', 'address' => 'Địa chỉ thử'];
        $this->post(self::SETTINGS, $data)->assertSessionHasErrors('maps_confirmed');
        $this->post(self::SETTINGS, $data + ['maps_confirmed' => '1'])->assertStatus(303);
        $this->post(self::SETTINGS, $data + ['maps_embed_url' => '<iframe src="https://www.google.com/maps/embed?pb=test"></iframe>'])
            ->assertSessionHasErrors('maps_embed_url');
        $this->post(self::SETTINGS, $data + ['maps_embed_url' => 'https://www.google.com/maps/embed'])
            ->assertSessionHasErrors('maps_embed_url');
        $this->post(self::SETTINGS, array_replace($data, ['address' => 'Địa chỉ đã đối chiếu',
            'maps_url' => 'https://maps.app.goo.gl/bani-settings-test', 'maps_embed_url' => 'https://www.google.com/maps/embed?pb=settings-test',
        ]))->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertSee('Địa chỉ đã đối chiếu')->assertDontSee('href="https://maps.app.goo.gl/bani-settings-test"', false)
            ->assertSee('https://www.google.com/maps/embed?pb=settings-test');

        $this->post(self::SETTINGS, $data + ['remove_maps' => '1'])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertDontSee('id="contact-map"', false)->assertDontSee('id="footer-map"', false);
        $cleared = $this->get(self::SETTINGS)->viewData('clearedFields');
        $this->assertEqualsCanonicalizing(['maps_url', 'maps_embed_url'], $cleared);
    }

    public function test_recipient_applies_to_initial_and_retry_notifications_without_public_disclosure(): void
    {
        config(['bani.inquiry_mail_to' => 'default@example.test']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(self::SETTINGS, ['brand_name' => 'Bani Group', 'inquiry_mail_to' => 'new@example.test'])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->get('/lien-he')->assertDontSee('new@example.test');

        $inquiry = Inquiry::create(['type' => 'general', 'name' => 'Khách thử', 'email' => 'customer@example.test',
            'submission_token' => (string) Str::uuid(), 'submission_hash' => hash('sha256', 'settings-mail'),
        ]);
        $service = app(InquiryNotification::class);
        $this->assertSame('sent', $service->send($inquiry->id));
        $messages = Mail::getSymfonyTransport()->messages();
        $this->assertSame('new@example.test', $messages->last()->getEnvelope()->getRecipients()[0]->getAddress());
        $inquiry->forceFill(['notification_status' => 'failed'])->save();

        $this->post(self::SETTINGS, ['brand_name' => 'Bani Group', 'inquiry_mail_to' => 'retry@example.test'])->assertStatus(303);
        $this->app->forgetScopedInstances();
        $this->post('/quan-tri/yeu-cau/'.$inquiry->id.'/gui-lai-thong-bao')->assertStatus(303);
        $this->assertSame('retry@example.test', $messages->last()->getEnvelope()->getRecipients()[0]->getAddress());
    }

    public function test_staff_without_admin_role_are_blocked_and_error_page_needs_no_setting_query(): void
    {
        foreach (['editor', 'sales'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(self::SETTINGS)->assertForbidden();
            $this->post(self::SETTINGS, ['brand_name' => 'Chưa lưu'])->assertForbidden();
        }

        Route::get('/settings-test-503', fn () => abort(503));
        DB::connection()->beforeExecuting(function (): never {
            throw new \RuntimeException('The error page must not query its settings');
        });
        $this->get('/settings-test-503')->assertStatus(503)->assertSee('Dịch vụ tạm thời gián đoạn')->assertSee('tel:0962633855');
    }
}
