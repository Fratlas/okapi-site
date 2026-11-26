// Service Worker pour les notifications Web Push
const CACHE_NAME = 'fintrack-v1';
const urlsToCache = [
    '/',
    '/dashboard',
    '/icon-192x192.png',
    '/icon-512x512.png',
];

// Installation du Service Worker
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                return cache.addAll(urlsToCache);
            })
    );
    self.skipWaiting();
});

// Activation du Service Worker
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cacheName) => {
                    if (cacheName !== CACHE_NAME) {
                        return caches.delete(cacheName);
                    }
                })
            );
        })
    );
    return self.clients.claim();
});

// Écoute des événements push
self.addEventListener('push', (event) => {
    let data = {};
    
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = {
                title: 'Notification',
                body: event.data.text(),
            };
        }
    }

    const options = {
        body: data.body || 'Nouvelle notification',
        icon: data.icon || '/icon-192x192.png',
        badge: data.badge || '/icon-192x192.png',
        data: data.data || {},
        actions: data.actions || [
            {
                action: 'view',
                title: 'Voir',
            },
        ],
        requireInteraction: false,
        tag: data.tag || 'notification',
    };

    event.waitUntil(
        self.registration.showNotification(data.title || 'FinTrack', options)
    );
});

// Gestion du clic sur la notification
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    let urlToOpen = '/dashboard';

    // Si une action est définie, utiliser l'URL de l'action
    if (event.action === 'view' && event.notification.data && event.notification.data.url) {
        urlToOpen = event.notification.data.url;
    } else if (event.notification.data && event.notification.data.url) {
        urlToOpen = event.notification.data.url;
    }

    event.waitUntil(
        clients.matchAll({
            type: 'window',
            includeUncontrolled: true,
        }).then((clientList) => {
            // Si une fenêtre est déjà ouverte, la focus
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (client.url.includes(urlToOpen) && 'focus' in client) {
                    return client.focus();
                }
            }
            // Sinon, ouvrir une nouvelle fenêtre
            if (clients.openWindow) {
                return clients.openWindow(urlToOpen);
            }
        })
    );
});
