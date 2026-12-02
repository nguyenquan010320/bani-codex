@if($text['mobile'] !== null)
<span class="home-desktop-text">{{ $text['value'] }}</span><span class="home-mobile-text">{{ $text['mobile'] }}</span>
@else
{{ $text['value'] }}
@endif
