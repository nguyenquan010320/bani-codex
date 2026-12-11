@extends('layouts.admin')
@section('title', $directory->label().' · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">{{ $directory->label() }}</h1>
            <a class="btn btn--gold" href="{{ route($directory->routeName('create')) }}">Thêm {{ $directory->itemName() }}</a>
        </div>
        @include('partials.staff-feedback')
        @include('admin.members.website-link')

        @forelse($members as $member)
            @php($position = $members->firstItem() + $loop->index)
            <article class="admin-row member-admin-row" id="member-{{ $member->id }}" tabindex="-1">
                <div class="member-admin-identity">
                    @if($member->logo_file_id)
                        <img src="{{ route($directory->routeName('logo'), ['member' => $member, 'file' => $member->logo_file_id]) }}"
                            alt="Logo {{ $member->name }}" width="72" height="48" loading="lazy">
                    @endif
                    <div>
                        <a href="{{ route($directory->routeName('edit'), $member) }}">{{ $member->name }}</a>
                        <p>{{ $member->is_visible ? 'Đang hiển thị' : 'Đang ẩn' }}</p>
                        @if($member->website_url)
                            <a href="{{ $member->website_url }}" target="_blank" rel="noopener">Mở website {{ $directory->itemName() }}</a>
                        @endif
                    </div>
                </div>
                <div class="row-wrap">
                    <form class="member-admin-order" method="POST" action="{{ route($directory->routeName('reorder'), $member) }}">
                        @csrf
                        <button type="submit" name="direction" value="up" class="btn btn--outline btn--sm"
                            aria-label="Lên một vị trí cho {{ $member->name }}" @disabled($position === 1)>Lên</button>
                        <button type="submit" name="direction" value="down" class="btn btn--outline btn--sm"
                            aria-label="Xuống một vị trí cho {{ $member->name }}" @disabled($position === $members->total())>Xuống</button>
                    </form>
                    <a class="btn btn--outline btn--sm" href="{{ route($directory->routeName('edit'), $member) }}" aria-label="Sửa {{ $member->name }}">Sửa</a>
                    <form method="POST" action="{{ route($directory->routeName('visibility'), $member) }}">
                        @csrf
                        <input type="hidden" name="is_visible" value="{{ $member->is_visible ? '0' : '1' }}">
                        <button class="btn btn--outline btn--sm">{{ $member->is_visible ? 'Ẩn khỏi trang chủ' : 'Hiển thị trên trang chủ' }}</button>
                    </form>
                </div>
            </article>
        @empty
            <p class="empty-state">Chưa có {{ mb_strtolower($directory->label()) }}.</p>
        @endforelse
        @include('partials.pagination', ['paginator' => $members])
    </div>
</section>
@endsection
