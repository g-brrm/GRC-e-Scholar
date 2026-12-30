const CACHE_VERSION = 'grc-scholar-pwa-v1';
const PUBLIC_CACHE = `${CACHE_VERSION}-public`;
const PUBLIC_ASSETS = [
    '/offline.html',
    '/logo/attendance_logo.png',
    '/images/pwa/icon-192.png',
    '/images/pwa/icon-512.png',
    '/images/pwa/icon-maskable-512.png',
    '/images/pwa/apple-touch-icon-180.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(PUBLIC_CACHE).then((cache) => cache.addAll(PUBLIC_ASSETS)));
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys
            .filter((key) => key.startsWith('grc-scholar-pwa-') && key !== PUBLIC_CACHE)
            .map((key) => caches.delete(key)));
        await self.clients.claim();
    })());
});

function isPublicStaticAsset(url) {
    return url.origin === self.location.origin && (
        url.pathname.startsWith('/build/assets/') ||
        url.pathname === '/js/pwa.js' ||
        url.pathname === '/logo/attendance_logo.png' ||
        url.pathname.startsWith('/images/pwa/') ||
        url.pathname === '/offline.html'
    );
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;

    const url = new URL(request.url);
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match('/offline.html')));
        return;
    }

    if (!isPublicStaticAsset(url)) return;

    event.respondWith((async () => {
        const cache = await caches.open(PUBLIC_CACHE);
        const cached = await cache.match(request);
        if (cached) return cached;

        const response = await fetch(request);
        if (response.ok) await cache.put(request, response.clone());
        return response;
    })());
});

self.addEventListener('push', (event) => {
    event.waitUntil((async () => {
        let payload = {};
        try {
            payload = event.data ? event.data.json() : {};
        } catch (_) {
            payload = {};
        }

        const data = payload.data && typeof payload.data === 'object' ? payload.data : {};
        const unreadCount = Number(data.unread_count ?? 0);
        await self.registration.showNotification(payload.title || 'GRC e-Scholar', {
            body: payload.body || 'You have a new notification. Sign in to review it.',
            icon: payload.icon || '/images/pwa/icon-192.png',
            badge: payload.badge || '/images/pwa/icon-192.png',
            tag: payload.tag || undefined,
            renotify: Boolean(payload.renotify),
            requireInteraction: Boolean(payload.requireInteraction),
            actions: Array.isArray(payload.actions) ? payload.actions : [],
            data: {
                url: data.url || '/dashboard',
                notification_id: data.notification_id || null,
            },
        });

        if (unreadCount > 0 && self.navigator && 'setAppBadge' in self.navigator) {
            await self.navigator.setAppBadge(unreadCount).catch(() => {});
        }
    })());
});

function safeNotificationTargetUrl(value) {
    const fallbackUrl = new URL('/dashboard', self.location.origin);

    try {
        const requestedUrl = new URL(typeof value === 'string' ? value : fallbackUrl.href, self.location.origin);
        return requestedUrl.origin === self.location.origin ? requestedUrl.href : fallbackUrl.href;
    } catch (_) {
        return fallbackUrl.href;
    }
}

function isSameOriginWindow(client) {
    try {
        return new URL(client.url).origin === self.location.origin;
    } catch (_) {
        return false;
    }
}

async function focusWindow(client) {
    if (!client || typeof client.focus !== 'function') return false;

    try {
        await client.focus();
        return true;
    } catch (_) {
        return false;
    }
}

async function openNotificationTarget(value) {
    const targetUrl = safeNotificationTargetUrl(value);
    let windows = [];

    try {
        windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    } catch (_) {
        windows = [];
    }

    const sameOriginWindows = windows.filter(isSameOriginWindow);
    const exactWindow = sameOriginWindows.find((client) => {
        try {
            return new URL(client.url).href === targetUrl;
        } catch (_) {
            return false;
        }
    });

    if (exactWindow && await focusWindow(exactWindow)) return exactWindow;

    if (typeof self.clients.openWindow === 'function') {
        try {
            const openedClient = await self.clients.openWindow(targetUrl);
            if (openedClient) {
                await focusWindow(openedClient);
                return openedClient;
            }
        } catch (_) {
            // Fall through to an existing app window if the browser cannot open one.
        }
    }

    for (const client of sameOriginWindows) {
        if (typeof client.navigate !== 'function') continue;

        try {
            const navigatedClient = await client.navigate(targetUrl);
            if (!navigatedClient) continue;

            await focusWindow(navigatedClient);
            return navigatedClient;
        } catch (_) {
            // Fall through to focus attempt.
        }
    }

    for (const client of sameOriginWindows) {
        if (await focusWindow(client)) return client;
    }

    return null;
}

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(openNotificationTarget(event.notification.data?.url));
});
