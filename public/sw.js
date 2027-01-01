/*
 * Service worker de LBE : permet d'ouvrir la page /offline sans réseau.
 * Il ne s'occupe que de cette page. Les fiches et les sessions sont dans IndexedDB.
 * Avec du réseau, la version du serveur est toujours préférée.
 */
const CACHE   = 'lbe-offline-1';
const PAGE    = new URL('offline', self.registration.scope).href;
const TIMEOUT = 4000; // au-delà, réseau trop lent : on sert la copie

// Jamais la page de connexion (redirection) ni une page d'erreur
const isGood = res => res.ok && !res.redirected && res.type === 'basic';

async function fromNetwork(request) {
    const res = await fetch(request);
    if (isGood(res)) await (await caches.open(CACHE)).put(PAGE, res.clone());
    return res;
}

async function respond(event) {
    const copy    = await (await caches.open(CACHE)).match(PAGE);
    const network = fromNetwork(event.request);
    if (!copy) return network;

    event.waitUntil(network.catch(() => {}));
    const slow = new Promise(resolve => setTimeout(() => resolve(copy), TIMEOUT));
    return Promise.race([network.then(res => (res.status >= 500 ? copy : res), () => copy), slow]);
}

self.addEventListener('install', event => {
    self.skipWaiting();
    event.waitUntil(fromNetwork(PAGE).catch(() => {}));
});

self.addEventListener('activate', event => {
    event.waitUntil((async () => {
        for (const key of await caches.keys()) {
            if (key.startsWith('lbe-offline-') && key !== CACHE) await caches.delete(key);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', event => {
    const url = new URL(event.request.url);
    if (event.request.mode === 'navigate' && url.origin + url.pathname === PAGE) event.respondWith(respond(event));
});
