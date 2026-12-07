@php
    $field = $section->field();
    $previous = old($field, $saved);
    $previous = is_array($previous) ? $previous : $saved;
@endphp
<form id="noi-bat-{{ $section->value }}" class="editor-form admin-home-featured" method="POST"
    action="{{ route('staff.website.home.featured', $section->value) }}" aria-labelledby="{{ $headingId }}" data-home-featured>
    @csrf
    @if(session('homepage_featured_saved') === $section->value)
        <p class="alert alert--success" role="status">Đã lưu thứ tự nổi bật.</p>
    @endif
    @if($section === \App\Support\HomeFeaturedSection::Projects)
        <p class="form-hint">Mỗi lĩnh vực dùng dự án phù hợp được ưu tiên cao nhất. Nếu chưa chọn, hệ thống dùng dự án công bố mới nhất của lĩnh vực.</p>
    @else
        <p class="form-hint">Mục đã chọn xuất hiện trước theo thứ tự. Vị trí còn trống được điền tự động từ nội dung công khai.</p>
    @endif
    @if($hasUnavailable)
        <p class="form-hint">Mục đã ẩn hoặc đã xóa được thay tự động trên trang chủ. Bạn có thể bỏ mục đó khỏi danh sách đã lưu.</p>
    @elseif($items === [])
        <p class="form-hint">Chưa có nội dung công khai để chọn.</p>
    @endif
    @error($field)<p class="form-error">{{ $message }}</p>@enderror
    <div class="admin-home-featured__slots">
        @for($index = 0; $index < $limit; $index++)
            @php
                $input = $field.'-'.$index;
                $error = $field.'.'.$index;
                $selected = is_scalar($previous[$index] ?? null) ? (string) $previous[$index] : '';
            @endphp
            <div class="admin-home-featured__slot">
                <label class="form-label" for="{{ $input }}">Ưu tiên {{ $index + 1 }}</label>
                <select class="form-select" id="{{ $input }}" name="{{ $field }}[]" data-home-featured-slot
                    @error($error) aria-invalid="true" aria-describedby="{{ $input }}-error" @enderror>
                    <option value="">Tự động</option>
                    @foreach($items as $id => $label)
                        <option value="{{ $id }}" @selected($selected === (string) $id)>{{ $label }}</option>
                    @endforeach
                </select>
                @error($error)<p class="form-error" id="{{ $input }}-error">{{ $message }}</p>@enderror
                @if($index > 0)
                    <button class="btn btn--outline btn--sm" type="button" data-home-featured-up="{{ $index }}"
                        aria-label="Đưa ưu tiên {{ $index + 1 }} lên một vị trí" hidden>Đưa lên</button>
                @endif
            </div>
        @endfor
    </div>
    <div><button class="btn btn--gold">Lưu thứ tự nổi bật</button></div>
</form>
