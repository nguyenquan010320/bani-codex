@extends('layouts.admin')
@section('title', 'Tổng quan · Quản trị Bani Group')

@section('content')
<section class="page-section">
    <div class="container">
        <div class="admin-page-head"><h1 class="admin-page-head__title">Tổng quan</h1></div>
        @include('public.content.cards', ['cards' => array_map(fn ($item) => $item + ['summary' => $item['detail'] ?? null], $links)])
    </div>
</section>
@endsection
