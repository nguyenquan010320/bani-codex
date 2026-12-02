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

        $failed = route('staff.inquiries.index', ['q' => $inquiry->code(), 'notification' => 'failed']);
        $this->actingAs($admin)->get($failed)->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->total() === 1);
        $this->post(route('staff.inquiries.retryNotification', $inquiry))
            ->assertRedirect(route('staff.inquiries.show', $inquiry));

        $this->assertDatabaseHas('inquiries', [
            'id' => $inquiry->id, 'status' => 'new', 'notification_status' => 'sent', 'notification_attempts' => 2,
        ]);
        $this->get($failed)->assertOk()->assertSee('Không có kết quả')
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->total() === 0);
    }

    public function test_staff_can_search_existing_inquiry_codes_names_phones_and_emails(): void
    {
        $inquiry = $this->inquiry(['id' => 19, 'name' => 'Nguyễn Minh 100% mã_A', 'phone' => '090 123-45.67', 'email' => 'minh.thu@example.test']);
        $other = $this->inquiry(['id' => 190, 'name' => 'Nguyễn khác 100X mãBA', 'phone' => '0921234567']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        foreach (['BG-19', 'bg-19', 'Nguyễn Minh', '0901234567', '(090) 123 45 67', 'minh.thu@', '100% mã_'] as $keyword) {
            $this->get(route('staff.inquiries.index', ['q' => $keyword]))->assertOk()
                ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->pluck('code')->all() === [$inquiry->code()]);
        }
        $this->get(route('staff.inquiries.index', ['q' => $other->code()]))->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->pluck('code')->all() === ['BG-190']);
        $this->get('/quan-tri/yeu-cau?q[]=BG-19')->assertNotFound();
    }

    public function test_search_and_email_filter_only_match_inquiries_in_the_staff_members_scope(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sales = User::factory()->create();
        $other = User::factory()->create();
        $editor = User::factory()->create(['role' => 'editor']);
        $mine = $this->inquiry(['name' => 'Khách Alpha của tôi', 'status' => 'in_progress', 'assignee_id' => $sales->id, 'notification_status' => 'failed']);
        $hidden = $this->inquiry(['name' => 'Khách khác', 'email' => 'alpha@example.test', 'status' => 'in_progress', 'assignee_id' => $other->id, 'notification_status' => 'failed']);
        $open = $this->inquiry(['name' => 'Khách Alpha chưa giao', 'notification_status' => 'failed']);
        $this->inquiry(['name' => 'Khách Alpha đã gửi', 'status' => 'in_progress', 'assignee_id' => $sales->id, 'notification_status' => 'sent']);
        $filters = ['q' => 'Alpha', 'notification' => 'failed', 'status' => 'in_progress'];

        $this->actingAs($admin)->get(route('staff.inquiries.index', $filters + ['scope' => 'all']))->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->pluck('code')->all() === [$hidden->code(), $mine->code()]);
        $this->actingAs($sales)->get(route('staff.inquiries.index', $filters + ['scope' => 'mine']))->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->pluck('code')->all() === [$mine->code()]);
        $this->get(route('staff.inquiries.index', array_replace($filters, ['scope' => 'unassigned', 'status' => 'all'])))->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->pluck('code')->all() === [$open->code()]);
        $this->get(route('staff.inquiries.index', array_replace($filters, ['q' => $hidden->code(), 'scope' => 'mine'])))->assertOk()
            ->assertSee('Không có kết quả')->assertSee('Xóa lọc')
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->total() === 0);
        $this->get(route('staff.inquiries.show', $hidden))->assertForbidden();
        $this->actingAs($editor)->get(route('staff.inquiries.index', $filters))->assertForbidden();
    }

    public function test_inbox_pagination_preserves_search_and_filters(): void
    {
        for ($index = 1; $index <= 22; $index++) {
            $this->inquiry(['name' => 'Trang kiểm thử '.$index, 'notification_status' => 'failed']);
        }
        $this->inquiry(['name' => 'Trang kiểm thử đã gửi', 'notification_status' => 'sent']);
        $this->inquiry(['name' => 'Hồ sơ ngoài tìm kiếm', 'notification_status' => 'failed']);
        $filters = ['status' => 'all', 'scope' => 'unassigned', 'q' => 'Trang kiểm thử', 'notification' => 'failed'];
        $first = $this->actingAs(User::factory()->create(['role' => 'admin']))->get(route('staff.inquiries.index', $filters))->assertOk();
        $inquiries = $first->viewData('inquiries');
        $this->assertSame(22, $inquiries->total());
        parse_str(parse_url($inquiries->nextPageUrl(), PHP_URL_QUERY), $next);
        $this->assertSame($filters + ['page' => '2'], $next);
        $this->get($inquiries->nextPageUrl())->assertOk()
            ->assertViewHas('inquiries', fn ($inquiries) => $inquiries->currentPage() === 2 && $inquiries->count() === 2);
    }

    public function test_inactive_staff_cannot_continue_to_use_an_authenticated_session(): void
    {
        $sales = User::factory()->create(['is_active' => false]);
        $this->actingAs($sales)->get('/quan-tri/yeu-cau')->assertRedirect('/quan-tri/dang-nhap');
        $this->assertGuest();
    }

    private function inquiry(array $attributes = []): Inquiry
    {
        return Inquiry::forceCreate($attributes + [
            'type' => 'general', 'name' => 'Khách thử nghiệm', 'phone' => '0901234567',
            'submission_token' => (string) Str::uuid(), 'submission_hash' => hash('sha256', 'test'),
        ]);
    }
}
