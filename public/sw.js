/**
 * Service worker for the home screen app.
 *
 * Laravel Cloud puts the app to sleep when nobody's using it, and waking it
 * can take a while. Without this, the app opens to a blank white screen for
 * that whole time. Instead, when a page takes longer than WAKING_UP_AFTER_MS
 * to arrive, this shows the "waking up" page saved on the phone, which loads
 * the page that was asked for once the server is up.
 *
 * Pages are never served from the cache when the server answers in time, so
 * logins, forms and Livewire work exactly as they would without it.
 */

const CACHE = 'app-shell-v2';
const WAKING_UP_URL = '/waking-up';
const WAKING_UP_AFTER_MS = 2000;
const PRECACHE = [WAKING_UP_URL];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE)
            .then((cache) => cache.addAll(PRECACHE.map((url) => new Request(url, { cache: 'reload' }))))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.registration.navigationPreload?.enable())
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Only page loads. Form posts, assets, Livewire and /up go straight to the server.
    if (request.mode !== 'navigate' || request.method !== 'GET') {
        return;
    }

    event.respondWith(pageOrWakingUp(event));
});

/**
 * The page from the server, or the waking up page if the server is slow or unreachable.
 */
async function pageOrWakingUp(event) {
    const page = Promise.resolve(event.preloadResponse).then((preloaded) => preloaded || fetch(event.request));

    // Keep the page download going after we've shown the waking up page, so it helps wake the server.
    event.waitUntil(page.catch(() => null));

    let timer;
    const slow = new Promise((resolve) => {
        timer = setTimeout(resolve, WAKING_UP_AFTER_MS);
    });

    try {
        const winner = await Promise.race([page, slow]);

        if (winner) {
            return winner;
        }
    } catch {
        // Offline, or the server dropped the connection: fall through to the waking up page.
    } finally {
        clearTimeout(timer);
    }

    const wakingUp = await caches.match(WAKING_UP_URL);

    // Not saved yet (the worker is still installing): wait for the server like a normal page load.
    return wakingUp || page;
}
