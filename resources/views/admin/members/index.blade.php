@extends('layouts.admin')
@section('title', 'Công ty thành viên · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">Công ty thành viên</h1>
            <a class="btn btn--gold" href="{{ route('staff.members.create') }}">Thêm thành viên</a>
        </div>
        @include('partials.staff-feedback')
        @if(\App\Support\PublicReview::enabled())
            <p><a href="{{ route('home') }}#cong-ty-thanh-vien">Xem mục Công ty thành viên trên trang chủ</a></p>
        @endif

        @forelse($members as $member)
            @php($position = $members->firstItem() + $loop->index)
            <article class="admin-row member-admin-row" id="member-{{ $member->id }}" tabindex="-1">
                <div class="member-admin-identity">
                    @if($member->logo_file_id)
                        <img src="{{ route('staff.members.logo', ['member' => $member, 'file' => $member->logo_file_id]) }}"
                            alt="Logo {{ $member->name }}" width="72" height="48" loading="lazy">
                    @endif
                    <div>
                        <a href="{{ route('staff.members.edit', $member) }}">{{ $member->name }}</a>
                        <p>{{ $member->is_visible ? 'Đang hiển thị' : 'Đang ẩn' }}</p>
                        @if($member->website_url)
                            <a href="{{ $member->website_url }}" target="_blank" rel="noopener">Mở website thành viên</a>
                        @endif
                    </div>
                </div>
                <div class="row-wrap">
                    @if($canReorder)
                        <form class="member-admin-order" method="POST" action="{{ route('staff.members.reorder', $member) }}">
                            @csrf
                            <button type="submit" name="direction" value="up" class="btn btn--outline btn--sm"
                                aria-label="Lên một vị trí cho {{ $member->name }}" @disabled($position === 1)>Lên</button>
                            <button type="submit" name="direction" value="down" class="btn btn--outline btn--sm"
                                aria-label="Xuống một vị trí cho {{ $member->name }}" @disabled($position === $members->total())>Xuống</button>
                        </form>
                    @endif
                    <a class="btn btn--outline btn--sm" href="{{ route('staff.members.edit', $member) }}" aria-label="Sửa {{ $member->name }}">Sửa</a>
                    <form method="POST" action="{{ route('staff.members.visibility', $member) }}">
                        @csrf
                        <input type="hidden" name="is_visible" value="{{ $member->is_visible ? '0' : '1' }}">
                        <button class="btn btn--outline btn--sm">{{ $member->is_visible ? 'Ẩn khỏi trang chủ' : 'Hiển thị trên trang chủ' }}</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="empty-state">Chưa có công ty thành viên.</p>
        @endforelse
        @include('partials.pagination', ['paginator' => $members])
    </div>
</section>
@endsection
