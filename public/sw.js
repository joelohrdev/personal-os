/*
 * Personal OS service worker.
 *
 * It exists so the app can be installed. It deliberately caches nothing: every page holds
 * private household data, and keeping copies on a device needs its own security design
 * (encryption, sign-out wiping, shared devices). When the network is down, page loads get
 * a small offline notice built here, with no data in it.
 */
self.addEventListener('install', () => self.skipWaiting());

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) => Promise.all(keys.map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

const offlinePage = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Offline</title>
<style>body{font-family:system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;padding:1rem;text-align:center;color:#171717}@media (prefers-color-scheme:dark){body{background:#0a0a0a;color:#fafafa}}</style></head>
<body><main><h1>You are offline</h1><p>Personal OS needs a connection. Nothing is stored on this device.</p><p><a href="">Try again</a></p></main></body></html>`;

self.addEventListener('fetch', (event) => {
    if (event.request.mode !== 'navigate') {
        return;
    }

    event.respondWith(
        fetch(event.request).catch(
            () =>
                new Response(offlinePage, {
                    headers: {
                        'Content-Type': 'text/html; charset=utf-8',
                        'Cache-Control': 'no-store',
                    },
                }),
        ),
    );
});
