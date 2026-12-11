@extends('layouts.public')

@php
    $mode = $form['mode'] ?? 'quote';
    $isQuote = $mode === 'quote';
    $contextState = $form['contextState'] ?? 'ready';
    $old = $form['old'] ?? [];
    $rawErrors = $form['errors'] ?? [];

    // Normalize error entries whether string or array (compatible with Laravel MessageBag::toArray())
    $fieldErrors = [];
    foreach ($rawErrors as $key => $val) {
        if ($key === 'submission') {
            continue;
        }
        if (is_array($val)) {
            $first = reset($val);
            if ($first !== false && $first !== '') {
                $fieldErrors[$key] = (string) $first;
            }
        } elseif ($val !== null && $val !== '') {
            $fieldErrors[$key] = (string) $val;
        }
    }
    if (isset($fieldErrors['phone']) || isset($fieldErrors['email'])) {
        $fieldErrors['contact'] ??= $fieldErrors['phone'] ?? $fieldErrors['email'];
        unset($fieldErrors['phone'], $fieldErrors['email']);
    }

    $fieldAnchors = [
        'product_variant_id' => 'field-product_variant_id',
        'name' => 'field-name',
        'contact' => 'field-contact',
        'business_area_id' => 'field-business-area',
        'quantity' => 'field-quantity',
        'phone' => 'field-phone',
        'email' => 'field-email',
        'message' => 'field-message',
    ];

    $hasVariantOptions = !empty($variantOptions) && count($variantOptions) > 0;
    $currentVariantId = $selectedVariantId ?? null;
    $selectedVariant = $isQuote ? collect($variantOptions)->firstWhere('id', $currentVariantId) : null;
    $canSubmitForm = $contextState !== 'product_unavailable';
    $headerQuoteUrl = $canSubmitForm ? '#inquiry-form' : null;
@endphp

@section('title', $isQuote ? 'Yêu cầu báo giá — Bani Group' : 'Liên hệ tư vấn chung — Bani Group')
@section('body-class', $isQuote ? 'bani-public quote-page' : 'bani-public contact-page')

