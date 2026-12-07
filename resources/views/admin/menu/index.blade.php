@extends('layouts.admin')
@section('title', 'Quản lý menu · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head">
            <h1 class="admin-page-head__title">Quản lý menu</h1>
            <div class="row-wrap">
                <a class="btn btn--outline" href="{{ $navUrls['home'] }}" target="_blank" rel="noopener">Xem website</a>
                <a class="btn btn--gold" href="{{ route('staff.menu.create') }}">Thêm mục chính</a>
            </div>
        </div>
        @include('partials.staff-feedback')
        <h2 id="menu-main-heading">Mục chính</h2>
        @php($root = \App\Support\PublicMenu::ROOT)
        <ol class="menu-admin-list" aria-labelledby="menu-main-heading">
            @foreach($groups[$root] as $parent)
                <li>
                    @include('admin.menu.row', [
                        'entry' => $parent, 'group' => $root, 'first' => $loop->first, 'last' => $loop->last,
                        'parentVisible' => true, 'canAddChildren' => true,
                    ])
                    @if(!empty($groups[$parent['id']]))
                        <ol class="menu-admin-list menu-admin-list--children" aria-label="Mục con">
                            @foreach($groups[$parent['id']] as $child)
                                <li>
                                    @include('admin.menu.row', [
                                        'entry' => $child, 'group' => $parent['id'], 'first' => $loop->first, 'last' => $loop->last,
                                        'parentVisible' => $parent['visible'] && isset($targets[$parent['target']]),
                                        'canAddChildren' => false,
                                    ])
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endsection
