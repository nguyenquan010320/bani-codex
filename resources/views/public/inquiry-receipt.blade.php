@extends('layouts.public')

@section('title', 'Đã tiếp nhận yêu cầu ' . $code . ' — Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="receipt-wrap">
            <div class="receipt-card" role="status" aria-live="polite">
                <div class="receipt-card__icon" aria-hidden="true">
                    <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                </div>

                <h1 class="receipt-card__title">Bani Group đã nhận yêu cầu của bạn</h1>

                <div class="receipt-code-box">
                    <span class="receipt-code-box__label">Mã yêu cầu</span>
                    <span class="receipt-code-box__value">{{ $code }}</span>
                </div>

                <p class="receipt-card__desc">
                    Nhân viên kinh doanh Bani Group sẽ sử dụng thông tin liên hệ bạn đã cung cấp để trao đổi và gửi báo giá trong thời gian sớm nhất. Bạn có thể lưu lại mã yêu cầu trên để tiện đối chiếu.
                </p>

                <div class="receipt-card__actions">
                    <a href="{{ $catalogueUrl ?? '/san-pham' }}" class="btn btn--gold btn--lg">Quay lại sản phẩm</a>
                    @if (!empty($previewStaffInquiryUrl))
                        <a href="{{ $previewStaffInquiryUrl }}" class="btn btn--navy btn--lg">
                            Xem yêu cầu này ở màn hình nhân viên
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
