<form id="header-search" class="site-header__search" role="search" aria-label="Tìm kiếm trong đầu trang"
    action="{{ route('website.search') }}" method="get" hidden>
    <label class="sr-only" for="header-search-query">Tìm kiếm trên website</label>
    <input id="header-search-query" name="q" type="search" class="form-input" placeholder="Tìm kiếm trên website"
        value="{{ $searchTerm ?? '' }}" maxlength="120" required>
    <button type="submit" class="btn btn--gold">Tìm kiếm</button>
</form>
