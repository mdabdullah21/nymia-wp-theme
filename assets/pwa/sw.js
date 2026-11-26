/**
 * Nymia Messages Service Worker
 * Handles background notifications and notification click actions.
 */

self.addEventListener('install', (event) => {
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(self.clients.claim());
});

// Handle incoming Web Push notifications (if Web Push service is configured)
self.addEventListener('push', (event) => {
    let data = {
        title: 'Nymia',
        body: 'You have a new message',
        icon: '/wp-content/themes/nymia-wp-theme/assets/pwa/icon-192.png',
        badge: '/wp-content/themes/nymia-wp-theme/assets/pwa/icon-192.png',
        url: '/messages/'
    };

    if (event.data) {
        try {
            const payload = event.data.json();
            data = Object.assign(data, payload);
        } catch (e) {
            data.body = event.data.text();
        }
    }

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: data.icon,
            badge: data.badge,
            data: { url: data.url }
        })
    );
});

// Handle notification click: focus or open the messages window
self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const targetUrl = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/messages/';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            for (const client of clientList) {
                if (client.url.includes('/messages') && 'focus' in client) {
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});

// Receive background notification requests from active pages
self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SHOW_NOTIFICATION') {
        const { title, body, icon, url } = event.data;
        self.registration.showNotification(title || 'New Message', {
            body: body || '',
            icon: icon || '/wp-content/themes/nymia-wp-theme/assets/pwa/icon-192.png',
            badge: '/wp-content/themes/nymia-wp-theme/assets/pwa/icon-192.png',
            data: { url: url || '/messages/' }
        });
    }
});
