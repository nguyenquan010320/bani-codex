<div id="sua-khach-hang" class="admin-home-editor__save admin-banner-slides">
    @include('admin.homepage.copy', [
        'blockKey' => 'khach-hang', 'blockTitle' => 'Khách hàng nói về chúng tôi',
        'fields' => $copy['khach-hang'], 'formId' => 'sua-tieu-de-khach-hang',
    ])

    @php
        $feedbackStatus = match (session('homepage_saved')) {
            'testimonial-saved' => 'Đã lưu phản hồi.',
            'testimonial-published' => 'Đã công bố phản hồi.',
            'testimonial-hidden' => 'Đã ẩn phản hồi.',
            'testimonial-order' => 'Đã lưu thứ tự phản hồi.',
            default => null,
        };
    @endphp
    @if($feedbackStatus)
        <p class="alert alert--success" role="status">{{ $feedbackStatus }}</p>
    @endif
    @error('homepage')<p class="form-error">{{ $message }}</p>@enderror
    <p class="form-hint">Phản hồi mới được lưu ở trạng thái ẩn. Bấm Công bố khi nội dung đã được duyệt.</p>
    @if($testimonials->isEmpty())
        <p class="empty-state">Chưa có phản hồi được quản lý trong mục này.</p>
    @endif

    @foreach($testimonials as $testimonial)
        <article class="card admin-testimonial-entry" aria-labelledby="feedback-title-{{ $testimonial->id }}">
            <div class="admin-page-head">
                <div>
                    <h3 id="feedback-title-{{ $testimonial->id }}">{{ $testimonial->name }}</h3>
                    <p>{{ $testimonial->is_published ? 'Đã công bố' : 'Đang ẩn' }}</p>
                </div>
                <div class="row-wrap">
                    <form method="POST" class="row-wrap" action="{{ route('staff.website.home.testimonial.reorder', $testimonial) }}">
                        @csrf
                        <button class="btn btn--outline btn--sm" name="direction" value="up"
                            aria-label="Đưa phản hồi của {{ $testimonial->name }} lên" @disabled($loop->first)>Lên</button>
                        <button class="btn btn--outline btn--sm" name="direction" value="down"
                            aria-label="Đưa phản hồi của {{ $testimonial->name }} xuống" @disabled($loop->last)>Xuống</button>
                    </form>
                    <form method="POST" action="{{ route('staff.website.home.testimonial.visibility', $testimonial) }}">
                        @csrf
                        <input type="hidden" name="is_published" value="{{ $testimonial->is_published ? 0 : 1 }}">
                        <button class="btn btn--outline btn--sm">{{ $testimonial->is_published ? 'Ẩn' : 'Công bố' }}</button>
                    </form>
                </div>
            </div>
            @include('admin.homepage.testimonial-form', ['entry' => $testimonial])
        </article>
    @endforeach

    @include('admin.homepage.testimonial-form', ['entry' => null])
</div>
