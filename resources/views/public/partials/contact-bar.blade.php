@php
    $showUnconfigured = \App\Support\PublicReview::enabled();
    $channels = [
        'Facebook' => [$contactInfo['facebook_url'], 'facebook.png'],
        'Zalo' => [$contactInfo['zalo_url'], 'zalo.png'],
    ];
    $primaryHotline = collect($contactInfo['hotlines'])->firstWhere('position', 1);
@endphp

@foreach(['desktop' => ['Zalo', 'Facebook'], 'mobile' => ['Facebook', 'Zalo']] as $mode => $channelOrder)
    @continue(!$showUnconfigured && !$primaryHotline && !array_filter($channelOrder, fn ($label) => $channels[$label][0]))
    <nav class="site-contact-bar site-contact-bar--{{ $mode }}" aria-label="Kênh liên hệ trên đầu trang">
        <div class="container site-contact-bar__inner">
            @foreach($channelOrder as $label)
                @php([$url, $icon] = $channels[$label])
                @if($url)
                    <a class="site-contact-bar__item" href="{{ $url }}" aria-label="{{ $label }}" target="_blank" rel="noopener">
                        <img src="{{ asset('brand/social/'.$icon) }}" width="20" height="20" alt="">
                    </a>
                @elseif($showUnconfigured)
                    <span class="site-contact-bar__item" role="link" aria-disabled="true" aria-label="{{ $label }} — Chưa cấu hình">
                        <img src="{{ asset('brand/social/'.$icon) }}" width="20" height="20" alt="">
                        @if($mode === 'desktop')<span aria-hidden="true">Chưa cấu hình</span>@endif
                    </span>
                @endif
            @endforeach

            @if($primaryHotline)
                <a class="site-contact-bar__item site-contact-bar__phone" href="{{ $primaryHotline['url'] }}"
                    aria-label="Gọi hotline {{ $primaryHotline['label'] }}">
                    @include('public.partials.contact-bar-phone-icon')
                    <span>{{ $primaryHotline['label'] }}</span>
                </a>
            @elseif($showUnconfigured)
                <span class="site-contact-bar__item site-contact-bar__phone" role="link" aria-disabled="true" aria-label="Hotline — Chưa cấu hình">
                    @include('public.partials.contact-bar-phone-icon')
                    <span aria-hidden="true">Chưa cấu hình</span>
                </span>
            @endif
        </div>
    </nav>
@endforeach
