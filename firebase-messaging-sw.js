self.addEventListener('push', function (event) {
    const notfi = event.data.json();
    event.waitUntil(
        self.registration.showNotification(
            notfi.title, {
            body: notfi.body,
            icon: notfi.icon,
            data: {
                url: notfi.click_action
            }
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(
        clients.openWindow(event.notification.data.url)
    );
});