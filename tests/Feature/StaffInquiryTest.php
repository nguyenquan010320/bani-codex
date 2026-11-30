<?php

namespace Tests\Feature;

use App\Models\Inquiry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class StaffInquiryTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_claim_and_process_requests_with_history_and_permissions(): void
    {
        $sales = User::factory()->create();
        $other = User::factory()->create();
        $editor = User::factory()->create(['role' => 'editor']);
        $admin = User::factory()->create(['role' => 'admin']);
        $inquiry = $this->inquiry();
        $path = '/quan-tri/yeu-cau/'.$inquiry->id;

        $this->get($path)->assertRedirect('/quan-tri/dang-nhap');
        $this->actingAs($editor)->get($path)->assertForbidden();
        $this->actingAs($sales)->get('/quan-tri/yeu-cau')->assertOk()->assertSee($inquiry->code());
        $this->get($path)->assertOk()->assertViewHas('allowedActions', ['claim' => url($path.'/tu-nhan')]);

        $expected = ['expected_status' => 'new', 'expected_assignee_id' => ''];
        $this->post($path.'/tu-nhan', $expected)->assertRedirect($path);
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'in_progress', 'assignee_id' => $sales->id]);

        $this->actingAs($other)->post($path.'/tu-nhan', $expected)->assertRedirect('/quan-tri/yeu-cau');
        $this->get($path)->assertForbidden();
        $this->post($path.'/ghi-chu', ['note' => 'Ghi chú giả'])->assertForbidden();

        $this->actingAs($sales)->get('/quan-tri/yeu-cau?status=in_progress&scope=mine')->assertOk()->assertSee($inquiry->code());
        $this->post($path.'/ghi-chu', ['note' => 'Đã liên hệ khách'])->assertRedirect($path);
        $this->post($path.'/hoan-tat', ['expected_status' => 'in_progress', 'expected_assignee_id' => $sales->id])->assertRedirect($path);
        $this->actingAs($admin)->post($path.'/mo-lai', [
            'expected_status' => 'completed', 'expected_assignee_id' => $sales->id, 'assignee_id' => $other->id,
        ])->assertRedirect($path);
        $this->assertDatabaseHas('inquiries', ['id' => $inquiry->id, 'status' => 'in_progress', 'assignee_id' => $other->id]);
        $this->assertDatabaseCount('inquiry_events', 4);
        $this->get($path)->assertOk()->assertSee('Đã liên hệ khách');
    }

    public function test_admin_can_retry_failed_email_without_changing_processing_status(): void
    {
        $inquiry = $this->inquiry();
        $inquiry->forceFill(['notification_status' => 'failed', 'notification_attempts' => 1])->save();
        $admin = User::factory()->create(['role' => 'admin']);
        config(['bani.inquiry_mail_to' => 'kinhdoanh@example.test']);

        $this->actingAs($admin)->post(route('staff.inquiries.retryNotification', $inquiry))
            ->assertRedirect(route('staff.inquiries.show', $inquiry));

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id, 'status' => 'new', 'notification_status' => 'sent', 'notification_attempts' => 2,
        ]);
    }

    public function test_inactive_staff_cannot_continue_to_use_an_authenticated_session(): void
    {
        $sales = User::factory()->create(['is_active' => false]);
        $this->actingAs($sales)->get('/quan-tri/yeu-cau')->assertRedirect('/quan-tri/dang-nhap');
        $this->assertGuest();
    }

    private function inquiry(): Inquiry
    {
        return Inquiry::create([
            'type' => 'general', 'name' => 'Khách thử nghiệm', 'phone' => '0901234567',
            'submission_token' => (string) Str::uuid(), 'submission_hash' => hash('sha256', 'test'),
        ]);
    }
}
