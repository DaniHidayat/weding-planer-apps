(function () {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function requestJson(url, options) {
        return fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...(options && options.body ? { 'Content-Type': 'application/json' } : {}),
                ...(options && options.method && options.method !== 'GET' ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                ...(options && options.headers ? options.headers : {}),
            },
        }).then((response) => {
            if (!response.ok) {
                throw new Error('Request failed');
            }
            return response.json();
        });
    }

    function initCenter(center) {
        if (center.dataset.notificationInitialized === '1') {
            return;
        }
        center.dataset.notificationInitialized = '1';

        const toggle = center.querySelector('[data-notification-toggle]');
        const panel = center.querySelector('[data-notification-panel]');
        const badge = center.querySelector('[data-notification-badge]');
        const list = center.querySelector('[data-notification-list]');
        const readAll = center.querySelector('[data-notification-read-all]');
        const enablePush = center.querySelector('[data-notification-enable-push]');
        const pushStatus = center.querySelector('[data-notification-push-status]');

        let state = { notifications: [], unread_count: 0, firebase: null };

        function render() {
            const count = Number(state.unread_count || 0);
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = count === 0;

            enablePush.hidden = !state.firebase;

            list.innerHTML = '';
            if (!state.notifications.length) {
                const empty = document.createElement('p');
                empty.className = 'notification-empty';
                empty.textContent = 'Belum ada notifikasi.';
                list.appendChild(empty);
                return;
            }

            state.notifications.forEach((notification) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.className = 'notification-item' + (notification.read ? '' : ' is-unread');
                item.addEventListener('click', () => markRead(notification));

                const title = document.createElement('strong');
                title.textContent = notification.title;
                item.appendChild(title);

                const body = document.createElement('p');
                body.textContent = notification.body;
                item.appendChild(body);

                const time = document.createElement('small');
                time.textContent = notification.created_at_label;
                item.appendChild(time);

                list.appendChild(item);
            });
        }

        function load() {
            return requestJson('/notifications').then((data) => {
                state = data;
                if (data.firebase) {
                    window.__BN_FIREBASE__ = data.firebase;
                }
                render();
            }).catch(() => {
                list.innerHTML = '';
                const error = document.createElement('p');
                error.className = 'notification-empty';
                error.textContent = 'Gagal memuat notifikasi.';
                list.appendChild(error);
            });
        }

        function markRead(notification) {
            if (!notification.read) {
                notification.read = true;
                state.unread_count = Math.max(0, Number(state.unread_count || 0) - 1);
                render();
                requestJson('/notifications/' + notification.id + '/read', { method: 'POST' }).catch(() => {});
            }
        }

        toggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = panel.hidden;
            panel.hidden = !willOpen;
            toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                load();
            }
        });

        readAll.addEventListener('click', () => {
            if (Number(state.unread_count || 0) === 0) {
                return;
            }
            state.notifications = state.notifications.map((item) => ({ ...item, read: true }));
            state.unread_count = 0;
            render();
            requestJson('/notifications/read-all', { method: 'POST' }).catch(() => {});
        });

        enablePush.addEventListener('click', async () => {
            if (!window.BnPush) {
                pushStatus.textContent = 'Skrip push belum dimuat.';
                return;
            }
            enablePush.disabled = true;
            pushStatus.textContent = 'Meminta izin notifikasi...';
            const result = await window.BnPush.enable();
            pushStatus.textContent = result.message;
            enablePush.disabled = result.ok;
            if (result.ok) {
                enablePush.hidden = true;
            }
        });

        document.addEventListener('click', (event) => {
            if (!center.contains(event.target)) {
                panel.hidden = true;
                toggle.setAttribute('aria-expanded', 'false');
            }
        });

        window.addEventListener('bn-notification-received', load);

        load();
        window.setInterval(() => {
            if (!document.hidden) {
                load();
            }
        }, 60000);
    }

    function boot() {
        document.querySelectorAll('[data-notification-center]').forEach(initCenter);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
