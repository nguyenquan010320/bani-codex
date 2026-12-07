@php
    $target = $targets[$entry['target']] ?? null;
    $label = $entry['label'] ?? $target['label'] ?? 'Đích chưa công khai';
    $parameters = ['group' => $group, 'item' => $entry['id']];
@endphp
<article class="admin-row menu-admin-row" id="muc-{{ $entry['id'] }}">
    <div>
        <a href="{{ route('staff.menu.edit', $parameters) }}">{{ $label }}</a>
        <p>
            @if($target)
                <span>{{ parse_url($target['url'], PHP_URL_PATH) ?: '/' }}</span> ·
            @endif
            @if(!$entry['visible'])
                Đang ẩn
            @elseif(!$parentVisible)
                Ẩn theo mục chính
            @elseif(!$target)
                Đích chưa công khai
            @else
                Đang hiển thị
            @endif
        </p>
    </div>
    <div class="row-wrap menu-admin-actions">
        <form class="row-wrap" method="POST" action="{{ route('staff.menu.reorder', $parameters) }}">
            @csrf
            <button class="btn btn--outline btn--sm" name="direction" value="up"
                aria-label="Lên một vị trí cho {{ $label }}" @disabled($first)>Lên</button>
            <button class="btn btn--outline btn--sm" name="direction" value="down"
                aria-label="Xuống một vị trí cho {{ $label }}" @disabled($last)>Xuống</button>
        </form>
        <form method="POST" action="{{ route('staff.menu.visibility', $parameters) }}">
            @csrf
            <input type="hidden" name="visible" value="{{ $entry['visible'] ? '0' : '1' }}">
            <button class="btn btn--outline btn--sm" aria-label="{{ $entry['visible'] ? 'Ẩn' : 'Hiện' }} {{ $label }}">
                {{ $entry['visible'] ? 'Ẩn' : 'Hiện' }}
            </button>
        </form>
        @if($canAddChildren)
            <a class="btn btn--outline btn--sm" href="{{ route('staff.menu.create', ['group' => $entry['id']]) }}"
                aria-label="Thêm mục con cho {{ $label }}">Thêm mục con</a>
        @endif
    </div>
</article>
