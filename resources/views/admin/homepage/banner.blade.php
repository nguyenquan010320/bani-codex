<form id="sua-banner" class="editor-form admin-home-editor" method="POST" enctype="multipart/form-data"
    action="{{ route('staff.website.home.banner') }}" aria-labelledby="{{ $headingId }}" data-banner-form>
    @csrf
    @if(session('homepage_saved') === 'banner')
        <p class="alert alert--success admin-home-editor__save" role="status">Đã lưu banner.</p>
    @endif
    @error('homepage')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('slide_order')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('slide_order.*')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('slides')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror

    <div class="admin-home-editor__fields admin-home-editor__save">
        @include('admin.settings-field', [
            'field' => 'banner_title', 'label' => 'Tiêu đề trang chủ cho trình đọc màn hình', 'max' => 120,
            'value' => $homeSettings->banner_title ?? \App\Models\HomePageSetting::BANNER_TITLE,
        ])
        <p class="form-hint">Dùng ảnh tỷ lệ 3,2:1 cho desktop và 16:9 cho mobile để tránh cắt nội dung. Dùng Lên hoặc Xuống, rồi bấm Lưu banner.</p>
    </div>

    @php
        $order = collect(old('slide_order'))->filter(fn ($slot) => is_string($slot) && isset($bannerSlides[$slot]))
            ->merge(array_keys($bannerSlides))->unique()->values();
    @endphp
    <div class="admin-banner-slides admin-home-editor__save" data-banner-slides>
        @foreach($order as $slot)
            @php($slide = $bannerSlides[$slot])
            <fieldset class="form-fieldset admin-home-editor__fields" data-banner-slide="{{ $slot }}">
                <legend class="form-legend">Slide <span data-banner-position>{{ $loop->iteration }}</span> · {{ $slide['label'] }}</legend>
                <input type="hidden" name="slide_order[]" value="{{ $slot }}">
                <div class="row-wrap admin-banner-slides__actions" data-banner-controls hidden>
                    <button type="button" class="btn btn--outline" data-banner-move="up"
                        aria-label="Đưa slide {{ $slide['label'] }} lên">Lên</button>
                    <button type="button" class="btn btn--outline" data-banner-move="down"
                        aria-label="Đưa slide {{ $slide['label'] }} xuống">Xuống</button>
                </div>
                <div class="admin-banner-slides__media">
                    @foreach(\App\Support\HomeBanner::DEVICES as $device => $label)
                        @include('admin.homepage.banner-image', ['variant' => $slide[$device]])
                    @endforeach
                </div>
                @php($altId = 'banner-'.$slot.'-alt')
                <div>
                    <label class="form-label" for="{{ $altId }}">Mô tả ảnh slide {{ $slide['label'] }}</label>
                    <input class="form-input" id="{{ $altId }}" name="slides[{{ $slot }}][alt]" maxlength="255"
                        value="{{ old('slides.'.$slot.'.alt', $slide['customAlt']) }}" placeholder="{{ \App\Support\HomeBanner::defaultAlt($slot) }}"
                        @error('slides.'.$slot.'.alt') aria-invalid="true" aria-describedby="{{ $altId }}-error" @enderror>
                    @error('slides.'.$slot.'.alt')<p class="form-error" id="{{ $altId }}-error">{{ $message }}</p>@enderror
                </div>
            </fieldset>
        @endforeach
    </div>
    <p class="sr-only" role="status" data-banner-announcement></p>
    <div class="admin-home-editor__save"><button class="btn btn--gold">Lưu banner</button></div>
</form>
