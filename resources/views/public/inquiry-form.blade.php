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
        if (is_array($val)) {
            $first = reset($val);
            if ($first !== false && $first !== '') {
                $fieldErrors[$key] = (string) $first;
            }
        } elseif ($val !== null && $val !== '') {
            $fieldErrors[$key] = (string) $val;
        }
    }

    $fieldAnchors = [
        'product_variant_id' => 'field-product_variant_id',
        'name' => 'field-name',
        'contact' => 'field-phone',
        'phone' => 'field-phone',
        'email' => 'field-email',
        'message' => 'field-message',
    ];

    $hasVariantOptions = !empty($variantOptions) && count($variantOptions) > 0;
    $currentVariantId = array_key_exists('product_variant_id', $old)
        ? $old['product_variant_id']
        : ($selectedVariantId ?? '');
    $canSubmitForm = $contextState !== 'product_unavailable' && empty($form['tokenExpired']);
    $headerQuoteUrl = $canSubmitForm ? '#inquiry-form' : null;
@endphp

@section('title', $isQuote ? 'Yêu cầu báo giá — Bani Group' : 'Liên hệ tư vấn chung — Bani Group')

@section('content')
<section class="page-hero page-hero--compact">
    <div class="container">
        <nav class="breadcrumb" aria-label="Đường dẫn điều hướng">
            <ol class="breadcrumb__list">
                <li class="breadcrumb__item">
                    <a href="{{ $catalogueUrl ?? '/san-pham' }}" class="breadcrumb__link">Sản phẩm</a>
                </li>
                @if ($isQuote && !empty($product['url']))
                    <li class="breadcrumb__item">
                        <a href="{{ $product['url'] }}" class="breadcrumb__link">{{ $product['name'] }}</a>
                    </li>
                @endif
                <li class="breadcrumb__item">
                    <span class="breadcrumb__current" aria-current="page">{{ $isQuote ? 'Yêu cầu báo giá' : 'Liên hệ tư vấn' }}</span>
                </li>
            </ol>
        </nav>

        <div class="page-hero__eyebrow">
            <span>{{ $isQuote ? 'Báo giá sản phẩm' : 'Tư vấn chung' }}</span>
            @if (!empty($product['isDemo']))
                <span class="demo-pill">Dữ liệu minh họa</span>
            @endif
        </div>
        <h1 class="page-hero__title">
            {{ $isQuote ? 'Gửi yêu cầu báo giá' : 'Liên hệ tư vấn Bani Group' }}
        </h1>
        <p class="page-hero__desc">
            @if ($isQuote)
                Điền thông tin liên hệ và nhu cầu dự kiến. Đội ngũ kinh doanh Bani Group sẽ tiếp nhận và liên hệ báo giá.
            @else
                Gửi câu hỏi về nhiều sản phẩm, hạng mục thi công hoặc yêu cầu tư vấn vật liệu bê tông khí chưng áp.
            @endif
        </p>
    </div>
</section>

