<dl class="company-contact">
    @if($contactInfo['address'])
        <div class="company-contact__wide"><dt>Địa chỉ</dt><dd>{{ $contactInfo['address'] }}</dd></div>
    @endif
    @foreach($contactInfo['hotlines'] as $hotline)
        <div><dt>{{ $contactLabels['footer_hotline_'.$hotline['position']]['value'] ?? $hotline['title'] }}</dt><dd><a href="{{ $hotline['url'] }}">{{ $hotline['label'] }}</a></dd></div>
    @endforeach
    @if($contactInfo['email'])
        <div class="company-contact__wide"><dt>{{ $contactLabels['footer_email_label']['value'] ?? 'Email' }}</dt><dd><a href="mailto:{{ $contactInfo['email'] }}">{{ $contactInfo['email'] }}</a></dd></div>
    @endif
</dl>
