<?php

namespace App\Http\Controllers;

use App\Models\BusinessArea;
use App\Models\Product;
use App\Services\InquiryIntake;
use App\Services\InquiryNotification;
use App\Support\CataloguePresenter;
use App\Support\Screen;
use App\Support\SiteProfile;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InquirySubmissionController extends Controller
{
    private const CONTACT_FIELDS = ['name', 'phone', 'email', 'message'];

    private const QUOTE_FIELDS = ['contact', 'quantity'];

    private const GENERAL_FIELDS = ['contact', 'business_area_id'];

    private const MESSAGE_LIMIT = 4000;

    private const PHONE_RULES = ['string', 'max:32', 'regex:/^\+?[0-9]{7,15}$/D'];

    private const EMAIL_RULES = ['string', 'email:rfc', 'max:254'];

    public function __construct(private CataloguePresenter $presenter) {}

    public function quote(Request $request): Response
    {
        return $this->form($request, 'quote');
    }

    public function contact(Request $request): Response
    {
        return $this->form($request, 'general');
    }

    public function storeQuote(Request $request, InquiryIntake $intake, InquiryNotification $notification): Response|RedirectResponse
    {
        return $this->store($request, 'quote', $intake, $notification);
    }

    public function storeContact(Request $request, InquiryIntake $intake, InquiryNotification $notification): Response|RedirectResponse
    {
        return $this->store($request, 'general', $intake, $notification);
    }

    public function confirmation(Request $request, string $receipt): Response
    {
        $entry = collect($this->activeForms($request))->firstWhere('receipt', $receipt);
        abort_unless(isset($entry['code']), 404);

        return response(Screen::render('inquiries.confirmation', [
            'code' => $entry['code'],
            'catalogueUrl' => route('catalogue.index'),
        ]), 200, ['Cache-Control' => 'private, no-store']);
    }

    private function store(Request $request, string $mode, InquiryIntake $intake, InquiryNotification $notification): Response|RedirectResponse
    {
        $input = $request->only([...$this->formFields($mode), 'product_id', 'product_variant_id', 'submission_token']);
        $contactColumn = null;
        if (array_key_exists('contact', $input)) {
            $contactColumn = is_string($input['contact']) && str_contains($input['contact'], '@') ? 'email' : 'phone';
        }
        $phoneKey = $contactColumn === 'phone' ? 'contact' : 'phone';
        if (is_string($input[$phoneKey] ?? null) && strlen($input[$phoneKey]) <= 32) {
            $input[$phoneKey] = preg_replace('/[ .()\-]/', '', $input[$phoneKey]);
        }
        if (is_string($input['message'] ?? null)) {
            $input['message'] = str_replace(["\r\n", "\r"], "\n", $input['message']);
        }

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'required_without:email', ...self::PHONE_RULES],
            'email' => ['nullable', 'required_without:phone', ...self::EMAIL_RULES],
            'message' => ['nullable', 'string', 'max:'.self::MESSAGE_LIMIT],
            'product_id' => $mode === 'quote' ? ['required', 'integer', 'min:1'] : ['prohibited'],
            'product_variant_id' => $mode === 'quote' ? ['nullable', 'integer', 'min:1'] : ['prohibited'],
            'submission_token' => ['required', 'uuid'],
        ];
        if ($contactColumn !== null) {
            $rules['contact'] = ['bail', 'required', ...($contactColumn === 'email' ? self::EMAIL_RULES : self::PHONE_RULES)];
            unset($rules['phone'], $rules['email']);
        }
        if ($mode === 'quote') {
            $rules['quantity'] = ['bail', 'nullable', 'string', 'max:120', 'not_regex:/\R/u'];
            $quantity = $input['quantity'] ?? null;
            $notes = $input['message'] ?? null;
            if (is_string($quantity) && $quantity !== '' && ($notes === null || is_string($notes))) {
                $input['message'] = 'Số lượng dự kiến: '.$quantity.($notes === null || $notes === '' ? '' : "\n\n".$notes);
            }
        } else {
            $rules['business_area_id'] = ['bail', 'nullable', 'integer', 'min:1'];
        }

        $validator = Validator::make($input, $rules, [
            'name.required' => 'Vui lòng nhập họ và tên.',
            'phone.required_without' => 'Vui lòng cung cấp số điện thoại hoặc email.',
            'email.required_without' => 'Vui lòng cung cấp số điện thoại hoặc email.',
            'phone.regex' => 'Số điện thoại chưa hợp lệ.',
            'email.email' => 'Địa chỉ email chưa hợp lệ.',
            'contact.required' => 'Vui lòng nhập số điện thoại hoặc email.',
            'contact.*' => 'Vui lòng nhập số điện thoại hoặc email hợp lệ.',
            'quantity.max' => 'Số lượng dự kiến được nhập tối đa 120 ký tự.',
            'quantity.*' => 'Vui lòng ghi số lượng và đơn vị trên một dòng.',
            'business_area_id.*' => 'Vui lòng chọn một lĩnh vực đang được công bố hoặc để trống.',
            ...($mode === 'quote' ? ['message.max' => 'Số lượng dự kiến và nội dung yêu cầu cộng lại tối đa 4.000 ký tự.'] : []),
            'product_id.*' => 'Sản phẩm hiện không nhận báo giá.',
            'product_variant_id.*' => 'Vui lòng chọn một quy cách đang hiển thị của sản phẩm.',
            'submission_token.*' => 'Biểu mẫu đã hết hạn. Kiểm tra thông tin và gửi lại.',
        ]);

        $token = $request->input('submission_token');
        $forms = $this->activeForms($request);
        $entry = is_string($token) ? ($forms[$token] ?? null) : null;
        $productId = $this->positiveId($request->input('product_id'));
        if (! $entry || $entry['mode'] !== $mode || $entry['productId'] !== $productId) {
            $validator->after(fn ($validator) => $validator->errors()->add(
                'submission_token', 'Biểu mẫu đã hết hạn. Kiểm tra thông tin và gửi lại.'
            ));
        }

        if ($validator->fails()) {
            $errors = $validator->errors()->messages();

            return $this->form($request, $mode, $errors, isset($errors['submission_token']) ? null : $token, 422);
        }

        $validated = $validator->validated();
        if ($contactColumn !== null) {
            $validated[$contactColumn] = $validated['contact'];
        }

        try {
            if (isset($validated['business_area_id'])) {
                $validated['message'] = $this->messageWithBusinessArea(
                    (int) $validated['business_area_id'], $validated['message'] ?? null,
                );
            }
            $inquiry = $intake->submit($mode, $token, $validated);
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            return $this->form($request, $mode, $errors, isset($errors['submission_token']) ? null : $token, 422);
        } catch (QueryException) {
            return $this->form($request, $mode, [
                'submission' => ['Chưa tiếp nhận được yêu cầu. Vui lòng thử lại.'],
            ], $token, 503);
        }

        $forms[$token]['code'] = $inquiry->code();
        $request->session()->put('bani.inquiry_forms', $forms);

        if ($inquiry->wasRecentlyCreated) {
            try {
                $notification->send($inquiry->id);
            } catch (QueryException) {
                Log::warning('Không cập nhật được thông báo yêu cầu đã lưu.', ['inquiry_id' => $inquiry->id]);
            }
        }

        return redirect()->route('inquiries.confirmation', ['receipt' => $entry['receipt']], 303);
    }

    private function form(Request $request, string $mode, array $errors = [], ?string $token = null, int $status = 200): Response
    {
        $input = $request->isMethod('GET') ? $request->query() : $request->all();
        $productId = $mode === 'quote' ? $this->positiveId($input['product_id'] ?? null) : null;
        $requestedVariant = $this->positiveId($input['product_variant_id'] ?? null);
        $product = null;
        $options = [];
        $selected = null;
        $context = 'ready';

        if ($mode === 'quote') {
            try {
                $product = $productId ? Product::published()->with(['category', 'publicVariants', 'coverFile', 'catalogueFile'])->find($productId) : null;
            } catch (QueryException $exception) {
                if ($status !== 503) {
                    throw $exception;
                }

                // Preserve the original fields for a retry if the catalogue is unreachable too.
            }

            if (! $product && $status !== 503) {
                $context = 'product_unavailable';
            } elseif ($product) {
                $options = $this->presenter->variants($product);
                if (in_array($requestedVariant, array_column($options, 'id'), true)) {
                    $selected = $requestedVariant;
                }
                $invalidSelection = ($input['product_variant_id'] ?? null) !== null
                    && ($selected === null || isset($errors['product_variant_id']));
                if ($invalidSelection || isset($errors['product_id'])) {
                    $context = 'variant_changed';
                }
            } else {
                $selected = $requestedVariant;
            }
        }

        if ($context !== 'product_unavailable' && $token === null) {
            $token = (string) Str::uuid();
            $forms = $this->activeForms($request);
            $forms[$token] = [
                'mode' => $mode,
                'productId' => $productId,
                'receipt' => (string) Str::uuid(),
                'expires' => now()->addHours(2)->getTimestamp(),
            ];
            $request->session()->put('bani.inquiry_forms', array_slice($forms, -24, null, true));
        }

        $data = [
            'form' => [
                'mode' => $mode,
                'action' => route($mode === 'quote' ? 'inquiries.quote.store' : 'inquiries.contact.store'),
                'submissionToken' => $token,
                'old' => $request->isMethod('GET') ? [] : array_filter($request->only($this->formFields($mode)), 'is_string'),
                'errors' => $errors,
                'contextState' => $context,
                'contextMessage' => $errors['product_variant_id'][0] ?? $errors['product_id'][0] ?? null,
                'submitError' => $errors['submission'][0] ?? null,
            ],
            'product' => $product ? $this->presenter->product($product) : null,
            'variantOptions' => $options,
            'selectedVariantId' => $selected,
            'catalogueUrl' => route('catalogue.index'),
            'contactUrl' => route('inquiries.contact'),
        ];
        if ($mode === 'general') {
            $data['contactInfo'] = app(SiteProfile::class)->contact();
            $data['selectedBusinessAreaId'] = $request->isMethod('GET') ? null : $this->positiveId($request->input('business_area_id'));
            try {
                $data['businessAreas'] = BusinessArea::published()->orderBy('sort_order')->orderBy('id')->get(['id', 'name']);
            } catch (QueryException $exception) {
                if ($status !== 503) {
                    throw $exception;
                }

                $data['businessAreas'] = null;
            }
        }
        if ($status === 503) {
            $data['retryProductId'] = $productId;
            if ($mode === 'quote' && ! $product) {
                return response()->view('public.inquiry-form', $data + [
                    'profile' => new SiteProfile(loadSettings: false),
                    'activeNav' => 'catalogue',
                ], 503, ['Cache-Control' => 'private, no-store']);
            }
        }

        return response(Screen::render('inquiries.form', $data),
            $status, ['Cache-Control' => 'private, no-store']);
    }

    private function formFields(string $mode): array
    {
        return [...self::CONTACT_FIELDS, ...($mode === 'quote' ? self::QUOTE_FIELDS : self::GENERAL_FIELDS)];
    }

    private function messageWithBusinessArea(int $areaId, ?string $notes): string
    {
        $areaName = BusinessArea::published()->whereKey($areaId)->value('name');
        if ($areaName === null) {
            throw ValidationException::withMessages([
                'business_area_id' => 'Vui lòng chọn một lĩnh vực đang được công bố hoặc để trống.',
            ]);
        }

        $message = 'Lĩnh vực quan tâm: '.$areaName.($notes === null || $notes === '' ? '' : "\n\n".$notes);
        if (mb_strlen($message) > self::MESSAGE_LIMIT) {
            throw ValidationException::withMessages([
                'message' => 'Lĩnh vực quan tâm và nội dung trao đổi cộng lại tối đa 4.000 ký tự.',
            ]);
        }

        return $message;
    }

    private function activeForms(Request $request): array
    {
        $now = now()->getTimestamp();

        return array_filter($request->session()->get('bani.inquiry_forms', []), fn (array $form) => $form['expires'] > $now);
    }

    private function positiveId(mixed $value): ?int
    {
        if (! is_scalar($value)) {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
    }
}
