@php use App\Support\ArticleStyle; @endphp
<div class="article-toolbar" role="group" aria-label="Định dạng chữ">
    <select data-font aria-label="Phông chữ">
        <option value="">Mặc định của website</option>
        @foreach(ArticleStyle::FONTS as $font)
            <option value="{{ $font }}">{{ $font }}</option>
        @endforeach
    </select>
    <div class="article-size">
        <button type="button" data-step="-1" aria-label="Giảm cỡ chữ" title="Giảm 1 pt">−</button>
        <label>
            <input type="text" inputmode="numeric" aria-label="Cỡ chữ (pt)" data-size value="12"
                data-min="{{ ArticleStyle::MIN_SIZE }}" data-max="{{ ArticleStyle::MAX_SIZE }}" maxlength="2">
            pt
        </label>
        <button type="button" data-step="1" aria-label="Tăng cỡ chữ" title="Tăng 1 pt">+</button>
    </div>
    <div class="article-marks">
        @foreach(['bold' => ['Đậm', 'B'], 'italic' => ['Nghiêng', 'I'], 'underline' => ['Gạch chân', 'U']] as $mark => [$label, $icon])
            <button type="button" data-edit-command="{{ $mark }}" aria-label="{{ $label }}" title="{{ $label }}" aria-pressed="false">{{ $icon }}</button>
        @endforeach
    </div>
    <div class="article-colors">
        <button type="button" data-palette aria-label="Màu chữ" aria-expanded="false" aria-controls="article-palette" title="Màu chữ">
            <span>A</span> ▾
        </button>
        <div id="article-palette" role="group" aria-label="Bảng màu chữ" hidden>
            <button type="button" data-color="">Màu mặc định</button>
            @foreach(ArticleStyle::COLORS as $hex => $name)
                <button type="button" data-color="{{ $hex }}" aria-label="{{ $name }}" title="{{ $name }}" style="--swatch: {{ $hex }}"></button>
            @endforeach
        </div>
    </div>
</div>
