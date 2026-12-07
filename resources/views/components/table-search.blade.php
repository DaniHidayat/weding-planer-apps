<label class="data-table-search">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="10.8" cy="10.8" r="6.8"></circle>
        <path d="m16 16 4.5 4.5"></path>
    </svg>
    <input
        id="{{ $inputId ?? $target.'-search' }}"
        type="search"
        placeholder="Cari..."
        autocomplete="off"
        aria-label="{{ $ariaLabel ?? 'Cari dalam tabel' }}"
        aria-controls="{{ $target }}"
        data-table-search
        data-table-search-target="{{ $target }}"
    >
</label>
