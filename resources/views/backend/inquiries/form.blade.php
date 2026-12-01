@extends('backend.layout')
@section('title', $form['mode'] === 'quote' ? 'Yêu cầu báo giá' : 'Liên hệ tư vấn')
@section('content')
    @if(!empty($contactInfo['address'])) <p>{{ $contactInfo['address'] }}</p> @endif
    @if(!empty($contactInfo['phone'])) <p>{{ $contactInfo['phone'] }}</p> @endif
    @if(!empty($contactInfo['email'])) <p>{{ $contactInfo['email'] }}</p> @endif

    @if($form['contextState'] === 'product_unavailable')
        <p role="alert">Sản phẩm hiện không nhận báo giá.</p>
        <a href="{{ $contactUrl }}">Liên hệ tư vấn</a>
    @endif

    @if($form['errors'])
        <ul role="alert">
            @foreach($form['errors'] as $field => $messages)
                @foreach($messages as $message)
                    <li><a href="#{{ in_array($field, ['name', 'phone', 'email', 'message', 'product_variant_id'], true) && ($field !== 'product_variant_id' || $variantOptions) ? $field : 'inquiry-form' }}">{{ $message }}</a></li>
                @endforeach
            @endforeach
        </ul>
    @endif

    @if($form['contextState'] !== 'product_unavailable')
        <form id="inquiry-form" method="POST" action="{{ $form['action'] }}">
            @csrf
            <input type="hidden" name="submission_token" value="{{ $form['submissionToken'] }}">
            @if($form['mode'] === 'quote')
                <input type="hidden" name="product_id" value="{{ $product['id'] ?? $retryProductId ?? '' }}">
                @if($product) <h2>{{ $product['name'] }}</h2> @endif
                @if($form['contextState'] === 'variant_changed' && !isset($form['errors']['product_variant_id']))
                    <p role="alert">Vui lòng kiểm tra lại lựa chọn quy cách.</p>
                @endif
                @if($variantOptions)
                    <label for="product_variant_id">Quy cách</label>
                    <select id="product_variant_id" name="product_variant_id" required
                        @if(isset($form['errors']['product_variant_id'])) aria-invalid="true" aria-describedby="error-product_variant_id" @endif>
                        <option value="">Chọn quy cách</option>
                        @foreach($variantOptions as $variant)
                            <option value="{{ $variant['id'] }}" @selected($variant['id'] === $selectedVariantId)>
                                {{ $variant['label'] }}{{ $variant['effectiveUnit'] ? ' · '.$variant['effectiveUnit'] : '' }}
                            </option>
                        @endforeach
                    </select>
                    @if(isset($form['errors']['product_variant_id']))
                        <p id="error-product_variant_id">{{ $form['errors']['product_variant_id'][0] }}</p>
                    @endif
                @elseif(!$product && $selectedVariantId)
                    <input type="hidden" name="product_variant_id" value="{{ $selectedVariantId }}">
                @else
                    <p>Báo giá cấp sản phẩm</p>
                @endif
            @endif

            @php($fields = $form['mode'] === 'quote'
                ? ['name' => ['Họ và tên', 'text', 120, 'name']]
                : ['name' => ['Họ và tên', 'text', 120, 'name'], 'phone' => ['Số điện thoại', 'tel', 32, 'tel'], 'email' => ['Email', 'email', 254, 'email']])
            @if ($form['mode'] !== 'quote')
                <p id="contact-hint">Cung cấp số điện thoại hoặc email để Bani Group liên hệ.</p>
            @endif
            @foreach($fields as $field => [$label, $type, $limit, $autocomplete])
                @php($error = $form['errors'][$field][0] ?? null)
                <p>
                    <label for="{{ $field }}">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" maxlength="{{ $limit }}"
                        autocomplete="{{ $autocomplete }}" value="{{ $form['old'][$field] ?? '' }}"
                        @required($field === 'name') aria-describedby="{{ $field === 'name' ? '' : 'contact-hint ' }}{{ $error ? 'error-'.$field : '' }}"
                        @if($error) aria-invalid="true" @endif>
                    @if($error) <span id="error-{{ $field }}">{{ $error }}</span> @endif
                </p>
            @endforeach
            @if ($form['mode'] === 'quote')
                @include('public.quote-contact-fields', ['old' => $form['old'], 'fieldErrors' => []])
            @endif
            <p>
                <label for="message">Nhu cầu</label>
                <textarea id="message" name="message" maxlength="4000"
                    @if(isset($form['errors']['message'])) aria-invalid="true" aria-describedby="error-message" @endif>{{ $form['old']['message'] ?? '' }}</textarea>
                @if(isset($form['errors']['message'])) <span id="error-message">{{ $form['errors']['message'][0] }}</span> @endif
            </p>
            <button>Gửi yêu cầu</button>
        </form>
    @endif
    <a href="{{ $catalogueUrl }}">Quay lại sản phẩm</a>
@endsection
