<fieldset>
    <legend>Quy cách</legend>
    @if(isset($variant['id']))
        <input type="hidden" name="{{ $prefix }}[id]" value="{{ $variant['id'] }}">
    @endif
    <label>Tên <input name="{{ $prefix }}[label]" maxlength="160" required value="{{ $variant['label'] ?? '' }}"></label>
    <label>Mã <input name="{{ $prefix }}[code]" maxlength="64" value="{{ $variant['code'] ?? '' }}"></label>
    <label>Đơn vị <input name="{{ $prefix }}[unit]" maxlength="40" value="{{ $variant['unit'] ?? '' }}"></label>
    <label>Thứ tự <input name="{{ $prefix }}[sort_order]" type="number" min="0" value="{{ $variant['sort_order'] ?? 0 }}"></label>
    <input type="hidden" name="{{ $prefix }}[is_active]" value="0">
    <label><input type="checkbox" name="{{ $prefix }}[is_active]" value="1" @checked($variant['is_active'] ?? true)> Hiển thị</label>
    @foreach($variant['specs'] ?? [] as $index => $spec)
        @include('backend.staff.products.spec', ['prefix' => $prefix.'[specs]['.$index.']', 'spec' => $spec])
    @endforeach
    <button type="button" data-spec-prefix="{{ $prefix }}[specs]">Thêm thông số</button>
</fieldset>
