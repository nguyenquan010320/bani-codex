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
        @if(app()->isLocal())
            <p><a href="{{ route('home', ['footer-preview' => 1]) }}#cong-ty-thanh-vien">Xem bố cục với bốn logo Bani Group minh họa</a></p>
        @endif

        @forelse($members as $member)
            <article class="admin-row member-admin-row">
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
