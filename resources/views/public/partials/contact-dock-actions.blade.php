@if($contactInfo['hotlines'])
    <details class="contact-dock__call">
        <summary>Gọi điện</summary>
        <div class="contact-dock__numbers">
            @foreach($contactInfo['hotlines'] as $hotline)
                <a href="{{ $hotline['url'] }}" aria-label="Gọi {{ $hotline['title'] }} {{ $hotline['label'] }}">{{ $hotline['label'] }}</a>
            @endforeach
        </div>
    </details>
@endif
@if($contactInfo['zalo_url'])
    <a href="{{ $contactInfo['zalo_url'] }}" target="_blank" rel="noopener" aria-label="Liên hệ qua Zalo">Zalo</a>
@endif
@if($contactInfo['messenger_url'])
    <a href="{{ $contactInfo['messenger_url'] }}" target="_blank" rel="noopener" aria-label="Nhắn tin qua Messenger">Messenger</a>
@endif
