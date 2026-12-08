@if ($paginator->hasMorePages())
    <div class="infinite-scroll-sentinel" data-infinite-sentinel role="status" aria-live="polite">
        <span data-infinite-status>Gulir ke bawah untuk memuat 10 data berikutnya</span>
    </div>
@endif
