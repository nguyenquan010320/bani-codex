@extends('backend.layout')
@section('title', 'Hộp yêu cầu')
@section('content')
    <form method="GET" action="{{ route('staff.inquiries.index') }}">
        <label>Trạng thái
            <select name="status">
                @foreach($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($filters['status'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>Phạm vi
            <select name="scope">
                @foreach($scopes as $key => $label)
                    <option value="{{ $key }}" @selected($filters['scope'] === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <button>Lọc</button>
        <a href="{{ route('staff.inquiries.index') }}">Xóa lọc</a>
    </form>
    @forelse($inquiries as $item)
        <article>
            <a href="{{ $item['detailUrl'] }}">{{ $item['code'] }}</a>
            <p>
                {{ $item['createdAtLabel'] }} · {{ $item['productName'] ?? $item['typeLabel'] }}
                @if($item['variantLabel']) · {{ $item['variantLabel'] }} @endif
                · {{ $item['statusLabel'] }} · {{ $item['assigneeName'] ?? 'Chưa giao' }}
            </p>
        </article>
    @empty
        <p>{{ $hasInquiries ? 'Không có kết quả.' : 'Chưa có yêu cầu.' }}</p>
    @endforelse
    {{ $inquiries->links() }}
@endsection
