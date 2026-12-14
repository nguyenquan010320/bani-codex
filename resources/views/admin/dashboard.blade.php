@extends('layouts.admin')
@section('title', 'Tổng quan · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head"><h1 class="admin-page-head__title">Tổng quan</h1></div>
        @foreach($staffNavigation as $label => $items)
            <section class="admin-overview__group" aria-labelledby="overview-group-{{ $loop->index }}">
                <h2 id="overview-group-{{ $loop->index }}">{{ $label }}</h2>
                <div class="admin-overview__grid">
                    @foreach($items as $key => $item)
                        <article class="card admin-overview__card" aria-labelledby="overview-{{ $key }}">
                            <h3 id="overview-{{ $key }}"><a href="{{ $item['url'] }}">{{ $item['label'] }}</a></h3>
                            <p>{{ $item['description'] }}</p>
                            @isset($counts[$key])<p class="admin-overview__count">{{ $counts[$key] }}</p>@endisset
                            <div class="admin-overview__links">
                                @isset($item['secondary'])
                                    <a href="{{ $item['secondary']['url'] }}">{{ $item['secondary']['label'] }}</a>
                                @endisset
                                @isset($item['public'])
                                    <a href="{{ $item['public'] }}" target="_blank" rel="noopener"
                                        aria-label="Xem trên website: {{ $item['label'] }} (mở tab mới)">Xem trên website</a>
                                @endisset
                                @if(in_array($key, ['companies', 'members'], true))
                                    @php($directory = $key === 'companies' ? \App\Support\CompanyDirectory::Members : \App\Support\CompanyDirectory::Partners)
                                    @include('admin.members.website-link', ['membersPublic' => $directoryVisibility[$directory->value]])
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</section>
@endsection
