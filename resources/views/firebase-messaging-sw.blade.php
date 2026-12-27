importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/10.12.2/firebase-messaging-compat.js');

firebase.initializeApp({!! $configJson !!});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
    const notification = payload.notification || {};
    self.registration.showNotification(notification.title || 'Notifikasi Bismillah Nikah', {
        body: notification.body || '',
        icon: '/favicon-512x512.png',
        badge: '/icons/notification-badge.png',
        data: payload.data || {},
    });
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.click_action) || '/dashboard';
    event.waitUntil(clients.openWindow(targetUrl));
});
