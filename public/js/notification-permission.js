(function () {
    const DISMISS_KEY = 'bn-notification-prompt-dismissed-at';
    const DISMISS_COOLDOWN_MS = 7 * 24 * 60 * 60 * 1000;
    let shownInThisPageLoad = false;
    let autoRegistered = false;
    let registering = false;

    function isSupported() {
        return 'Notification' in window && 'serviceWorker' in navigator;
    }

    function dismissedRecently() {
        try {
            const raw = window.localStorage.getItem(DISMISS_KEY);
            if (!raw) {
                return false;
            }
            const at = Number(raw);

            return Number.isFinite(at) && (Date.now() - at) < DISMISS_COOLDOWN_MS;
        } catch (error) {
            return false;
        }
    }

    function rememberDismissal() {
        try {
            window.localStorage.setItem(DISMISS_KEY, String(Date.now()));
        } catch (error) {
            // Storage may be unavailable; the dialog still closes for this page load.
        }
    }

    function clearDismissal() {
        try {
            window.localStorage.removeItem(DISMISS_KEY);
        } catch (error) {
            // Ignore storage failures.
        }
    }

    // Customer lama yang sudah memberi izin browser sebelumnya tetap didaftarkan
    // token push-nya tanpa perlu menampilkan dialog izin lagi.
    async function registerIfGranted() {
        if (autoRegistered || registering || !isSupported() || !window.__BN_FIREBASE__ || !window.BnPush) {
            return;
        }
        if (Notification.permission !== 'granted') {
            return;
        }

        registering = true;
        try {
            const result = await window.BnPush.enable();
            if (result && result.ok) {
                autoRegistered = true;
                clearDismissal();
            }
        } catch (error) {
            // Coba lagi pada pemuatan halaman berikutnya.
        } finally {
            registering = false;
        }
    }

    function boot() {
        const dialog = document.getElementById('notification-permission-dialog');
        if (!(dialog instanceof HTMLDialogElement) || dialog.dataset.notificationPermissionInitialized === '1') {
            return;
        }
        dialog.dataset.notificationPermissionInitialized = '1';

        const enableButton = dialog.querySelector('[data-notification-permission-enable]');
        const laterButton = dialog.querySelector('[data-notification-permission-later]');
        const closeButton = dialog.querySelector('[data-notification-permission-close]');
        const status = dialog.querySelector('[data-notification-permission-status]');

        if (!enableButton || !laterButton || !status) {
            return;
        }

        function showStatus(message) {
            status.textContent = message;
            status.hidden = !message;
        }

        function closeDialog() {
            if (dialog.open) {
                dialog.close();
            }
        }

        function dismissDialog() {
            rememberDismissal();
            closeDialog();
        }

        function maybeShow() {
            if (!isSupported() || !window.__BN_FIREBASE__) {
                return;
            }

            if (Notification.permission === 'granted') {
                void registerIfGranted();
                return;
            }

            if (shownInThisPageLoad || Notification.permission !== 'default' || dialog.open || dismissedRecently()) {
                return;
            }

            shownInThisPageLoad = true;
            dialog.showModal();
        }

        enableButton.addEventListener('click', async () => {
            if (!window.BnPush) {
                showStatus('Skrip push belum dimuat.');
                return;
            }

            enableButton.disabled = true;
            laterButton.disabled = true;
            showStatus('Meminta izin notifikasi...');

            const result = await window.BnPush.enable();

            if (result.ok) {
                clearDismissal();
                showStatus(result.message);
                window.setTimeout(closeDialog, 700);
                return;
            }

            enableButton.disabled = false;
            laterButton.disabled = false;

            if ('Notification' in window && Notification.permission === 'denied') {
                enableButton.hidden = true;
                laterButton.textContent = 'Tutup';
                rememberDismissal();
                showStatus('Izin notifikasi diblokir browser. Aktifkan dari pengaturan situs di browser, lalu muat ulang halaman.');
                return;
            }

            showStatus(result.message);
        });

        laterButton.addEventListener('click', dismissDialog);
        closeButton?.addEventListener('click', dismissDialog);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dismissDialog();
            }
        });
        dialog.addEventListener('cancel', () => {
            rememberDismissal();
        });

        window.addEventListener('bn-firebase-config', maybeShow);
        window.addEventListener('pageshow', maybeShow);
        maybeShow();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
