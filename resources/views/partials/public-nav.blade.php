@php
    $items = [
        'home' => 'Trang chủ',
        'about' => 'Giới thiệu',
        'catalogue' => 'Sản phẩm',
        'areas' => 'Lĩnh vực',
        'projects' => 'Dự án',
        'posts' => 'Tin tức',
        'contact' => 'Liên hệ',
    ];
    $navLinkClass ??= $mobile ? 'mobile-nav__link' : 'site-nav__link';
@endphp
@foreach($items as $key => $name)
    @php
        $children = $navChildren[$key] ?? [];
        $submenuId = 'menu-'.($mobile ? 'mobile' : 'desktop').'-'.$key;
    @endphp
    @if($mobile)<li>@endif
    @if($children)
        <div class="public-nav-group" data-public-nav-group>
            <div class="public-nav-group__trigger">
    @endif
    <a href="{{ $navUrls[$key] }}" class="{{ $navLinkClass }}" @if($activeNav === $key) aria-current="page" @endif>{{ $name }}</a>
    @if($children)
                <button type="button" class="public-nav-group__toggle" aria-label="Menu con {{ $name }}" aria-controls="{{ $submenuId }}" aria-expanded="false" data-public-nav-toggle>
                    <span aria-hidden="true"></span>
                </button>
            </div>
            <ul id="{{ $submenuId }}" class="public-nav-group__links" hidden>
                @foreach($children as $child)
                    <li><a href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($mobile)</li>@endif
@endforeach
