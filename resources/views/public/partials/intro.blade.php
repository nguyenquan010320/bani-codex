<header class="areas-intro">
    <div class="container areas-intro__inner">
        <div>
            @if(!empty($backUrl))
                <a class="editorial-intro__back" href="{{ $backUrl }}">{{ $label }}</a>
            @else
                <p class="areas-intro__label">{{ $label }}</p>
            @endif
            @if(!empty($previewStatus))
                <p class="demo-pill">Xem trước · {{ $statusLabels[$previewStatus] }}</p>
            @endif
            <h1>{{ $heading }}</h1>
            @if(!empty($summary))<p class="editorial-intro__lead">{{ $summary }}</p>@endif
        </div>
    </div>
</header>
