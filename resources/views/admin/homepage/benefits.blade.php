<form id="sua-loi-ich" class="editor-form admin-home-editor" method="POST" enctype="multipart/form-data"
    action="{{ route('staff.website.home.benefits') }}" aria-labelledby="{{ $headingId }}" data-benefit-form>
    @csrf
    @if(session('homepage_saved') === 'loi-ich')
        <p class="alert alert--success admin-home-editor__save" role="status">Đã lưu ba lợi ích.</p>
    @endif
    @error('homepage')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('benefit_order')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('benefit_order.*')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    @error('benefits')<p class="form-error admin-home-editor__save">{{ $message }}</p>@enderror
    <div class="admin-home-editor__save settings-form__grid">
        @foreach($copy['loi-ich'] as $field => $setting)
            @include('admin.settings-field', [
                'field' => $field, 'type' => $field === 'benefits_intro' ? 'textarea' : 'text',
                'label' => $setting['label'], 'value' => $setting['value'], 'max' => $setting['max'],
            ])
        @endforeach
    </div>
    <p class="form-hint admin-home-editor__save">Bấm Lên hoặc Xuống, sau đó lưu để cập nhật thứ tự trên Trang chủ.</p>

    @php
        $order = collect(old('benefit_order'))->filter(fn ($slot) => is_string($slot) && isset($benefits[$slot]))
            ->merge(array_keys($benefits))->unique()->values();
    @endphp
    <div class="admin-banner-slides admin-home-editor__save" data-benefit-cards>
        @foreach($order as $slot)
            @php($card = $benefits[$slot])
            <fieldset class="form-fieldset admin-home-editor__fields" data-benefit-card="{{ $slot }}">
                <legend class="form-legend">Thẻ <span data-benefit-position>{{ $loop->iteration }}</span> · {{ $card['title'] }}</legend>
                <input type="hidden" name="benefit_order[]" value="{{ $slot }}">
                <div class="row-wrap admin-banner-slides__actions" data-benefit-controls hidden>
                    <button type="button" class="btn btn--outline" data-benefit-move="up"
                        aria-label="Đưa thẻ {{ $card['title'] }} lên">Lên</button>
                    <button type="button" class="btn btn--outline" data-benefit-move="down"
                        aria-label="Đưa thẻ {{ $card['title'] }} xuống">Xuống</button>
                </div>
                <div class="settings-form__grid">
                    @include('admin.settings-field', [
                        'field' => 'benefits.'.$slot.'.title', 'inputName' => 'benefits['.$slot.'][title]',
                        'label' => 'Tiêu đề thẻ', 'value' => $card['title'], 'max' => 100, 'required' => true,
                    ])
                    @include('admin.settings-field', [
                        'field' => 'benefits.'.$slot.'.description', 'inputName' => 'benefits['.$slot.'][description]',
                        'label' => 'Mô tả thẻ', 'value' => $card['description'], 'type' => 'textarea', 'max' => 500, 'required' => true,
                    ])
                </div>
                <div class="admin-home-editor__image">
                    <img src="{{ $card['image'] }}" alt="{{ $card['alt'] }}" width="120" height="76" loading="lazy">
                    <span>{{ $card['uploaded'] ? 'Ảnh đang dùng' : ($card['illustrative'] ? 'Ảnh minh họa mặc định trên local' : 'Logo mặc định') }}</span>
                </div>
                @include('admin.homepage.upload', [
                    'field' => 'benefits['.$slot.'][image]', 'inputId' => 'benefit-image-'.$slot,
                    'errorKey' => 'benefits.'.$slot.'.image', 'label' => 'Thay ảnh của thẻ',
                ])
                @if($card['uploaded'])
                    <label class="editor-check">
                        <input type="checkbox" name="benefits[{{ $slot }}][reset_image]" value="1" @checked(old('benefits.'.$slot.'.reset_image'))>
                        Dùng lại ảnh mặc định
                    </label>
                @endif
                @include('admin.settings-field', [
                    'field' => 'benefits.'.$slot.'.alt', 'inputName' => 'benefits['.$slot.'][alt]',
                    'label' => 'Mô tả ảnh', 'value' => $card['alt'], 'max' => 255,
                ])
            </fieldset>
        @endforeach
    </div>
    <p class="sr-only" role="status" data-benefit-announcement></p>
    <div class="admin-home-editor__save"><button class="btn btn--gold">Lưu ba lợi ích</button></div>
</form>
