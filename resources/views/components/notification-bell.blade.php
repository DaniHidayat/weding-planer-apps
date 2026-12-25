<div class="notification-center" data-notification-center>
    <button type="button" class="icon-button notification-button" data-notification-toggle aria-label="Notifikasi" aria-expanded="false" title="Notifikasi">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
        </svg>
        <span class="notification-badge" data-notification-badge hidden>0</span>
    </button>
    <div class="notification-panel" data-notification-panel hidden>
        <div class="notification-panel-head">
            <strong>Notifikasi</strong>
            <button type="button" data-notification-read-all>Tandai semua dibaca</button>
        </div>
        <div class="notification-list" data-notification-list>
            <p class="notification-empty">Memuat notifikasi...</p>
        </div>
        <div class="notification-panel-foot">
            <button type="button" class="button button-quiet button-small" data-notification-enable-push hidden>Aktifkan notifikasi browser</button>
            <small data-notification-push-status></small>
        </div>
    </div>
</div>
