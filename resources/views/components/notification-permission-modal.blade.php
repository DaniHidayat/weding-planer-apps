<dialog id="notification-permission-dialog" class="app-dialog notification-permission-dialog" aria-labelledby="notification-permission-title" aria-describedby="notification-permission-copy">
    <div class="notification-permission-card">
        <button type="button" class="icon-button dialog-close notification-permission-close" data-notification-permission-close aria-label="Tutup">×</button>
        <div class="notification-permission-mark" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path>
                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
            </svg>
        </div>
        <p class="dialog-eyebrow">NOTIFIKASI</p>
        <h2 id="notification-permission-title" class="dialog-title">Aktifkan notifikasi?</h2>
        <p id="notification-permission-copy" class="dialog-desc">Agar tidak melewatkan pengingat timeline dan info penting persiapan pernikahan, izinkan notifikasi di perangkat ini.</p>
        <p class="notification-permission-status" data-notification-permission-status role="status" aria-live="polite" hidden></p>
        <div class="notification-permission-actions">
            <button type="button" class="button button-primary" data-notification-permission-enable>Aktifkan notifikasi</button>
            <button type="button" class="button button-quiet" data-notification-permission-later>Nanti saja</button>
        </div>
        <p class="notification-permission-note">Kamu bisa mengubah izin ini kapan saja di pengaturan browser.</p>
    </div>
</dialog>
