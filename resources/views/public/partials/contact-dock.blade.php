@php
    $showUnconfiguredChannels = \App\Support\PublicReview::enabled();
    $contactChannels = [
        'facebook' => ['url' => $contactInfo['facebook_url'], 'label' => 'Xem fanpage Facebook'],
        'zalo' => ['url' => $contactInfo['zalo_url'], 'label' => 'Liên hệ qua Zalo'],
        'messenger' => ['url' => $contactInfo['messenger_url'], 'label' => 'Nhắn tin qua Messenger'],
    ];
@endphp

<div class="contact-dock" data-floating-controls>
    <button type="button" class="contact-dock__top" data-back-to-top aria-label="Về đầu trang" hidden>
        <span class="home-icon" aria-hidden="true">arrow_forward</span>
    </button>
    @if($showUnconfiguredChannels || array_filter(array_column($contactChannels, 'url')))
        <nav class="contact-dock__channels" data-contact-dock aria-label="Liên hệ nhanh">
            @foreach($contactChannels as $key => $channel)
                @if($channel['url'])
                    <a class="contact-dock__icon" href="{{ $channel['url'] }}" target="_blank" rel="noopener" aria-label="{{ $channel['label'] }}">
                        <img src="{{ asset('brand/social/'.$key.'.png') }}" alt="" width="24" height="24">
                    </a>
                @elseif($showUnconfiguredChannels)
                    <span class="contact-dock__icon" role="link" tabindex="0" aria-disabled="true" aria-label="{{ $channel['label'] }}"
                        aria-describedby="contact-dock-hint-{{ $key }}">
                        <img src="{{ asset('brand/social/'.$key.'.png') }}" alt="" width="24" height="24">
                        <span class="contact-dock__hint" id="contact-dock-hint-{{ $key }}">Chưa cấu hình liên kết</span>
                    </span>
                @endif
            @endforeach
        </nav>
    @endif
</div>
