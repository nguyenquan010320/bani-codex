@if($contactInfo['hotlines'] || $contactInfo['zalo_url'] || $contactInfo['messenger_url'])
    <aside class="contact-dock" data-contact-dock aria-label="Liên hệ nhanh">
        @if($contactInfo['zalo_url'] || $contactInfo['messenger_url'])
            <div class="contact-dock__desktop">
                @include('public.partials.contact-dock-actions')
            </div>
            <details class="contact-dock__mobile">
                <summary>Liên hệ</summary>
                <div class="contact-dock__actions">
                    @include('public.partials.contact-dock-actions')
                </div>
            </details>
        @else
            @include('public.partials.contact-dock-actions')
        @endif
    </aside>
@endif
