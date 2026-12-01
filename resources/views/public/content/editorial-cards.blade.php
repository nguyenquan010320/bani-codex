<div class="editorial-grid{{ $isProjects ? ' editorial-grid--projects' : '' }}">
    @foreach($cards as $item)
        <article class="editorial-card">
            <div class="editorial-card__media">
                @if(!empty($item['cover']))
                    <img src="{{ $item['cover']['url'] }}" alt="{{ $item['cover']['alt'] ?? '' }}" loading="lazy">
                @else
                    <p class="editorial-placeholder">Chưa có ảnh</p>
                @endif
            </div>
            <div class="editorial-card__copy">
                @if($item['label'] ?? $item['date'] ?? null)
                    <p class="editorial-label">{{ $item['label'] ?? $item['date'] }}</p>
                @endif
                <h2 class="{{ $isProjects ? 'editorial-heading' : '' }}">{{ $item['title'] }}</h2>
                @if(!empty($item['summary']))<p>{{ $item['summary'] }}</p>@endif
            </div>
            <div class="editorial-card__action">
                @if(!empty($item['scope']))
                    <p class="editorial-label">Hạng mục Bani Group đảm nhận</p>
                    <p>{{ $item['scope'] }}</p>
                @endif
                <a href="{{ $item['url'] }}">{{ $label }}<span class="sr-only"> · {{ $item['title'] }}</span></a>
            </div>
        </article>
    @endforeach
</div>
