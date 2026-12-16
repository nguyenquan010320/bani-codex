<div class="admin-home-block__body">
    @isset($block['pending'])<p class="form-hint">{{ $block['pending'] }}</p>@endisset
    <div class="admin-home-block__actions">
        @foreach($block['links'] as $label => $url)
            <a href="{{ $url }}">Chỉnh sửa {{ $label }}</a>
        @endforeach
        @if($block['links'] === [] && !isset($block['form']) && !isset($block['copyKey']))
            <span>Quản trị viên cập nhật mục này.</span>
        @endif
        @if(isset($block['directory']))
            @if($settings)
                @include('admin.members.website-link', ['directory' => $block['directory'], 'membersPublic' => $directoryVisibility[$block['directory']->value]])
            @else
                <a href="{{ rtrim(route('home'), '/') }}/#cong-ty-thanh-vien" target="_blank" rel="noopener">Xem trên website</a>
            @endif
        @else
            <a href="{{ $block['publicUrl'] ?? rtrim(route('home'), '/').'/#'.$block['anchor'] }}" target="_blank" rel="noopener"
                aria-label="Xem trên website: {{ $block['title'] }} (mở tab mới)">Xem trên website</a>
        @endif
        @isset($block['homeAnchor'])
            <a href="{{ rtrim(route('home'), '/') }}/#{{ $block['homeAnchor'] }}" target="_blank" rel="noopener">Xem khối trên trang chủ</a>
        @endisset
    </div>
    @if(($block['form'] ?? null) === 'banner' && $bannerSlides === [])
        <p>Cần cập nhật cơ sở dữ liệu để lưu ảnh và thứ tự của ba slide.</p>
    @elseif(($block['form'] ?? null) === 'benefits' && ($benefits === [] || $copy === []))
        <p>Cần cập nhật cơ sở dữ liệu để chỉnh ba thẻ lợi ích.</p>
    @elseif(($block['form'] ?? null) === 'testimonials' && ($testimonials === null || $copy === []))
        <p>Cần cập nhật cơ sở dữ liệu để quản lý phản hồi.</p>
    @elseif($homeSettings && isset($block['form']))
        @include('admin.homepage.'.$block['form'], ['clearedFields' => [], 'headingId' => $headingId])
    @endif
    @isset($block['featuredKey'])
        @if(isset($featured[$block['featuredKey']]))
            <h3 class="admin-home-block__subheading">Chọn mục hiển thị</h3>
            @include('admin.homepage.featured', $featured[$block['featuredKey']] + ['headingId' => $headingId])
        @else
            <p>Cần cập nhật cơ sở dữ liệu để lưu thứ tự. Trang chủ đang chọn mục tự động.</p>
        @endif
    @endisset
    @if(isset($block['copyKey'], $copy[$block['copyKey']]))
        <h3 class="admin-home-block__subheading">Tiêu đề và nhãn hiển thị</h3>
        @include('admin.homepage.copy', ['blockKey' => $block['copyKey'], 'blockTitle' => $block['title'], 'fields' => $copy[$block['copyKey']]])
    @endif
</div>
