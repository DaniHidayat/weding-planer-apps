@props([
    'colspan',
    'title' => 'Data tidak ada',
    'description' => 'Belum ada data untuk ditampilkan.',
    'hasRows' => false,
    'cellClass' => '',
])
<tr data-table-empty-state data-default-title="{{ $title }}" data-default-description="{{ $description }}" @if ($hasRows) hidden @endif>
    <td class="table-empty-cell {{ $cellClass }}" colspan="{{ $colspan }}">
        <div class="empty-state table-empty-state" role="status" aria-live="polite">
            <svg class="table-empty-state-icon" viewBox="12 8 74 78" fill="none" aria-hidden="true">
                <path d="M24 10h32l14 14v36a9 9 0 0 1-9 9H24a9 9 0 0 1-9-9V19a9 9 0 0 1 9-9Z" fill="#fff" stroke="#4b6654" stroke-width="4" stroke-linejoin="round"/>
                <path d="M56 11v14h14M27 29h19M27 39h19M27 49h13" stroke="#718b78" stroke-width="3.5" stroke-linecap="round"/>
                <circle cx="61" cy="57" r="16" fill="#edf2eb" stroke="#4b6654" stroke-width="4"/>
                <path d="m72 69 12 12" stroke="#4b6654" stroke-width="6" stroke-linecap="round"/>
                <path d="m56 52 10 10m0-10L56 62" stroke="#bc7c77" stroke-width="4" stroke-linecap="round"/>
            </svg>
            <strong data-table-empty-title>{{ $title }}</strong>
            <p data-table-empty-description>{{ $description }}</p>
            {{ $slot }}
        </div>
    </td>
</tr>
