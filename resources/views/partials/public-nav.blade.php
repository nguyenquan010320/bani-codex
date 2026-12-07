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
        $toggleRow = $mobile && in_array($key, ['catalogue', 'contact'], true);
        if ($toggleRow) {
            $children = $key === 'catalogue'
                ? [['url' => $navUrls['catalogue'], 'label' => 'Tất cả sản phẩm'], ...$children]
                : [
                    ['url' => $navUrls['contact'].'#thong-tin-lien-he', 'label' => 'Thông tin liên hệ'],
                    ['url' => $navUrls['contact'].'#gui-tin-nhan-hop-tac', 'label' => 'Gửi tin nhắn hợp tác'],
                ];
        }
        $submenuId = 'menu-'.($mobile ? 'mobile' : 'desktop').'-'.$key;
    @endphp
    @if($mobile)<li>@endif
    @if($children)
        <div class="public-nav-group" data-public-nav-group>
            <div class="public-nav-group__trigger">
    @endif
    @unless($toggleRow)
        <a href="{{ $navUrls[$key] }}" class="{{ $navLinkClass }}" @if($activeNav === $key) aria-current="page" @endif>{{ $name }}</a>
    @endunless
    @if($children)
                <button type="button" class="public-nav-group__toggle{{ $toggleRow ? ' public-nav-group__toggle--row '.$navLinkClass : '' }}"
                    @if(!$toggleRow) aria-label="Menu con {{ $name }}" @elseif($activeNav === $key) aria-current="page" @endif
                    aria-controls="{{ $submenuId }}" aria-expanded="false" data-public-nav-toggle>
                    @if($toggleRow){{ $name }}@endif
                    <span aria-hidden="true"></span>
                </button>
                @if($toggleRow)
                    <noscript><span class="{{ $navLinkClass }}">{{ $name }}</span></noscript>
                @endif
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