@section('content')
<section class="{{ $isQuote ? 'quote-section' : 'editorial-section contact-section' }}" data-quote-form-root>
    <div class="container">
        @unless($isQuote)
            @include('public.contact-summary')
        @endunless
        <div class="{{ $isQuote ? 'quote-layout' : 'contact-layout' }}">
            @if($isQuote)
                @include('public.quote-summary')
            @elseif($contactInfo['maps_embed_url'])
                @include('public.partials.contact-map')
            @endif
            <div class="{{ $isQuote ? 'quote-panel' : 'quote-panel contact-panel' }}"
                @unless($isQuote) id="gui-tin-nhan-hop-tac" tabindex="-1" @endunless>
                @unless($isQuote)
                    <h2 class="editorial-heading">Gửi tin nhắn hợp tác</h2>
                @endunless

                {{-- Product Unavailable State --}}
                @if ($isQuote && $contextState === 'product_unavailable')
                    <div class="alert alert--danger" role="alert">
                        <h2 class="alert__title">Sản phẩm không còn hiệu lực nhận báo giá</h2>
                        <p>
                            {{ $form['contextMessage'] ?? 'Sản phẩm hoặc nhóm sản phẩm bạn chọn vừa ngừng hiển thị công khai. Bạn có thể chuyển sang biểu mẫu Liên hệ tư vấn chung để Bani Group hỗ trợ phương án thay thế.' }}
                        </p>
                        <div class="alert__actions">
                            <a href="{{ $contactUrl ?? '/lien-he' }}" class="btn btn--gold">Liên hệ tư vấn</a>
                            <a href="{{ $catalogueUrl ?? '/san-pham' }}" class="btn btn--outline">Quay lại sản phẩm</a>
                        </div>
                    </div>
                @endif

                {{-- Variant Changed State --}}
                @if ($isQuote && $contextState === 'variant_changed')
                    <div class="alert alert--warning" role="alert">
                        <h2 class="alert__title">Quy cách vừa thay đổi</h2>
                        <p>
                            @if (!empty($form['contextMessage']))
                                {{ $form['contextMessage'] }}
                            @elseif ($hasVariantOptions)
                                Quy cách bạn chọn trước đó đã ngừng hiển thị hoặc không còn thuộc sản phẩm này. Thông tin liên hệ bạn nhập vẫn được giữ nguyên — vui lòng chọn lại một quy cách hiện hành rồi gửi lại.
                            @else
                                Các quy cách trước đó đã ngừng hiển thị. Thông tin liên hệ bạn nhập vẫn được giữ nguyên — bạn có thể gửi lại yêu cầu ở cấp sản phẩm.
                            @endif
                        </p>
                    </div>
                @endif

                {{-- Submission Error --}}
                @if (!empty($form['submitError']))
                    <div class="alert alert--danger" role="alert" tabindex="-1" data-error-summary>
                        <h2 class="alert__title">Gửi yêu cầu gặp gián đoạn</h2>
                        <p>{{ $form['submitError'] }}</p>
                    </div>
                @endif

                {{-- Validation Error Summary with Anchor Links --}}
                @if (count($fieldErrors) > 0)
                    <div class="alert alert--danger" role="alert" tabindex="-1" data-error-summary>
                        <h2 class="alert__title">Vui lòng kiểm tra lại thông tin đã nhập</h2>
                        <ul class="alert__list">
                            @foreach ($fieldErrors as $fieldKey => $message)
                                <li>
                                    @if (isset($fieldAnchors[$fieldKey]))
                                        <a href="#{{ $fieldAnchors[$fieldKey] }}">{{ $message }}</a>
                                    @else
                                        {{ $message }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($canSubmitForm)
                    <form id="inquiry-form" tabindex="-1" action="{{ $form['action'] }}" method="POST" class="quote-form{{ $isQuote ? '' : ' contact-form' }}" novalidate data-lock-on-submit>
                        @csrf
                        <input type="hidden" name="submission_token" value="{{ $form['submissionToken'] }}">
                        @if ($isQuote && ($product['id'] ?? $retryProductId ?? null))
                            <input type="hidden" name="product_id" value="{{ $product['id'] ?? $retryProductId }}">
                        @endif

                        @if ($isQuote && !$product && !empty($retryProductId))
                            <div class="contact-retry">
                                <p>Chưa thể tải lại sản phẩm và quy cách. Thông tin bạn nhập vẫn còn bên dưới.</p>
                                <p>Bạn có thể chờ một lát rồi gửi lại, hoặc <a href="{{ $contactUrl }}">mở trang Liên hệ tư vấn</a>.</p>
                            </div>
                            @if($currentVariantId)
                                <input type="hidden" name="product_variant_id" value="{{ $currentVariantId }}">
                            @endif
                        @endif

                        @if ($isQuote && !empty($product))
                            <div class="form-grid form-grid--2">
                                <div class="form-group">
                                    <label for="quote-selected-product" class="form-label">Sản phẩm đã chọn</label>
                                    <input id="quote-selected-product" class="form-input" value="{{ $product['name'] }}" readonly>
                                </div>
                                @if ($hasVariantOptions)
                                    <div class="form-group">
                                        <label for="field-product_variant_id" class="form-label">
                                            Quy cách sản phẩm <span class="form-required" aria-hidden="true">*</span>
                                        </label>
                                        <select
                                            id="field-product_variant_id"
                                            name="product_variant_id"
                                            class="form-select"
                                            required
                                            data-variant-select
                                            @if (isset($fieldErrors['product_variant_id']))
                                                aria-invalid="true"
                                                aria-describedby="error-product_variant_id"
                                            @endif
                                        >
                                            <option value="">Chưa chọn quy cách</option>
                                            @foreach ($variantOptions as $variant)
                                                <option value="{{ $variant['id'] }}" data-variant-label="{{ $variant['label'] }}"
                                                    data-variant-unit="{{ $variant['effectiveUnit'] ?? '' }}" @selected($currentVariantId === $variant['id'])>
                                                    {{ $variant['label'] }}@if (!empty($variant['effectiveUnit'])) ({{ $variant['effectiveUnit'] }})@endif
                                                </option>
                                            @endforeach
                                        </select>
                                        @if (isset($fieldErrors['product_variant_id']))
                                            <p id="error-product_variant_id" class="form-error">{{ $fieldErrors['product_variant_id'] }}</p>
                                        @endif
                                    </div>
                                @else
                                    <div class="form-group">
                                        <label for="quote-selected-scope" class="form-label">Phạm vi báo giá</label>
                                        <input id="quote-selected-scope" class="form-input" value="Báo giá cấp sản phẩm" readonly>
                                    </div>
                                @endif
                            </div>
                        @endif

                        {{-- Name --}}
                        <div class="form-group">
                            <label for="field-name" class="form-label">
                                Họ và tên <span class="form-required" aria-hidden="true">*</span>
                            </label>
                            <input
                                id="field-name"
                                name="name"
                                type="text"
                                class="form-input"
                                maxlength="120"
                                autocomplete="name"
                                required
                                value="{{ $old['name'] ?? '' }}"
                                placeholder="Ví dụ: Nguyễn Minh Quân"
                                @if (isset($fieldErrors['name']))
                                    aria-invalid="true"
                                    aria-describedby="error-name"
                                @endif
                            >
                            @if (isset($fieldErrors['name']))
                                <p id="error-name" class="form-error">{{ $fieldErrors['name'] }}</p>
                            @endif
                        </div>

                        @if ($isQuote)
                            @include('public.quote-contact-fields')
                        @else
                            <div class="form-group">
                                <label for="field-contact" class="form-label">Số điện thoại hoặc email <span class="form-required" aria-hidden="true">*</span></label>
                                <input id="field-contact" name="contact" type="text" class="form-input" maxlength="254"
                                    value="{{ $old['contact'] ?? $old['phone'] ?? $old['email'] ?? '' }}" placeholder="Số điện thoại hoặc email" required
                                    @isset($fieldErrors['contact']) aria-invalid="true" aria-describedby="error-contact" @endisset>
                                @isset($fieldErrors['contact'])
                                    <p id="error-contact" class="form-error">{{ $fieldErrors['contact'] }}</p>
                                @endisset
                            </div>
                        @endif

                        @unless($isQuote)
                            <div class="form-group form-group--business-area">
                                <label for="field-business-area" class="form-label">Lĩnh vực quan tâm</label>
                                <select id="field-business-area" name="business_area_id" class="form-select" @disabled($businessAreas === null)
                                    @isset($fieldErrors['business_area_id']) aria-invalid="true" aria-describedby="error-business-area" @endisset>
                                    <option value="">{{ $businessAreas === null ? 'Tạm thời chưa tải được danh sách' : 'Không chọn lĩnh vực' }}</option>
                                    @foreach($businessAreas ?? [] as $area)
                                        <option value="{{ $area->id }}" @selected($selectedBusinessAreaId === $area->id)>{{ $area->name }}</option>
                                    @endforeach
                                </select>
                                @if($businessAreas === null && $selectedBusinessAreaId)
                                    <input type="hidden" name="business_area_id" value="{{ $selectedBusinessAreaId }}">
                                @endif
                                @isset($fieldErrors['business_area_id'])
                                    <p id="error-business-area" class="form-error">{{ $fieldErrors['business_area_id'] }}</p>
                                @endisset
                            </div>
                        @endunless

                        {{-- Message / Needs --}}
                        <div class="form-group form-group--message">
                            <label for="field-message" class="form-label">{{ $isQuote ? 'Nội dung yêu cầu' : 'Nội dung trao đổi' }}</label>
                            <textarea
                                id="field-message"
                                name="message"
                                class="form-textarea"
                                maxlength="4000"
                                rows="4"
                                placeholder="{{ $isQuote ? 'Mô tả hạng mục công trình, địa điểm giao hàng hoặc quy cách mong muốn...' : 'Ghi số lượng dự kiến, địa điểm giao hàng hoặc tiến độ công trình nếu có...' }}"
                                aria-describedby="hint-message{{ isset($fieldErrors['message']) ? ' error-message' : '' }}"
                                @if (isset($fieldErrors['message']))
                                    aria-invalid="true"
                                @endif
                            >{{ $old['message'] ?? '' }}</textarea>
                            <p id="hint-message" class="{{ $isQuote ? 'sr-only' : 'form-hint' }}">
                                {{ $isQuote
                                    ? 'Tùy chọn. Số lượng dự kiến và nội dung yêu cầu cộng lại tối đa 4.000 ký tự.'
                                    : 'Tùy chọn. Lĩnh vực quan tâm và nội dung trao đổi cộng lại tối đa 4.000 ký tự.' }}
                            </p>
                            @if (isset($fieldErrors['message']))
                                <p id="error-message" class="form-error">{{ $fieldErrors['message'] }}</p>
                            @endif
                        </div>

                        <div class="quote-form__actions">
                            @if ($isQuote)
                                <p class="quote-form__note">Bani Group dùng thông tin này để phản hồi báo giá.</p>
                            @endif
                            <button type="submit" class="btn btn--gold{{ $isQuote ? '' : ' btn--lg' }}" data-loading-text="Đang gửi…">
                                {{ $isQuote ? 'Gửi yêu cầu báo giá' : 'Gửi liên hệ' }}
                            </button>
                        </div>
                    </form>
                @endif
            </div>

        </div>
    </div>
</section>
@endsection
