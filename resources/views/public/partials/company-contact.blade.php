<dl class="company-contact">
    @if($contactInfo['address'])
        <div><dt>Địa chỉ</dt><dd>{{ $contactInfo['address'] }}</dd></div>
    @endif
    @foreach($contactInfo['hotlines'] as $hotline)
        <div><dt>{{ $hotline['title'] }}</dt><dd><a href="{{ $hotline['url'] }}">{{ $hotline['label'] }}</a></dd></div>
    @endforeach
    @if($contactInfo['email'])
        <div><dt>Email</dt><dd><a href="mailto:{{ $contactInfo['email'] }}">{{ $contactInfo['email'] }}</a></dd></div>
    @endif
</dl>
