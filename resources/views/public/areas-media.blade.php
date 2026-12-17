<div class="home-media areas-card__media">
    @if(!empty($item['cover']))
        <figure>
            @include('public.partials.card-cover', [
                'cover' => $item['cover'], 'cardUrl' => $item['url'], 'cardTitle' => $item['title'], 'imageLazy' => !$featured,
            ])
            @if(!empty($item['cover']['isIllustration']))
                <figcaption>Ảnh minh họa</figcaption>
            @endif
        </figure>
    @else
        <p class="areas-card__placeholder">{{ $emptyLabel ?? 'Chưa có ảnh cho lĩnh vực này' }}</p>
    @endif
</div>
