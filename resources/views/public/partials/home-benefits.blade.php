@php($heading = $copy['benefits_heading'])
<section class="home-section home-benefits" id="loi-ich" aria-labelledby="home-benefits-title">
    <div class="container home-benefits__layout">
        <header class="home-benefits__intro">
            @if($heading['value'] === $heading['default'])
                <h2 id="home-benefits-title" class="home-benefits__heading" aria-label="{{ $heading['value'] }}">
                    <span class="home-benefits__badge"><strong>3</strong> <span>lợi ích</span></span>
                    <span class="home-benefits__heading-copy"><span>khi lựa chọn</span> <strong>Bani Group</strong></span>
                </h2>
            @else
                <h2 id="home-benefits-title" class="home-benefits__heading--custom">{{ $heading['value'] }}</h2>
            @endif
            <p data-contact-dock-avoid>{{ $copy['benefits_intro']['value'] }}</p>
        </header>
        <ul class="home-benefits__list">
            @foreach($benefits as $benefit)
                <li class="home-benefit">
                    <figure @class(['home-media home-benefit__media', 'home-benefit__media--logo' => $benefit['logo']])>
                        <img src="{{ $benefit['image'] }}" width="96" height="96" loading="lazy" alt="{{ $benefit['logo'] ? '' : $benefit['alt'] }}">
                        @if($benefit['illustrative'])<figcaption>Ảnh minh họa</figcaption>@endif
                    </figure>
                    <div class="home-benefit__copy" data-contact-dock-avoid>
                        <h3>{{ $benefit['title'] }}</h3>
                        <p>{{ $benefit['description'] }}</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>
