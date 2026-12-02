@extends('layouts.admin')

@section('title', 'Hộp yêu cầu — Quản trị Bani Group')

@php
    $currentStatus = $filters['status'] ?? 'new';
    $currentScope = $filters['scope'] ?? 'unassigned';
    $availableScopes = $filters['availableScopes'] ?? [
        ['value' => 'unassigned', 'label' => 'Chưa giao'],
        ['value' => 'mine', 'label' => 'Của tôi'],
        ['value' => 'all', 'label' => 'Tất cả'],
    ];
    $inboxUrl = $adminNavUrls['inbox'] ?? '/quan-tri/yeu-cau';
@endphp

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <div>
                <h1 class="admin-page-head__title">Hộp yêu cầu báo giá &amp; tư vấn</h1>
                <p class="admin-page-head__sub">
                    Theo dõi yêu cầu mới từ khách hàng, tiếp nhận xử lý và xem bản chụp quy cách tại thời điểm gửi.
                </p>
            </div>
            @if (!empty($isDemoData))
                <span class="demo-pill demo-pill--light">Dữ liệu minh họa · Cập nhật trực tiếp từ form khách</span>
            @endif
        </div>

        @if (!empty($flashSuccess))
            <div class="alert alert--success" role="status">
                <p class="mt-0">{{ $flashSuccess }}</p>
            </div>
        @endif

        @if (!empty($flashNotice))
            <div class="alert alert--warning" role="alert">
                <p class="mt-0">{{ $flashNotice }}</p>
            </div>
        @endif

        <div class="filter-panel">
            <div class="filter-pills" role="navigation" aria-label="Lọc nhanh theo trạng thái">
                @foreach ($statuses as $value => $label)
                    <a
                        href="{{ route('staff.inquiries.index', array_replace($filterQuery, ['status' => $value])) }}"
                        class="filter-pill {{ $currentStatus === $value ? 'filter-pill--active' : '' }}"
                        @if ($currentStatus === $value) aria-current="page" @endif
                    >
                        {{ $label }}
                        @if (isset($statusCounts[$value]))
                            <span>({{ $statusCounts[$value] }})</span>
                        @endif
                    </a>
                @endforeach
            </div>

            <form action="{{ $inboxUrl }}" method="GET" class="filter-form filter-form--inquiries" role="search" aria-label="Tìm và lọc yêu cầu">
                <div class="form-group">
                    <label for="filter-keyword" class="form-label">Tìm yêu cầu</label>
                    <input id="filter-keyword" class="form-input" type="search" name="q" value="{{ $filterQuery['q'] ?? '' }}"
                        maxlength="254" autocomplete="off" placeholder="Mã BG-19, tên, số điện thoại hoặc email">
                </div>

                <div class="form-group">
                    <label for="filter-status" class="form-label">Trạng thái xử lý</label>
                    <select id="filter-status" name="status" class="form-select">
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected($currentStatus === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-notification" class="form-label">Thông báo email</label>
                    <select id="filter-notification" name="notification" class="form-select">
                        <option value="">Tất cả thông báo</option>
                        <option value="failed" @selected(($filterQuery['notification'] ?? '') === 'failed')>Gửi email lỗi</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="filter-scope" class="form-label">Phạm vi</label>
                    <select id="filter-scope" name="scope" class="form-select">
                        @foreach ($availableScopes as $scopeOpt)
                            <option value="{{ $scopeOpt['value'] }}" @if ($currentScope === $scopeOpt['value']) selected @endif>
                                {{ $scopeOpt['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-form__actions">
                    <button type="submit" class="btn btn--navy">Áp dụng bộ lọc</button>
                    @if (!empty($hasActiveFilters))
                        <a href="{{ $resetFilterUrl ?? $inboxUrl }}" class="btn btn--outline">Xóa lọc</a>
                    @endif
                </div>
            </form>
        </div>

        @if (count($inquiries) > 0)
            {{-- Desktop Table View --}}
            <div class="inbox-table-wrap">
                <table class="inbox-table">
                    <thead>
                        <tr>
                            <th scope="col">Mã</th>
                            <th scope="col">Thời điểm nhận</th>
                            <th scope="col">Sản phẩm / Quy cách</th>
                            <th scope="col">Trạng thái</th>
                            <th scope="col">Người phụ trách</th>
                            <th scope="col">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($inquiries as $row)
                            <tr>
                                <td>
                                    <span class="inquiry-code">{{ $row['code'] }}</span>
                                    @if (!empty($row['isJustCreated']))
                                        <div><span class="badge badge--new" style="margin-top:0.25rem;">Vừa nhận</span></div>
                                    @endif
                                </td>
                                <td>
                                    <span style="white-space:nowrap;">{{ $row['createdAtLabel'] }}</span>
                                </td>
                                <td>
                                    @if (!empty($row['productName']))
                                        <strong>{{ $row['productName'] }}</strong>
                                        <div class="text-sm text-muted">
                                            {{ !empty($row['variantLabel']) ? $row['variantLabel'] : 'Báo giá cấp sản phẩm' }}
                                        </div>
                                    @else
                                        <strong>{{ $row['typeLabel'] ?? 'Tư vấn chung' }}</strong>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge--{{ $row['status'] ?? 'new' }}">{{ $row['statusLabel'] }}</span>
                                    @if (!empty($row['notificationStatus']) && $row['notificationStatus'] === 'failed')
                                        <div style="margin-top:0.3rem;">
                                            <span class="badge badge--failed">{{ $row['notificationLabel'] ?? 'Email gửi lỗi' }}</span>
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($row['assigneeName']))
                                        {{ $row['assigneeName'] }}
                                    @else
                                        <span class="text-muted">Chưa phân công</span>
                                    @endif
                                </td>
                                <td>
                                    <a href="{{ $row['detailUrl'] }}" class="btn btn--outline btn--sm">Mở chi tiết</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Mobile Card View (360px friendly) --}}
            <div class="inbox-cards" aria-label="Danh sách yêu cầu">
                @foreach ($inquiries as $row)
                    <article class="inbox-card">
                        <div class="inbox-card__top">
                            <span class="inquiry-code">{{ $row['code'] }}</span>
                            <div class="row-wrap" style="gap:0.35rem;">
                                <span class="badge badge--{{ $row['status'] ?? 'new' }}">{{ $row['statusLabel'] }}</span>
                                @if (!empty($row['notificationStatus']) && $row['notificationStatus'] === 'failed')
                                    <span class="badge badge--failed">{{ $row['notificationLabel'] ?? 'Email lỗi' }}</span>
                                @endif
                            </div>
                        </div>

                        <div>
                            @if (!empty($row['productName']))
                                <div class="inbox-card__title">{{ $row['productName'] }}</div>
                                <div class="inbox-card__sub">
                                    {{ !empty($row['variantLabel']) ? $row['variantLabel'] : 'Báo giá cấp sản phẩm' }}
                                </div>
                            @else
                                <div class="inbox-card__title">{{ $row['typeLabel'] ?? 'Tư vấn chung' }}</div>
                            @endif
                        </div>

                        <div class="inbox-card__meta">
                            <span>Nhận lúc: {{ $row['createdAtLabel'] }}</span>
                            <span>Phụ trách: {{ !empty($row['assigneeName']) ? $row['assigneeName'] : 'Chưa phân công' }}</span>
                        </div>

                        <div class="inbox-card__foot">
                            <span class="text-sm text-muted">{{ $row['typeLabel'] }}</span>
                            <a href="{{ $row['detailUrl'] }}" class="btn btn--navy btn--sm">Xem chi tiết</a>
                        </div>
                    </article>
                @endforeach
            </div>

            @if (is_object($inquiries) && method_exists($inquiries, 'hasPages') && $inquiries->hasPages())
                <nav class="pagination" aria-label="Phân trang hộp yêu cầu">
                    <span class="pagination__info">
                        Trang {{ $inquiries->currentPage() }} / {{ $inquiries->lastPage() }} ({{ $inquiries->total() }} yêu cầu)
                    </span>
                    <div class="pagination__links">
                        @if ($inquiries->previousPageUrl())
                            <a href="{{ $inquiries->previousPageUrl() }}" class="pagination__link">Trước</a>
                        @else
                            <span class="pagination__link" aria-disabled="true">Trước</span>
                        @endif

                        @for ($page = 1; $page <= $inquiries->lastPage(); $page++)
                            <a href="{{ $inquiries->url($page) }}" class="pagination__link" @if ($page === $inquiries->currentPage()) aria-current="page" @endif>
                                {{ $page }}
                            </a>
                        @endfor

                        @if ($inquiries->nextPageUrl())
                            <a href="{{ $inquiries->nextPageUrl() }}" class="pagination__link">Sau</a>
                        @else
                            <span class="pagination__link" aria-disabled="true">Sau</span>
                        @endif
                    </div>
                </nav>
            @endif
        @else
            <div class="empty-state" role="status">
                @if ($hasActiveFilters || $hasAnyInquiries)
                    <h2 class="empty-state__title">Không có kết quả</h2>
                    <p class="empty-state__desc">
                        Không có yêu cầu nào khớp với từ khóa và bộ lọc đã chọn.
                    </p>
                @else
                    <h2 class="empty-state__title">Chưa có yêu cầu</h2>
                    <p class="empty-state__desc">
                        Khi khách hàng gửi yêu cầu báo giá hoặc liên hệ tư vấn trên website, hồ sơ sẽ xuất hiện ngay tại đây.
                    </p>
                @endif
            </div>
        @endif
    </div>
</section>
@endsection
