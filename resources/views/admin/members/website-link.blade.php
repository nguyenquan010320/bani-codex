<div class="admin-members-website">
    @unless($membersPublic)
        <p>Đang ẩn trên website công khai.
            @if(\App\Support\PublicReview::enabled()) Bản local hiển thị bố cục minh họa. @endif
        </p>
    @endunless
    <a href="{{ rtrim(route('home'), '/') }}/#cong-ty-thanh-vien" target="_blank" rel="noopener">Xem mục {{ $directory->label() }} trên trang chủ</a>
</div>
