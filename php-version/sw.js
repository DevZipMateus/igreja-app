// Igreja App — Service Worker
const CACHE  = 'igreja-v1';
const OFFLINE = '/offline.php';

// Pré-cacheia só a página offline na instalação
self.addEventListener('install', e => {
    e.waitUntil(
        caches.open(CACHE)
            .then(c => c.add(OFFLINE))
            .then(() => self.skipWaiting())
    );
});

// Remove caches antigos na ativação
self.addEventListener('activate', e => {
    e.waitUntil(
        caches.keys()
            .then(keys => Promise.all(
                keys.filter(k => k !== CACHE).map(k => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

// Recebe push do servidor e exibe notificação
self.addEventListener('push', e => {
    let data = { title: 'Igreja', body: 'Nova notificação', icon: '/api/pwa-icon.php?size=192', url: '/' };
    try { data = { ...data, ...e.data.json() }; } catch (_) {}
    e.waitUntil(
        self.registration.showNotification(data.title, {
            body:    data.body,
            icon:    data.icon,
            badge:   '/api/pwa-icon.php?size=72',
            tag:     data.tag || 'push',
            data:    { url: data.url },
            vibrate: [200, 100, 200],
        })
    );
});

// Abre a URL ao clicar na notificação
self.addEventListener('notificationclick', e => {
    e.notification.close();
    const url = e.notification.data?.url || '/';
    e.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(list => {
            const found = list.find(c => c.url.includes(self.location.origin));
            return found ? found.focus() : clients.openWindow(url);
        })
    );
});

self.addEventListener('fetch', e => {
    if (e.request.method !== 'GET') return;

    const url = new URL(e.request.url);

    // Ignora requisições cross-origin (CDNs, Google Fonts, etc.)
    if (url.origin !== self.location.origin) return;

    // Navegação (páginas PHP): network-first → offline fallback
    if (e.request.mode === 'navigate') {
        e.respondWith(
            fetch(e.request)
                .catch(() => caches.match(OFFLINE))
        );
        return;
    }

    // Recursos estáticos (js, css, imagens locais): network-first com cache
    e.respondWith(
        fetch(e.request)
            .then(res => {
                // Cacheia respostas bem-sucedidas de recursos estáticos
                if (res.ok) {
                    const clone = res.clone();
                    caches.open(CACHE).then(c => c.put(e.request, clone));
                }
                return res;
            })
            .catch(() => caches.match(e.request))
    );
});
