self.addEventListener('push', function (event) {
    if (!event.data) {
        return;
    }

    let payload = {};
    try {
        payload = event.data.json();
    } catch (e) {
        payload = {
            title: 'Pemberitahuan SPRINT FRS',
            body: event.data.text() || 'Anda memiliki pemberitahuan baru.',
            url: '/notifikasi',
        };
    }

    const title = payload.title || 'Pemberitahuan SPRINT FRS';
    const options = {
        body: payload.body || 'Anda memiliki pemberitahuan baru dari sistem administrasi fakultas.',
        icon: payload.icon || '/images/logo.jpg',
        badge: payload.icon || '/images/logo.jpg',
        tag: payload.tag || 'sprint-frs-notif',
        data: {
            url: payload.url || '/notifikasi',
        },
    };

    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const targetRaw = (event.notification.data && event.notification.data.url) || '/notifikasi';
    let targetUrl = '/notifikasi';
    try {
        const parsed = new URL(targetRaw, self.location.origin);
        if (parsed.origin === self.location.origin) {
            targetUrl = parsed.href;
        }
    } catch (e) {
        targetUrl = self.location.origin + '/notifikasi';
    }

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (windowClients) {
            for (const client of windowClients) {
                if (client.url === targetUrl && 'focus' in client) {
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
