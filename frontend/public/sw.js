const CACHE_NAME = 'sszq-shell-v2'
const BASE = new URL(self.registration.scope).pathname.replace(/\/$/, '')
const ROOT = `${BASE}/`
const APP_SHELL = ['', 'recipes', 'ingredients', 'explore', 'health', 'manifest.webmanifest', 'icon.svg']
  .map(path => `${BASE}/${path}`)
const SAFE_API = ['recipes.php', 'ingredients.php', 'canteens.php']
  .map(path => `${BASE}/api/${path}`)

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then(async (cache) => {
      await Promise.allSettled(APP_SHELL.map(url => cache.add(url)))
      self.skipWaiting()
    }),
  )
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))),
    ).then(() => self.clients.claim()),
  )
})

self.addEventListener('fetch', (event) => {
  const request = event.request
  if (request.method !== 'GET') return

  const url = new URL(request.url)
  if (url.origin !== self.location.origin) return

  if (SAFE_API.some(path => url.pathname === path)) {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const copy = response.clone()
          caches.open(CACHE_NAME).then(cache => cache.put(request, copy))
          return response
        })
        .catch(() => caches.match(request)),
    )
    return
  }

  if (url.pathname.startsWith(`${BASE}/api/`) || url.pathname.startsWith(`${BASE}/admin`)) return

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          const copy = response.clone()
          caches.open(CACHE_NAME).then(cache => cache.put(request, copy))
          return response
        })
        .catch(async () => (await caches.match(request)) || caches.match(ROOT)),
    )
    return
  }

  if (['style', 'script', 'font', 'image'].includes(request.destination)) {
    event.respondWith(
      caches.match(request).then(cached =>
        cached || fetch(request).then((response) => {
          const copy = response.clone()
          caches.open(CACHE_NAME).then(cache => cache.put(request, copy))
          return response
        }),
      ),
    )
  }
})
