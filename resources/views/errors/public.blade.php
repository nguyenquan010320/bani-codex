@extends('layouts.public')
@php
    $profile = new \App\Support\SiteProfile(loadSettings: false);
@endphp
@section('title', $heading.' · Bani Group')
@section('body-class', 'bani-public editorial-page')

@section('content')
    <section class="container editorial-section">
        <div class="editorial-card editorial-status">
            <p class="editorial-label">{{ $status }}</p>
            <h1 class="editorial-heading">{{ $heading }}</h1>
            <p>{{ $description }}</p>
            <div class="editorial-actions">
                <a href="{{ $nextUrl }}" class="btn btn--gold">{{ $nextLabel }}</a>
                <a href="{{ route('home') }}" class="btn btn--outline">Về trang chủ</a>
            </div>
        </div>
    </section>
@endsection