<section class="page-section" data-quote-form-root>
    <div class="container">
        <div class="form-layout">
            {{-- Main Form Column --}}
            <div class="card">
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

                {{-- Save Error / Rate Limit / Expired Token Alerts --}}
                @if (!empty($form['submitError']))
                    <div class="alert alert--danger" role="alert">
                        <h2 class="alert__title">Chưa tiếp nhận được yêu cầu. Vui lòng thử lại</h2>
                        <p>{{ $form['submitError'] }}</p>
                    </div>
                @endif

                @if (!empty($form['rateLimited']))
                    <div class="alert alert--warning" role="alert">
                        <h2 class="alert__title">Tạm giới hạn tần suất gửi</h2>
                        <p>{{ is_string($form['rateLimited']) ? $form['rateLimited'] : 'Bạn vừa gửi nhiều yêu cầu liên tiếp. Vui lòng chờ một lát rồi thử lại.' }}</p>
                    </div>
                @endif

                @if (!empty($form['tokenExpired']))
                    <div class="alert alert--warning" role="alert">
                        <h2 class="alert__title">Phiên biểu mẫu đã hết hạn</h2>
                        <p>Khóa gửi biểu mẫu đã hết hiệu lực hoặc đã được dùng với nội dung khác. Vui lòng mở biểu mẫu mới để kiểm tra và gửi lại.</p>
                        <div class="alert__actions">
                            <a href="{{ $form['freshFormUrl'] ?? ($form['action'] ?? '/bao-gia') }}" class="btn btn--gold">Mở biểu mẫu mới</a>
                        </div>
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
                    <form id="inquiry-form" tabindex="-1" action="{{ $form['action'] }}" method="POST" class="stack-md" novalidate data-lock-on-submit>
                        @csrf
                        <input type="hidden" name="submission_token" value="{{ $form['submissionToken'] }}">
                        @if ($isQuote && !empty($product['id']))
                            <input type="hidden" name="product_id" value="{{ $product['id'] }}">
                        @endif

                        @if ($isQuote && !empty($product))
                            @if ($hasVariantOptions)
                                <div class="form-group">
                                    <label for="field-product_variant_id" class="form-label">
                                        Quy cách sản phẩm <span class="form-required" aria-hidden="true">*</span>
                                    </label>
                                    <select
                                        id="field-product_variant_id"
                                        name="product_variant_id"
                                        class="form-select"
                                        data-variant-select
                                        data-variant-scope="[data-quote-form-root]"
                                        @if (isset($fieldErrors['product_variant_id']))
                                            aria-invalid="true"
                                            aria-describedby="error-product_variant_id"
                                        @endif
                                    >
                                        <option value="">Chọn quy cách</option>
                                        @foreach ($variantOptions as $variant)
                                            <option
                                                value="{{ $variant['id'] }}"
                                                @if ((string) $currentVariantId === (string) $variant['id']) selected @endif
                                            >
                                                {{ $variant['label'] }}@if (!empty($variant['effectiveUnit'])) ({{ $variant['effectiveUnit'] }})@endif
                                            </option>
                                        @endforeach
                                    </select>
                                    @if (isset($fieldErrors['product_variant_id']))
                                        <p id="error-product_variant_id" class="form-error">{{ $fieldErrors['product_variant_id'] }}</p>
                                    @endif
                                </div>
                            @else
                                <div class="alert alert--info mb-0" role="status">
                                    <strong>Báo giá cấp sản phẩm:</strong> Sản phẩm này hiện chưa có lựa chọn quy cách công khai. Yêu cầu của bạn sẽ được ghi nhận trực tiếp cho sản phẩm <strong>{{ $product['name'] }}</strong>.
                                </div>
                            @endif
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

                        {{-- Contact Group (Phone or Email required) --}}
                        <fieldset class="form-fieldset {{ isset($fieldErrors['contact']) ? 'form-fieldset--error' : '' }}">
                            <legend class="form-legend">Thông tin liên hệ</legend>
                            <p id="hint-contact" class="form-hint" style="margin-bottom:0.85rem;">
                                Cung cấp số điện thoại hoặc email để Bani Group liên hệ
                            </p>

                            @if (isset($fieldErrors['contact']))
                                <p id="error-contact" class="form-error" style="margin-bottom:0.85rem;">{{ $fieldErrors['contact'] }}</p>
                            @endif

                            <div class="form-grid form-grid--2">
                                <div class="form-group">
                                    <label for="field-phone" class="form-label">Số điện thoại</label>
                                    <input
                                        id="field-phone"
                                        name="phone"
                                        type="tel"
                                        class="form-input"
                                        maxlength="32"
                                        autocomplete="tel"
                                        value="{{ $old['phone'] ?? '' }}"
                                        placeholder="09xx xxx xxx"
                                        @if (isset($fieldErrors['phone']) || isset($fieldErrors['contact']))
                                            aria-invalid="true"
                                        @endif
                                        aria-describedby="hint-contact{{ isset($fieldErrors['phone']) ? ' error-phone' : '' }}{{ isset($fieldErrors['contact']) ? ' error-contact' : '' }}"
                                    >
                                    @if (isset($fieldErrors['phone']))
                                        <p id="error-phone" class="form-error">{{ $fieldErrors['phone'] }}</p>
                                    @endif
                                </div>

                                <div class="form-group">
                                    <label for="field-email" class="form-label">Email</label>
                                    <input
                                        id="field-email"
                                        name="email"
                                        type="email"
                                        class="form-input"
                                        maxlength="254"
                                        autocomplete="email"
                                        value="{{ $old['email'] ?? '' }}"
                                        placeholder="ten@congty.vn"
                                        @if (isset($fieldErrors['email']) || isset($fieldErrors['contact']))
                                            aria-invalid="true"
                                        @endif
                                        aria-describedby="hint-contact{{ isset($fieldErrors['email']) ? ' error-email' : '' }}{{ isset($fieldErrors['contact']) ? ' error-contact' : '' }}"
                                    >
                                    @if (isset($fieldErrors['email']))
                                        <p id="error-email" class="form-error">{{ $fieldErrors['email'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </fieldset>

                        {{-- Message / Needs --}}
                        <div class="form-group">
                            <label for="field-message" class="form-label">Nhu cầu</label>
                            <textarea
                                id="field-message"
                                name="message"
                                class="form-textarea"
                                maxlength="4000"
                                rows="4"
                                placeholder="Ghi số lượng dự kiến, địa điểm giao hàng hoặc tiến độ công trình nếu có..."
                                aria-describedby="hint-message{{ isset($fieldErrors['message']) ? ' error-message' : '' }}"
                                @if (isset($fieldErrors['message']))
                                    aria-invalid="true"
                                @endif
                            >{{ $old['message'] ?? '' }}</textarea>
                            <p id="hint-message" class="form-hint">
                                Tùy chọn (tối đa 4.000 ký tự). Gợi ý ghi số lượng dự kiến hoặc địa điểm giao hàng để nhận báo giá sát nhu cầu hơn.
                            </p>
                            @if (isset($fieldErrors['message']))
                                <p id="error-message" class="form-error">{{ $fieldErrors['message'] }}</p>
                            @endif
                        </div>

                        <div class="row-wrap">
                            <button type="submit" class="btn btn--gold btn--lg" data-loading-text="Đang gửi…">
                                Gửi yêu cầu
                            </button>
                            <a href="{{ $catalogueUrl ?? '/san-pham' }}" class="btn btn--outline">
                                Quay lại sản phẩm
                            </a>
                        </div>
                    </form>
                @endif
            </div>

            {{-- Context Sidebar --}}
            <aside class="stack-md" aria-label="Thông tin ngữ cảnh yêu cầu">
                @if ($isQuote && !empty($product))
                    <div class="context-card">
                        <p class="context-card__eyebrow">Sản phẩm đang yêu cầu báo giá</p>
                        <h2 class="context-card__name">{{ $product['name'] }}</h2>
                        @if (!empty($product['category']['name']))
                            <p class="context-card__meta">Nhóm: {{ $product['category']['name'] }}</p>
                        @endif
                        <p
                            class="context-card__meta"
                            style="margin-top:0.35rem; color: var(--bg-gold-400); font-weight:600;"
                            data-effective-unit
                            data-default-unit="{{ $product['unit'] ?? '' }}"
                            @if (empty($product['unit'])) hidden @endif
                        >
                            @if (!empty($product['unit']))
                                Đơn vị: {{ $product['unit'] }}
                            @endif
                        </p>

                        @if ($hasVariantOptions)
                            @foreach ($variantOptions as $variant)
                                @if (!empty($variant['specs']))
                                    <div
                                        class="context-card__specs"
                                        data-variant-spec-block="{{ $variant['id'] }}"
                                        data-variant-label="{{ $variant['label'] }}"
                                        data-variant-unit="{{ $variant['effectiveUnit'] ?? ($product['unit'] ?? '') }}"
                                    >
                                        <div class="variant-spec-block__head">
                                            <strong style="font-size:0.86rem; color:var(--bg-navy-900);">{{ $variant['label'] }}</strong>
                                        </div>
                                        <div class="specs-table-wrap">
                                            <table class="specs-table" style="font-size:0.84rem;">
                                                <tbody>
                                                    @foreach ($variant['specs'] as $spec)
                                                        <tr>
                                                            <th scope="row">{{ $spec['label'] }}</th>
                                                            <td class="specs-table__val">{{ $spec['value'] }}</td>
                                                            <td class="specs-table__unit">{{ !empty($spec['unit']) ? $spec['unit'] : '' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        @else
                            <p class="context-card__meta" style="margin-top:0.75rem;">
                                Báo giá cấp sản phẩm — chưa có quy cách công khai tách riêng.
                            </p>
                        @endif
                    </div>

                    <div class="card card--subtle">
                        <h3 class="card__title" style="font-size:0.98rem;">Cần hỏi nhiều sản phẩm?</h3>
                        <p class="text-sm text-muted mt-0">
                            Mỗi yêu cầu báo giá gắn với một sản phẩm. Nếu dự án cần tổng hợp nhiều hạng mục, hãy dùng biểu mẫu Tư vấn chung.
                        </p>
                        <a href="{{ $contactUrl ?? '/lien-he' }}" class="btn btn--outline btn--sm">Chuyển sang Tư vấn chung</a>
                    </div>
                @else
                    {{-- Contact / General Mode Info --}}
                    @if (!empty($contactInfo) && (!empty($contactInfo['address']) || !empty($contactInfo['phone']) || !empty($contactInfo['email'])))
                        <div class="context-card">
                            <p class="context-card__eyebrow">Thông tin liên hệ</p>
                            <h2 class="context-card__name">{{ $siteBrand['name'] ?? 'Bani Group' }}</h2>
                            <dl class="stack-sm mb-0" style="margin-top:0.85rem; font-size:0.92rem;">
                                @if (!empty($contactInfo['address']))
                                    <div>
                                        <dt style="color:var(--bg-gold-400); font-size:0.78rem; font-weight:700; text-transform:uppercase;">Địa chỉ</dt>
                                        <dd style="margin:0.15rem 0 0; color:#E8F0F8;">{{ $contactInfo['address'] }}</dd>
                                    </div>
                                @endif
                                @if (!empty($contactInfo['phone']))
                                    <div>
                                        <dt style="color:var(--bg-gold-400); font-size:0.78rem; font-weight:700; text-transform:uppercase;">Hotline</dt>
                                        <dd style="margin:0.15rem 0 0; color:#E8F0F8;">{{ $contactInfo['phone'] }}</dd>
                                    </div>
                                @endif
                                @if (!empty($contactInfo['email']))
                                    <div>
                                        <dt style="color:var(--bg-gold-400); font-size:0.78rem; font-weight:700; text-transform:uppercase;">Email</dt>
                                        <dd style="margin:0.15rem 0 0; color:#E8F0F8;">{{ $contactInfo['email'] }}</dd>
                                    </div>
                                @endif
                            </dl>
                        </div>
                    @endif

                    <div class="card card--subtle">
                        <h3 class="card__title" style="font-size:0.98rem;">Đã xác định sản phẩm cụ thể?</h3>
                        <p class="text-sm text-muted mt-0">
                            Chọn sản phẩm bê tông khí chưng áp và quy cách trong catalogue để đính kèm sẵn thông số kỹ thuật vào yêu cầu báo giá.
                        </p>
                        <a href="{{ $catalogueUrl ?? '/san-pham' }}" class="btn btn--navy btn--sm">Mở catalogue sản phẩm</a>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</section>
@endsection
