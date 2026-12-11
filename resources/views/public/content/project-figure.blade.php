<figure class="project-article-image">
    <img src="{{ $image['url'] }}" alt="{{ $image['alt'] }}" loading="lazy">
    @if(filled($image['caption']))<figcaption>{{ $image['caption'] }}</figcaption>@endif
</figure>
