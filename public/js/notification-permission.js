(function () {
    let shownInThisPageLoad = false;

    function isSupported() {
        return 'Notification' in window && 'serviceWorker' in navigator;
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

        function maybeShow() {
            if (shownInThisPageLoad || !isSupported() || !window.__BN_FIREBASE__ || dialog.open) {
                return;
            }
            if (Notification.permission !== 'default') {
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
                showStatus(result.message);
                window.setTimeout(closeDialog, 700);
                return;
            }

            enableButton.disabled = false;
            laterButton.disabled = false;

            if ('Notification' in window && Notification.permission === 'denied') {
                enableButton.hidden = true;
                laterButton.textContent = 'Tutup';
                showStatus('Izin notifikasi diblokir browser. Aktifkan dari pengaturan situs di browser, lalu muat ulang halaman.');
                return;
            }

            showStatus(result.message);
        });

        laterButton.addEventListener('click', closeDialog);
        closeButton?.addEventListener('click', closeDialog);

        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                closeDialog();
            }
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
