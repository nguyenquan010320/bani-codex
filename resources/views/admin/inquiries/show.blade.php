@extends('layouts.admin')

@section('title', 'Chi tiết yêu cầu ' . $inquiry['code'] . ' — Bani Group')

@php
    $expectedStatus = $inquiry['status'] ?? 'new';
    $expectedAssigneeId = $inquiry['assignee']['id'] ?? '';
    $contact = $inquiry['contact'] ?? [];
    $snapshot = $inquiry['snapshot'] ?? null;
    $notification = $inquiry['notification'] ?? ['status' => 'pending', 'label' => 'Chờ gửi'];
    $actions = $allowedActions ?? [];
    $isQuoteType = ($inquiry['type'] ?? 'quote') === 'quote';
@endphp

@section('content')
<section class="page-section">
    <div class="container stack-md">
        <nav class="breadcrumb breadcrumb--light" aria-label="Đường dẫn điều hướng">
            <ol class="breadcrumb__list">
                <li class="breadcrumb__item">
                    <a href="{{ $backUrl ?? '/quan-tri/yeu-cau' }}" class="breadcrumb__link">Hộp yêu cầu</a>
                </li>
                <li class="breadcrumb__item">
                    <span class="breadcrumb__current" aria-current="page">{{ $inquiry['code'] }}</span>
                </li>
            </ol>
        </nav>

        {{-- Top Summary Header --}}
        <div class="card card--navy">
            <div class="row-wrap" style="justify-content:space-between; align-items:flex-start;">
                <div>
                    <div class="row-wrap" style="margin-bottom:0.5rem;">
                        <span class="badge badge--{{ $inquiry['status'] ?? 'new' }}">{{ $inquiry['statusLabel'] }}</span>
                        <span class="badge badge--navy">{{ $inquiry['typeLabel'] ?? ($isQuoteType ? 'Báo giá sản phẩm' : 'Tư vấn chung') }}</span>
                        <span class="badge badge--{{ $notification['status'] ?? 'pending' }}">
                            Email: {{ $notification['label'] }}
                        </span>
                    </div>
                    <h1 class="page-hero__title" style="font-size:clamp(1.4rem, 2.8vw, 1.9rem);">
                        Yêu cầu {{ $inquiry['code'] }}
                    </h1>
                    <p class="page-hero__desc" style="margin-top:0.35rem;">
                        Tiếp nhận lúc {{ $inquiry['createdAtLabel'] }}
                        · Người phụ trách:
                        <strong style="color:#FFFFFF;">
                            {{ !empty($inquiry['assignee']['name']) ? $inquiry['assignee']['name'] : 'Chưa phân công' }}
                        </strong>
                    </p>
                </div>

                <a href="{{ $backUrl ?? '/quan-tri/yeu-cau' }}" class="btn btn--outline-light btn--sm">
                    ← Quay lại danh sách
                </a>
            </div>
        </div>

        {{-- Feedback & Concurrency Alerts --}}
        @if (!empty($flashSuccess))
            <div class="alert alert--success mb-0" role="status">
                <p class="mt-0">{{ $flashSuccess }}</p>
            </div>
        @endif

        @if (!empty($conflictNotice))
            <div class="alert alert--warning mb-0" role="alert" tabindex="-1" data-error-summary>
                <h2 class="alert__title">Hồ sơ vừa được cập nhật bởi người khác</h2>
                <p>{{ $conflictNotice }}</p>
            </div>
        @endif

        @if (!empty($actionError))
            <div class="alert alert--danger mb-0" role="alert" tabindex="-1" data-error-summary>
                <p class="mt-0">{{ $actionError }}</p>
            </div>
        @endif

        <div class="detail-grid">
            {{-- Left Column: Contact, Catalogue Snapshot, Timeline --}}
            <div class="detail-stack">
                {{-- Customer Contact & Message --}}
                <section class="card" aria-labelledby="contact-heading">
                    <h2 id="contact-heading" class="card__title">Thông tin liên hệ &amp; nhu cầu khách hàng</h2>
                    <dl class="kv-list">
                        <div class="kv-item">
                            <dt class="kv-item__label">Họ và tên</dt>
                            <dd class="kv-item__value">{{ $contact['name'] ?? '—' }}</dd>
                        </div>

                        <div class="kv-item">
                            <dt class="kv-item__label">Số điện thoại</dt>
                            <dd class="kv-item__value">
                                @if (!empty($contact['phone']))
                                    <a href="tel:{{ $contact['phone'] }}">{{ $contact['phone'] }}</a>
                                @else
                                    <span class="text-muted">Không cung cấp</span>
                                @endif
                            </dd>
                        </div>

                        <div class="kv-item">
                            <dt class="kv-item__label">Email</dt>
                            <dd class="kv-item__value">
                                @if (!empty($contact['email']))
                                    <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                                @else
                                    <span class="text-muted">Không cung cấp</span>
                                @endif
                            </dd>
                        </div>

                        <div class="kv-item">
                            <dt class="kv-item__label">Loại yêu cầu</dt>
                            <dd class="kv-item__value">{{ $inquiry['typeLabel'] ?? ($isQuoteType ? 'Báo giá sản phẩm' : 'Tư vấn chung') }}</dd>
                        </div>

                        <div class="kv-item kv-item--full">
                            <dt class="kv-item__label">Nội dung nhu cầu</dt>
                            <dd class="kv-item__value">
                                @if (!empty($contact['message']))
                                    <span @class(['content-text' => $isQuoteType])>{{ $contact['message'] }}</span>
                                @else
                                    <span class="text-muted">Khách hàng không nhập thêm ghi chú nhu cầu.</span>
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>

                {{-- Catalogue Snapshot (Preserved as submitted even if catalogue changed later) --}}
                <section class="card" aria-labelledby="snapshot-heading">
                    <div class="row-wrap" style="justify-content:space-between; margin-bottom:0.85rem;">
                        <h2 id="snapshot-heading" class="card__title mb-0">Bản chụp catalogue tại thời điểm gửi</h2>
                        <span class="badge badge--neutral">Dữ liệu lưu cố định</span>
                    </div>

                    @if ($isQuoteType && !empty($snapshot['productName']))
                        <dl class="kv-list" style="margin-bottom:1rem;">
                            <div class="kv-item">
                                <dt class="kv-item__label">Sản phẩm</dt>
                                <dd class="kv-item__value">{{ $snapshot['productName'] }}</dd>
                            </div>

                            <div class="kv-item">
                                <dt class="kv-item__label">Quy cách</dt>
                                <dd class="kv-item__value">
                                    @if (!empty($snapshot['variantLabel']))
                                        {{ $snapshot['variantLabel'] }}
                                    @else
                                        <span class="badge badge--navy">Báo giá cấp sản phẩm</span>
                                    @endif
                                </dd>
                            </div>

                            @if (!empty($snapshot['unit']))
                                <div class="kv-item">
                                    <dt class="kv-item__label">Đơn vị áp dụng</dt>
                                    <dd class="kv-item__value">{{ $snapshot['unit'] }}</dd>
                                </div>
                            @endif
                        </dl>

                        @if (!empty($snapshot['specs']))
                            <div class="variant-spec-block mb-0">
                                <div class="variant-spec-block__head">
                                    <strong style="font-size:0.88rem; color:var(--bg-navy-900);">Thông số quy cách đã chụp</strong>
                                </div>
                                <div class="specs-table-wrap">
                                    <table class="specs-table">
                                        <thead>
                                            <tr>
                                                <th scope="col">Thông số</th>
                                                <th scope="col">Giá trị</th>
                                                <th scope="col">Đơn vị</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($snapshot['specs'] as $spec)
                                                <tr>
                                                    <th scope="row">{{ $spec['label'] }}</th>
                                                    <td class="specs-table__val">{{ $spec['value'] }}</td>
                                                    <td class="specs-table__unit">{{ !empty($spec['unit']) ? $spec['unit'] : '—' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @endif
                    @else
                        <div class="alert alert--info mb-0">
                            <strong>Tư vấn chung:</strong> Yêu cầu này được gửi từ biểu mẫu Liên hệ và không gắn với sản phẩm cụ thể.
                        </div>
                    @endif
                </section>

                {{-- Processing Timeline / Events --}}
                <section class="card" aria-labelledby="events-heading">
                    <h2 id="events-heading" class="card__title">Lịch sử xử lý &amp; ghi chú nội bộ</h2>

                    @if (!empty($events))
                        <ol class="timeline">
                            @foreach ($events as $event)
                                <li class="timeline__item">
                                    <div class="timeline__head">
                                        <span class="timeline__label">{{ $event['label'] }}</span>
                                        <span class="timeline__time">{{ $event['createdAtLabel'] }}</span>
                                    </div>
                                    @if (!empty($event['actorName']))
                                        <p class="timeline__actor">Thực hiện bởi: <strong>{{ $event['actorName'] }}</strong></p>
                                    @endif
                                    @if (!empty($event['detail']))
                                        <p class="timeline__note">{{ $event['detail'] }}</p>
                                    @endif
                                    @if (!empty($event['note']))
                                        <p class="timeline__note">{{ $event['note'] }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    @else
                        <p class="text-muted text-sm mb-0">Chưa có thao tác xử lý nào trên hồ sơ này.</p>
                    @endif
                </section>
            </div>

            {{-- Right Column: Assignment, Processing Actions, Email Notification --}}
            <aside class="detail-stack" aria-label="Thao tác xử lý yêu cầu">
                {{-- Assignment & Workflow State Card --}}
                <section class="card" aria-labelledby="actions-heading">
                    <h2 id="actions-heading" class="card__title">Phân công &amp; xử lý</h2>

                    <dl class="kv-list" style="grid-template-columns:1fr; margin-bottom:1rem;">
                        <div class="kv-item">
                            <dt class="kv-item__label">Trạng thái hiện tại</dt>
                            <dd class="kv-item__value">
                                <span class="badge badge--{{ $inquiry['status'] ?? 'new' }}">{{ $inquiry['statusLabel'] }}</span>
                            </dd>
                        </div>
                        <div class="kv-item">
                            <dt class="kv-item__label">Người phụ trách</dt>
                            <dd class="kv-item__value">
                                {{ !empty($inquiry['assignee']['name']) ? $inquiry['assignee']['name'] : 'Chưa phân công' }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Action: Self Claim (Sales on new unassigned) --}}
                    @if (!empty($actions['claim']))
                        <form action="{{ $actions['claim'] }}" method="POST" class="stack-sm" data-lock-on-submit>
                            @csrf
                            <input type="hidden" name="expected_status" value="{{ $expectedStatus }}">
                            <input type="hidden" name="expected_assignee_id" value="{{ $expectedAssigneeId }}">
                            <button type="submit" class="btn btn--gold btn--full" data-loading-text="Đang tiếp nhận…">
                                Tự nhận
                            </button>
                        </form>
                    @endif

                    {{-- Action: Assign / Reassign (Admin) --}}
                    @if (!empty($actions['assign']))
                        @if (!empty($actions['claim']))
                            <hr class="action-divider">
                        @endif
                        <form action="{{ $actions['assign'] }}" method="POST" class="stack-sm" data-lock-on-submit>
                            @csrf
                            <input type="hidden" name="expected_status" value="{{ $expectedStatus }}">
                            <input type="hidden" name="expected_assignee_id" value="{{ $expectedAssigneeId }}">

                            <div class="form-group">
                                <label for="assign-assignee-id" class="form-label">
                                    {{ !empty($inquiry['assignee']) ? 'Đổi người phụ trách' : 'Chọn nhân viên phụ trách' }}
                                </label>
                                <select id="assign-assignee-id" name="assignee_id" class="form-select" required>
                                    <option value="">Chọn nhân viên đang hoạt động</option>
                                    @foreach ($eligibleAssignees ?? [] as $staff)
                                        <option
                                            value="{{ $staff['id'] }}"
                                            @if ((string) $expectedAssigneeId === (string) $staff['id']) selected @endif
                                        >
                                            {{ $staff['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn--navy btn--full" data-loading-text="Đang cập nhật…">
                                {{ !empty($inquiry['assignee']) ? 'Đổi người phụ trách' : 'Giao yêu cầu' }}
                            </button>
                        </form>
                    @endif

                    {{-- Action: Add Note --}}
                    @if (!empty($actions['note']))
                        <hr class="action-divider">
                        <form action="{{ $actions['note'] }}" method="POST" class="stack-sm" novalidate data-lock-on-submit>
                            @csrf
                            <div class="form-group">
                                <label for="field-note" class="form-label">
                                    Ghi chú nội bộ <span class="form-required" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="field-note"
                                    name="note"
                                    class="form-textarea"
                                    maxlength="4000"
                                    rows="3"
                                    required
                                    placeholder="Ví dụ: Đã gọi xác nhận khối lượng và gửi bảng báo giá qua email..."
                                    @if (!empty($noteError))
                                        aria-invalid="true"
                                        aria-describedby="error-note"
                                    @endif
                                >{{ $oldNote ?? '' }}</textarea>
                                @if (!empty($noteError))
                                    <p id="error-note" class="form-error">{{ $noteError }}</p>
                                @endif
                            </div>
                            <button type="submit" class="btn btn--outline btn--full" data-loading-text="Đang lưu…">
                                Lưu ghi chú
                            </button>
                        </form>
                    @endif

                    {{-- Action: Complete --}}
                    @if (!empty($actions['complete']))
                        <hr class="action-divider">
                        <form
                            action="{{ $actions['complete'] }}"
                            method="POST"
                            data-confirm-message="Xác nhận đánh dấu yêu cầu {{ $inquiry['code'] }} là Hoàn tất?"
                        >
                            @csrf
                            <input type="hidden" name="expected_status" value="{{ $expectedStatus }}">
                            <input type="hidden" name="expected_assignee_id" value="{{ $expectedAssigneeId }}">
                            <button type="submit" class="btn btn--success btn--full">
                                Đánh dấu hoàn tất
                            </button>
                        </form>
                    @endif

                    {{-- Action: Reopen (Admin on completed) --}}
                    @if (!empty($actions['reopen']))
                        <hr class="action-divider">
                        <form action="{{ $actions['reopen'] }}" method="POST" class="stack-sm" data-lock-on-submit>
                            @csrf
                            <input type="hidden" name="expected_status" value="{{ $expectedStatus }}">
                            <input type="hidden" name="expected_assignee_id" value="{{ $expectedAssigneeId }}">

                            <div class="form-group">
                                <label for="reopen-assignee-id" class="form-label">Xác nhận người phụ trách khi mở lại</label>
                                <select id="reopen-assignee-id" name="assignee_id" class="form-select" required>
                                    <option value="">Chọn nhân viên đang hoạt động</option>
                                    @foreach ($eligibleAssignees ?? [] as $staff)
                                        <option
                                            value="{{ $staff['id'] }}"
                                            @if ((string) $expectedAssigneeId === (string) $staff['id']) selected @endif
                                        >
                                            {{ $staff['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn--navy btn--full" data-loading-text="Đang mở lại…">
                                Mở lại
                            </button>
                        </form>
                    @endif

                    @if (empty($actions['claim']) && empty($actions['assign']) && empty($actions['note']) && empty($actions['complete']) && empty($actions['reopen']))
                        <p class="text-sm text-muted mb-0">
                            Bạn chỉ có quyền xem hồ sơ này ở trạng thái hiện tại.
                        </p>
                    @endif
                </section>

                {{-- Internal Email Notification Card --}}
                <section class="card" aria-labelledby="notification-heading">
                    <h2 id="notification-heading" class="card__title">Thông báo email nội bộ</h2>
                    <dl class="kv-list" style="grid-template-columns:1fr; margin-bottom:0.85rem;">
                        <div class="kv-item">
                            <dt class="kv-item__label">Trạng thái gửi email</dt>
                            <dd class="kv-item__value">
                                <span class="badge badge--{{ $notification['status'] ?? 'pending' }}">
                                    {{ $notification['label'] }}
                                </span>
                            </dd>
                        </div>

                        @if (!empty($notification['sentAtLabel']))
                            <div class="kv-item">
                                <dt class="kv-item__label">Thời điểm gửi thành công</dt>
                                <dd class="kv-item__value">{{ $notification['sentAtLabel'] }}</dd>
                            </div>
                        @endif

                        @if (!empty($notification['lastError']))
                            <div class="kv-item">
                                <dt class="kv-item__label">Ghi nhận lỗi gần nhất</dt>
                                <dd class="kv-item__value" style="color:var(--status-danger-fg);">{{ $notification['lastError'] }}</dd>
                            </div>
                        @endif
                    </dl>

                    <p class="text-sm text-muted mt-0">
                        Email nội bộ chỉ chứa mã yêu cầu và liên kết quản trị. Trạng thái xử lý hồ sơ không thay đổi khi gửi lại email.
                    </p>

                    @if (!empty($actions['resendNotification']))
                        <form action="{{ $actions['resendNotification'] }}" method="POST" data-lock-on-submit>
                            @csrf
                            <button type="submit" class="btn btn--outline btn--full" data-loading-text="Đang gửi lại…">
                                Gửi lại thông báo
                            </button>
                        </form>
                    @endif
                </section>

                {{-- Preview-only helper to test concurrent claim conflict --}}
                @if (!empty($previewConflictTestUrl))
                    <section class="card card--subtle" aria-label="Mô phỏng xung đột bản xem thử">
                        <h3 class="card__title" style="font-size:0.95rem;">Kiểm thử xung đột (Bản xem thử)</h3>
                        <p class="text-sm text-muted mt-0">
                            Giả lập tình huống một nhân viên khác vừa tự nhận hồ sơ này ngay trước khi bạn bấm thao tác.
                        </p>
                        <a href="{{ $previewConflictTestUrl }}" class="btn btn--outline btn--sm">
                            Mô phỏng xung đột tự nhận
                        </a>
                    </section>
                @endif
            </aside>
        </div>
    </div>
</section>
@endsection
