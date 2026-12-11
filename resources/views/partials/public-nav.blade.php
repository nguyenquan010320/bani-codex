@php
    $navLinkClass = $mobile ? 'mobile-nav__link' : 'site-nav__link';
@endphp
@foreach($publicMenu as $item)
    @php
        $key = $item['id'];
        $name = $item['label'];
        $children = $item['children'];
        $catalogueGroup = $key === 'catalogue' && $item['target'] === 'page:catalogue';
        $areasGroup = $key === 'areas' && $item['target'] === 'page:areas';
        if ($mobile && $catalogueGroup) {
            array_unshift($children, ['url' => $item['url'], 'label' => 'Tất cả sản phẩm']);
        }
        $toggleRow = $mobile && $children && ($catalogueGroup || $areasGroup);
        $submenuId = 'menu-'.($mobile ? 'mobile' : 'desktop').'-'.$key;
        $current = ($item['section'] ?? null) === $activeNav || $item['url'] === url()->current();
    @endphp
    @if($mobile)<li>@endif
    @if($children)
        <div class="public-nav-group" data-public-nav-group>
            <div class="public-nav-group__trigger">
    @endif
    @unless($toggleRow)
        <a href="{{ $item['url'] }}" class="{{ $navLinkClass }}" @if($current) aria-current="page" @endif>{{ $name }}</a>
    @endunless
    @if($children)
                <button type="button" class="public-nav-group__toggle{{ $toggleRow ? ' public-nav-group__toggle--row '.$navLinkClass : '' }}"
                    @if(!$toggleRow) aria-label="Menu con {{ $name }}" @elseif($current) aria-current="page" @endif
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
                    <li><a href="{{ $child['url'] }}" @if($child['url'] === url()->current()) aria-current="page" @endif>{{ $child['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
    @endif
    @if($mobile)</li>@endif
@endforeach
