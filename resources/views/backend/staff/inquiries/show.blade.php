@extends('backend.layout')
@section('title', $inquiry['code'])
@section('content')
    <a href="{{ route('staff.inquiries.index') }}">Hộp yêu cầu</a>
    <p>{{ $inquiry['statusLabel'] }} · {{ $inquiry['createdAtLabel'] }} · {{ $inquiry['assignee']['name'] ?? 'Chưa giao' }}</p>
    <h2>Thông tin liên hệ</h2>
    <p>{{ $inquiry['contact']['name'] }}</p>
    @if($inquiry['contact']['phone']) <p>{{ $inquiry['contact']['phone'] }}</p> @endif
    @if($inquiry['contact']['email']) <p>{{ $inquiry['contact']['email'] }}</p> @endif
    @if($inquiry['contact']['message']) <p>{{ $inquiry['contact']['message'] }}</p> @endif

    @if($inquiry['snapshot'])
        <h2>{{ $inquiry['snapshot']['productName'] }}</h2>
        <p>{{ $inquiry['snapshot']['variantLabel'] ?? 'Báo giá cấp sản phẩm' }}</p>
        @if($inquiry['snapshot']['unit']) <p>Đơn vị: {{ $inquiry['snapshot']['unit'] }}</p> @endif
        @if($inquiry['snapshot']['specs'])
            <dl>
                @foreach($inquiry['snapshot']['specs'] as $spec)
                    <dt>{{ $spec['label'] }}</dt><dd>{{ $spec['value'] }} {{ $spec['unit'] ?? '' }}</dd>
                @endforeach
            </dl>
        @endif
    @else
        <h2>Tư vấn chung</h2>
    @endif

    <h2>Xử lý yêu cầu</h2>
    @php
        $labels = [
            'claim' => 'Tự nhận',
            'assign' => $inquiry['assignee'] ? 'Đổi người phụ trách' : 'Giao yêu cầu',
            'complete' => 'Đánh dấu hoàn tất',
            'reopen' => 'Mở lại',
        ];
    @endphp
    @foreach($labels as $action => $label)
        @if(isset($allowedActions[$action]))
            <form method="POST" action="{{ $allowedActions[$action] }}">
                @csrf
                <input type="hidden" name="expected_status" value="{{ $inquiry['status'] }}">
                <input type="hidden" name="expected_assignee_id" value="{{ $inquiry['assignee']['id'] ?? '' }}">
                @if(in_array($action, ['assign', 'reopen'], true))
                    <label>Người phụ trách
                        <select name="assignee_id" required>
                            <option value="">Chọn nhân viên</option>
                            @foreach($eligibleAssignees as $assignee)
                                <option value="{{ $assignee['id'] }}" @selected((string) old('assignee_id', $inquiry['assignee']['id'] ?? '') === (string) $assignee['id'])>{{ $assignee['name'] }}</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                <button @if($action === 'complete') onclick="return confirm('Đánh dấu yêu cầu này đã hoàn tất?')" @endif>{{ $label }}</button>
            </form>
        @endif
    @endforeach
    @if(isset($allowedActions['note']))
        <form method="POST" action="{{ $allowedActions['note'] }}">
            @csrf
            <p><label>Ghi chú <textarea name="note" required maxlength="4000">{{ old('note') }}</textarea></label></p>
            <button>Lưu ghi chú</button>
        </form>
    @endif

    <h2>Lịch sử</h2>
    <ol>
        @foreach($events as $event)
            <li>
                {{ $event['createdAtLabel'] }} · {{ $event['actorName'] ?? '—' }} · {{ $event['label'] }}
                @if($event['detail']) · {{ $event['detail'] }} @endif
                @if($event['note']) <p>{{ $event['note'] }}</p> @endif
            </li>
        @endforeach
    </ol>

    <h2>Thông báo email</h2>
    <p>{{ $inquiry['notification']['label'] }} {{ $inquiry['notification']['sentAtLabel'] }}</p>
    @if(isset($allowedActions['resendNotification']))
        <form method="POST" action="{{ $allowedActions['resendNotification'] }}">
            @csrf
            <button>Gửi lại thông báo</button>
        </form>
    @endif
@endsection
