<div class="home-media areas-card__media">
    @if($cover)
        <figure>
            <img src="{{ $cover['url'] }}" alt="{{ $cover['alt'] }}" @if(!$featured) loading="lazy" @endif>
            @if($cover['isIllustration'])
                <figcaption>Ảnh minh họa</figcaption>
            @endif
        </figure>
    @else
        <p class="areas-card__placeholder">Chưa có ảnh cho lĩnh vực này</p>
    @endif
</div>
