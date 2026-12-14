<section class="home-section home-news" id="tin-tuc" aria-labelledby="home-news-title">
    <div class="container home-news__layout @if($recruitment !== []) home-news__layout--recruitment @endif">
        <div>
            <header class="home-news__heading">
                <h2 class="home-section-ribbon" id="home-news-title">{{ $copy['news_heading']['value'] }}</h2>
                @if($copy['news_kicker']['value'])
                    <p class="home-kicker">{{ $copy['news_kicker']['value'] }}</p>
                @endif
            </header>

            @if($posts->isNotEmpty())
                <div class="home-news__list">
                    @foreach($posts as $post)
                        @include('public.partials.home-news-card', ['post' => $post, 'titleId' => 'home-news-'.$loop->iteration.'-title'])
                    @endforeach
                </div>
            @else
                <p class="home-card home-empty">Chưa có bài viết được công bố.</p>
            @endif
            <a class="home-arrow home-news__all" href="{{ $navUrls['posts'] }}" data-contact-dock-avoid>
                <span>{{ $copy['news_empty_label']['value'] }}</span> <span aria-hidden="true">→</span>
            </a>
        </div>

        @if($recruitment !== [])
            <aside class="home-recruitment" id="tuyen-dung" aria-labelledby="home-recruitment-title">
                <h2 class="home-section-ribbon" id="home-recruitment-title">Tuyển dụng</h2>
                @if($recruitmentIsIllustrative)
                    <p class="home-recruitment__note">Nội dung minh họa</p>
                @endif
                <ul class="home-recruitment__list">
                    @foreach($recruitment as $position)
                        <li class="home-recruitment__position">
                            @if(!empty($position['url']))
                                <a class="home-recruitment__link home-article-link home-linked-card" href="{{ $position['url'] }}">
                            @endif
                            <div class="home-recruitment__content">
                                @php($image = $position['cover']['url'] ?? (isset($position['image']) ? asset($position['image']) : null))
                                @if($image)
                                    <div class="home-media">
                                        <img src="{{ $image }}" alt="" width="72" height="72" loading="lazy">
                                    </div>
                                @endif
                                <span class="home-recruitment__title" data-contact-dock-avoid>{{ $position['title'] }}</span>
                            </div>
                            @if(!empty($position['url']))
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @if($hasRecruitmentPosts)
                    <a class="home-arrow home-news__all" href="{{ route('website.recruitment') }}" data-contact-dock-avoid>
                        <span>Xem tất cả vị trí tuyển dụng</span> <span aria-hidden="true">→</span>
                    </a>
                @endif
            </aside>
        @endif
    </div>
</section>
