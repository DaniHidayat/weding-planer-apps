(function () {
    let appInstance = null;
    let messagingInstance = null;
    let enablingPromise = null;

    function enableInternal() {
        const config = window.__BN_FIREBASE__;
        if (!config) {
            return Promise.resolve({ ok: false, message: 'Konfigurasi Firebase web belum diisi admin.' });
        }
        if (!('serviceWorker' in navigator) || !('Notification' in window)) {
            return Promise.resolve({ ok: false, message: 'Browser ini tidak mendukung push notification.' });
        }

        return (async () => {
            try {
                const permission = Notification.permission === 'granted'
                    ? 'granted'
                    : await Notification.requestPermission();
                if (permission !== 'granted') {
                    return { ok: false, message: 'Izin notifikasi ditolak.' };
                }

                const base = 'https://www.gstatic.com/firebasejs/10.12.2/';
                const appModule = await import(base + 'firebase-app.js');
                const messagingModule = await import(base + 'firebase-messaging.js');

                if (!appInstance) {
                    appInstance = appModule.initializeApp(config);
                }
                const registration = await navigator.serviceWorker.register('/firebase-messaging-sw.js');
                if (!messagingInstance) {
                    messagingInstance = messagingModule.getMessaging(appInstance);
                    messagingModule.onMessage(messagingInstance, (payload) => {
                        window.dispatchEvent(new CustomEvent('bn-notification-received', { detail: payload }));
                    });
                }

                const token = await messagingModule.getToken(messagingInstance, {
                    vapidKey: config.vapidKey,
                    serviceWorkerRegistration: registration,
                });

                if (!token) {
                    return { ok: false, message: 'Gagal mendapatkan token Firebase.' };
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const response = await fetch('/notifications/firebase-token', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({
                        token,
                        device_label: (navigator.userAgent || '').slice(0, 255),
                    }),
                });

                if (!response.ok) {
                    return { ok: false, message: 'Gagal menyimpan token perangkat ke server.' };
                }

                return { ok: true, message: 'Notifikasi browser aktif di perangkat ini.' };
            } catch (error) {
                return { ok: false, message: 'Gagal mengaktifkan push: ' + (error && error.message ? error.message : error) };
            }
        })();
    }

    window.BnPush = {
        enable() {
            if (!enablingPromise) {
                enablingPromise = enableInternal().finally(() => {
                    enablingPromise = null;
                });
            }

            return enablingPromise;
        },
    };
})();
