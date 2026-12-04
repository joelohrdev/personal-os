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

const offlinePage = `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#faf6ee"><title>Offline · Personal OS</title>
<style>
body{font-family:'IBM Plex Sans',system-ui,sans-serif;display:grid;place-items:center;min-height:100vh;margin:0;padding:1.5rem;background:#faf6ee;color:#271d17}
main{max-width:26rem;border-top:1px solid #271d17;padding-top:1.25rem}
.eyebrow{font-family:'IBM Plex Mono',ui-monospace,monospace;font-size:.7rem;letter-spacing:.12em;text-transform:uppercase;color:#73665c;margin:0}
h1{font-family:Fraunces,Georgia,'Times New Roman',serif;font-weight:400;font-size:2.5rem;line-height:1.1;margin:.5rem 0 .75rem}
p{color:#73665c;line-height:1.55}
a{display:inline-block;margin-top:.5rem;padding:.5rem 1rem;border-radius:.375rem;background:#c35f36;color:#fbf8f2;text-decoration:none;font-weight:500}
@media (prefers-color-scheme:dark){body{background:#1b1613;color:#ede7dd}main{border-color:#ede7dd}.eyebrow,p{color:#a69d91}a{background:#e08256;color:#271d17}}
</style></head>
<body><main><p class="eyebrow">Household almanac</p><h1>You are offline.</h1><p>Personal OS needs a connection. Nothing is stored on this device, so your pages will be back as soon as you are.</p><a href="">Try again</a></main></body></html>`;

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
