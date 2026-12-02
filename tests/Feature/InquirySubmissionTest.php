<?php

namespace Tests\Feature;

use App\Models\BusinessArea;
use App\Models\Inquiry;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class InquirySubmissionTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['bani.inquiry_mail_to' => 'kinhdoanh@example.test']);
    }

    public function test_quote_with_a_public_variant_saves_the_snapshot_and_confirms_in_the_same_session(): void
    {
        $product = $this->product();
        $variant = $this->variant($product, 'Quy cách duyệt');
        $token = $this->token($product, $variant);
        $this->get('/bao-gia?product_id='.$product->id.'&product_variant_id='.$variant->id)->assertOk()
            ->assertSee('href="#inquiry-form" class="btn btn--gold btn--sm">Nhận báo giá', false)
            ->assertSee('<form id="inquiry-form"', false);

        $response = $this->post('/bao-gia', $this->payload($product, $token, $variant))->assertStatus(303);
        $inquiry = Inquiry::sole();
        $this->assertSame('new', $inquiry->status);
        $this->assertSame($variant->id, $inquiry->product_variant_id);
        $this->assertSame($product->name, $inquiry->product_name_snapshot);
        $this->assertSame('Quy cách duyệt', $inquiry->variant_label_snapshot);
        $this->assertSame('m³', $inquiry->unit_snapshot);
        $this->assertSame($variant->specs, $inquiry->variant_specs_snapshot);
        $this->assertSame('sent', $inquiry->notification_status);

        $receipt = $response->headers->get('Location');
        $product->update(['name' => 'Tên thay đổi', 'status' => 'hidden', 'unit' => 'gói']);
        $variant->delete();
        $this->assertNull($inquiry->refresh()->product_variant_id);
        $this->assertSame('Quy cách duyệt', $inquiry->variant_label_snapshot);
        $this->get($receipt)->assertOk()->assertViewHas('code', $inquiry->code())->assertDontSee('0901234567')
            ->assertSee('class="site-footer company-footer"', false)
            ->assertSee('href="'.route('inquiries.contact').'" class="btn btn--gold btn--sm">Nhận báo giá', false);
        $this->flushSession();
        $this->get($receipt)->assertNotFound();
    }

    public function test_quote_without_public_variants_can_be_submitted_at_product_level(): void
    {
        $product = $this->product();
        $hidden = $this->variant($product, 'Quy cách ẩn');
        $hidden->update(['is_active' => false]);

        $token = $this->token($product);
        $this->post('/bao-gia', $this->payload($product, $token))->assertStatus(303);

        $this->assertDatabaseHas('inquiries', [
            'product_id' => $product->id,
            'product_variant_id' => null,
            'variant_label_snapshot' => null,
            'variant_specs_snapshot' => null,
            'unit_snapshot' => 'm³',
        ]);
    }

    public function test_quote_keeps_the_selected_summary_and_entered_fields_on_validation_error(): void
    {
        $product = $this->product();
        $this->variant($product, 'Quy cách A');
        $variant = $this->variant($product, 'Quy cách B');
        $token = $this->token($product, $variant);
        $message = "Giao tại công trình.\nGọi trước khi giao.";
        $payload = $this->payload($product, $token, $variant) + [
            'contact' => 'khach@',
            'quantity' => '120 m²',
            'message' => $message,
        ];

        $this->post('/bao-gia', $payload)->assertUnprocessable()
            ->assertViewHas('selectedVariantId', $variant->id)
            ->assertViewHas('form', fn (array $form): bool => $form['old']['message'] === $message
                && $form['old']['quantity'] === '120 m²'
                && $form['old']['contact'] === 'khach@'
                && isset($form['errors']['contact']))
            ->assertSee('data-quote-variant-summary aria-live="polite">Quy cách B</dd>', false)
            ->assertSee('id="error-contact"', false)
            ->assertSee('Chưa có ảnh sản phẩm')
            ->assertSee($message);

        $this->assertDatabaseCount('inquiries', 0);
        $this->post('/bao-gia', array_replace($payload, ['contact' => 'khach@example.test']))
            ->assertStatus(303);
        $this->assertDatabaseHas('inquiries', [
            'email' => 'khach@example.test',
            'phone' => null,
            'message' => "Số lượng dự kiến: 120 m²\n\n".$message,
            'product_variant_id' => $variant->id,
        ]);
    }

    public function test_quote_with_phone_and_quantity_only_can_be_replayed_at_product_level(): void
    {
        $product = $this->product();
        $token = $this->token($product);
        $payload = $this->payload($product, $token) + ['contact' => '090 123 4567', 'quantity' => '24 tấm'];
        unset($payload['phone']);

        $this->post('/bao-gia', array_replace($payload, ['contact' => '']))
            ->assertUnprocessable()->assertSee('Vui lòng nhập số điện thoại hoặc email.');
        $this->post('/bao-gia', array_replace($payload, ['contact' => '090-abc']))
            ->assertUnprocessable()->assertSee('Vui lòng nhập số điện thoại hoặc email hợp lệ.');
        $this->assertDatabaseCount('inquiries', 0);

        $receipt = $this->post('/bao-gia', $payload)->assertStatus(303)->headers->get('Location');
        $this->post('/bao-gia', array_replace($payload, ['contact' => '(090) 123 4567']))
            ->assertRedirect($receipt);
        $this->assertDatabaseCount('inquiries', 1);
        $this->assertDatabaseHas('inquiries', [
            'phone' => '0901234567',
            'email' => null,
            'message' => 'Số lượng dự kiến: 24 tấm',
            'product_variant_id' => null,
        ]);
    }

    public function test_quote_validates_the_combined_message_limit_without_overwriting_old_notes(): void
    {
        $product = $this->product();
        $token = $this->token($product);
        $message = str_repeat('á', 4000);

        $this->post('/bao-gia', $this->payload($product, $token) + ['quantity' => '120 m²', 'message' => $message])
            ->assertUnprocessable()
            ->assertViewHas('form', fn (array $form): bool => isset($form['errors']['message'])
                && $form['old']['message'] === $message
                && $form['old']['quantity'] === '120 m²');
        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_a_variant_from_another_product_is_rejected_and_the_form_keeps_the_contact(): void
    {
        $product = $this->product();
        $valid = $this->variant($product, 'Quy cách A');
        $other = $this->variant($this->product('san-pham-khac'), 'Quy cách B');
        $token = $this->token($product, $valid);

        $this->post('/bao-gia', $this->payload($product, $token, $other))
            ->assertUnprocessable()
            ->assertViewHas('form', fn (array $form): bool => $form['contextState'] === 'variant_changed'
                && $form['submissionToken'] === $token
                && isset($form['errors']['product_variant_id'])
                && $form['old']['name'] === 'Khách thử nghiệm')
            ->assertViewHas('selectedVariantId', null);

        $this->assertDatabaseCount('inquiries', 0);
        $this->post('/bao-gia', $this->payload($product, $token, $valid))->assertStatus(303);
    }

    public function test_repeated_submission_returns_the_same_code_and_sends_notification_once_even_after_hiding_the_product(): void
    {
        $product = $this->product();
        $token = $this->token($product);
        $payload = $this->payload($product, $token);
        $first = $this->post('/bao-gia', $payload)->assertStatus(303);
        $product->update(['status' => 'hidden']);
        $second = $this->post('/bao-gia', $payload)->assertStatus(303);

        $this->assertSame($first->headers->get('Location'), $second->headers->get('Location'));
        $this->assertDatabaseCount('inquiries', 1);
        $this->assertSame(1, Inquiry::sole()->notification_attempts);
    }

    public function test_smtp_failure_happens_after_commit_and_still_returns_confirmation(): void
    {
        $product = $this->product();
        $token = $this->token($product);

        Mail::shouldReceive('raw')->once()->andReturnUsing(function (string $body): never {
            $this->assertSame(0, DB::transactionLevel());
            $inquiry = Inquiry::sole();
            $this->assertSame('sending', $inquiry->notification_status);
            $this->assertStringContainsString($inquiry->code(), $body);
            $this->assertStringNotContainsString('0901234567', $body);
            throw new TransportException('Failure containing a private SMTP detail');
        });

        $response = $this->post('/bao-gia', $this->payload($product, $token))->assertStatus(303);
        $inquiry = Inquiry::sole();
        $this->assertSame('new', $inquiry->status);
        $this->assertSame('failed', $inquiry->notification_status);
        $this->assertSame('Không gửi được thông báo.', $inquiry->notification_last_error);
        $this->assertSame(1, $inquiry->notification_attempts);
        $this->get($response->headers->get('Location'))->assertOk()->assertViewHas('code', $inquiry->code());
    }

    public function test_missing_required_variant_and_contact_are_reported_and_general_inquiry_is_separate(): void
    {
        $product = $this->product();
        $this->variant($product, 'Quy cách đang hiện');
        $quote = $this->token($product);
        $this->post('/bao-gia', $this->payload($product, $quote))
            ->assertUnprocessable()
            ->assertViewHas('form', fn (array $form) => isset($form['errors']['product_variant_id']))
            ->assertDontSee('Quy cách vừa thay đổi');

        $contact = $this->get('/lien-he')->assertOk()->viewData('form')['submissionToken'];
        $this->post('/lien-he', ['name' => 'Khách', 'submission_token' => $contact])
            ->assertUnprocessable()->assertViewHas('form', fn (array $form) => isset($form['errors']['phone'], $form['errors']['email']));
        $this->post('/lien-he', ['name' => 'Khách', 'email' => 'khach@example.test', 'submission_token' => $contact])
            ->assertStatus(303);

        $this->assertDatabaseHas('inquiries', ['type' => 'general', 'product_name_snapshot' => null, 'product_id' => null]);
        $this->assertDatabaseCount('inquiries', 1);
    }

    public function test_same_token_with_changed_data_requires_a_fresh_form(): void
    {
        $product = $this->product();
        $token = $this->token($product);
        $payload = $this->payload($product, $token);
        $this->post('/bao-gia', $payload)->assertStatus(303);

        $this->post('/bao-gia', array_replace($payload, ['name' => 'Khách khác']))->assertUnprocessable()
            ->assertViewHas('form', fn (array $form) => isset($form['errors']['submission_token']) && $form['submissionToken'] !== $token);
        $this->assertDatabaseCount('inquiries', 1);
    }

    public function test_contact_keeps_the_selected_area_after_validation_and_saves_its_public_name_once(): void
    {
        $area = BusinessArea::create(['name' => 'Nội thất', 'slug' => 'noi-that', 'status' => 'published']);
        BusinessArea::create(['name' => 'Lĩnh vực nội bộ', 'slug' => 'noi-bo', 'status' => 'hidden']);
        $token = $this->get('/lien-he')->assertOk()->assertSee('Nội thất')->assertDontSee('Lĩnh vực nội bộ')
            ->viewData('form')['submissionToken'];
        $notes = "Cần tư vấn hoàn thiện văn phòng.\nCó thể liên hệ vào thứ Ba.";
        $payload = [
            'name' => 'Khách kiểm thử',
            'business_area_id' => $area->id,
            'message' => $notes,
            'submission_token' => $token,
        ];

        $this->post('/lien-he', $payload + ['contact' => ''])->assertUnprocessable()
            ->assertViewHas('selectedBusinessAreaId', $area->id)
            ->assertViewHas('form', fn (array $form) => $form['old']['message'] === $notes && isset($form['errors']['contact']));
        $this->assertDatabaseCount('inquiries', 0);

        $payload += ['contact' => 'khach@example.test', 'business_area_name' => 'Tên do khách gửi'];
        $receipt = $this->post('/lien-he', $payload)->assertStatus(303)->headers->get('Location');
        $this->post('/lien-he', $payload)->assertStatus(303)->assertRedirect($receipt);
        $inquiry = Inquiry::sole();
        $expected = "Lĩnh vực quan tâm: Nội thất\n\n".$notes;
        $this->assertSame($expected, $inquiry->message);
        $this->actingAs(User::factory()->create(['role' => 'sales']))
            ->get(route('staff.inquiries.show', $inquiry))->assertOk()->assertSee($expected);
    }

    public function test_contact_saves_just_the_notes_when_no_area_is_selected(): void
    {
        $token = $this->get('/lien-he')->assertOk()->viewData('form')['submissionToken'];
        $notes = "Nội dung tư vấn chung.\nDòng thứ hai.";
        $this->post('/lien-he', [
            'name' => 'Khách kiểm thử', 'contact' => '090 123 4567', 'business_area_id' => '',
            'message' => $notes, 'submission_token' => $token,
        ])->assertStatus(303);

        $this->assertSame($notes, Inquiry::sole()->message);
    }

    public function test_contact_rejects_areas_that_are_invalid_or_no_longer_public(): void
    {
        $area = BusinessArea::create(['name' => 'Nội thất', 'slug' => 'noi-that', 'status' => 'published']);
        $token = $this->get('/lien-he')->assertOk()->assertSee('Nội thất')->viewData('form')['submissionToken'];
        $area->update(['status' => 'hidden']);
        $notes = 'Ghi chú đi kèm.';
        foreach (['khong-phai-id', $area->id, $area->id + 100, [$area->id]] as $invalid) {
            $this->post('/lien-he', [
                'name' => 'Khách kiểm thử', 'contact' => 'khach@example.test', 'business_area_id' => $invalid,
                'message' => $notes, 'submission_token' => $token,
            ])->assertUnprocessable()
                ->assertViewHas('form', fn (array $form) => $form['old']['message'] === $notes && isset($form['errors']['business_area_id']))
                ->assertSee('id="error-business-area"', false);
        }

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_unavailable_catalogue_keeps_a_branded_503_and_the_quote_for_retry(): void
    {
        $product = $this->product();
        $variant = $this->variant($product, 'Quy cách B');
        $token = $this->token($product, $variant);
        $connection = DB::connection();
        $productsTable = $connection->getQueryGrammar()->wrapTable('products');
        $connection->beforeExecuting(function ($query, $bindings) use ($productsTable, $connection): void {
            if (str_starts_with($query, 'select ') && str_contains($query, $productsTable)) {
                throw new QueryException($connection->getName(), $query, $bindings, new \PDOException('Catalogue unavailable'));
            }
        });

        $this->post('/bao-gia', $this->payload($product, $token, $variant) + [
            'contact' => 'quote@example.test',
            'quantity' => '120 m²',
            'message' => 'Ghi chú để gửi lại',
        ])->assertStatus(503)
            ->assertSee('class="site-footer company-footer"', false)
            ->assertSee('href="tel:0962633855"', false)
            ->assertSee('href="tel:0945394388"', false)
            ->assertSee('name="product_id" value="'.$product->id.'"', false)
            ->assertSee('name="product_variant_id" value="'.$variant->id.'"', false)
            ->assertSee('name="submission_token" value="'.$token.'"', false)
            ->assertSee('quote@example.test')
            ->assertSee('120 m²')
            ->assertSee('Ghi chú để gửi lại');
        $this->assertDatabaseCount('inquiries', 0);
    }

    private function product(string $slug = 'bani-aac'): Product
    {
        $category = ProductCategory::firstOrCreate(['slug' => 'be-tong-khi-chung-ap'], ['name' => 'Bê tông khí chưng áp']);

        return $category->products()->create(['name' => 'Sản phẩm thử nghiệm', 'slug' => $slug, 'unit' => 'm³', 'status' => 'published']);
    }

    private function variant(Product $product, string $label): ProductVariant
    {
        return $product->variants()->create(['label' => $label, 'specs' => [['label' => 'Mẫu thử', 'value' => 'A']]]);
    }

    private function token(Product $product, ?ProductVariant $variant = null): string
    {
        return $this->get(route('inquiries.quote', ['product_id' => $product->id, 'product_variant_id' => $variant?->id]))
            ->assertOk()->viewData('form')['submissionToken'];
    }

    private function payload(Product $product, string $token, ?ProductVariant $variant = null): array
    {
        return [
            'name' => 'Khách thử nghiệm',
            'phone' => '090 123 4567',
            'product_id' => $product->id,
            'product_variant_id' => $variant?->id,
            'submission_token' => $token,
        ];
    }
}
