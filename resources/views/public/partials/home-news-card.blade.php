<article class="home-news-card">
    <a class="home-news-card__link home-article-link home-linked-card" href="{{ $post['url'] }}"
        aria-labelledby="{{ $titleId }}">
        @include('public.partials.home-showcase-media', [
            'cover' => $post['cover'], 'mediaClass' => 'home-news-card__media', 'missingLabel' => 'Chưa có ảnh bài viết',
        ])
        <div class="home-news-card__body" data-contact-dock-avoid>
            @if(!empty($post['isIllustration']))
                <p class="home-news-card__note">Nội dung minh họa</p>
            @endif
            <h3 id="{{ $titleId }}">{{ $post['title'] }}</h3>
            @if(!empty($post['summary']))
                <p class="home-news-card__summary">{{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::after($post['summary'], 'Nội dung minh họa · '), 135) }}</p>
            @endif
        </div>
    </a>
</article>
