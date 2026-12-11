<aside class="contact-map" aria-label="Bản đồ Bani Group">
    <div id="contact-map" class="contact-map__frame" data-map-embed data-contact-dock-avoid>
        <template>
            <iframe title="Vị trí {{ $siteBrand['name'] }} trên Google Maps"
                src="{{ $contactInfo['maps_embed_url'] }}" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
        </template>
    </div>
</aside>
