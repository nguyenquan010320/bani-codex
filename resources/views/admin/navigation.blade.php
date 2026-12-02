<nav class="admin-nav" data-admin-nav aria-label="Điều hướng quản trị">
    <a href="{{ $adminNavUrls['home'] }}" class="admin-nav__link" @if(request()->routeIs('staff.home')) aria-current="page" @endif>Tổng quan</a>
    @foreach($staffNavigation as $label => $items)
        <details class="admin-nav__group" name="admin-navigation">
            <summary @class(['admin-nav__link admin-nav__summary', 'is-current' => collect($items)->contains(fn ($item) => $item['active'] || ($item['secondary']['active'] ?? false))])>
                {{ $label }}
            </summary>
            <ul class="admin-nav__panel" aria-label="{{ $label }}">
                @foreach($items as $item)
                    <li><a href="{{ $item['url'] }}" @if($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a></li>
                    @isset($item['secondary'])
                        <li class="admin-nav__subitem"><a href="{{ $item['secondary']['url'] }}" @if($item['secondary']['active']) aria-current="page" @endif>{{ $item['secondary']['label'] }}</a></li>
                    @endisset
                @endforeach
            </ul>
        </details>
    @endforeach
</nav>
