<p>
    <label>Tên thông số <input name="{{ $prefix }}[label]" maxlength="120" required value="{{ $spec['label'] ?? '' }}"></label>
    <label>Giá trị <input name="{{ $prefix }}[value]" maxlength="180" required value="{{ $spec['value'] ?? '' }}"></label>
    <label>Đơn vị <input name="{{ $prefix }}[unit]" maxlength="40" value="{{ $spec['unit'] ?? '' }}"></label>
</p>
