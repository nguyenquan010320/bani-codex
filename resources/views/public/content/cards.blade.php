<div class="home-products">
    @foreach($cards as $item)
        <article class="home-product">
            @if(!empty($item['cover']))
                <a class="home-product__media" href="{{ $item['url'] }}" tabindex="-1" aria-hidden="true">
                    <img src="{{ $item['cover']['url'] }}" alt="" loading="lazy" width="480" height="270">
                </a>
            @endif
            <div class="home-product__body">
                @if(!empty($item['date']))<p class="home-product__label">{{ $item['date'] }}</p>@endif
                <h3><a href="{{ $item['url'] }}">{{ $item['title'] }}</a></h3>
                @if(!empty($item['summary']))<p>{{ $item['summary'] }}</p>@endif
            </div>
        </article>
    @endforeach
</div>
