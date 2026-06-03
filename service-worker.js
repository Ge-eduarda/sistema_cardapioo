/**
 * Service Worker — Sistema de Gerenciamento (PWA)
 * Estratégias de cache para performance e offline.
 */

const CACHE_NAME = "cardapio-v3";

const BASE_PATH = self.location.pathname.replace(/\/service-worker\.js$/, "");

function appUrl(path) {
  return `${BASE_PATH}${path}`;
}

/** Arquivos locais para precache (shell do app) */
const PRECACHE_URLS = [
  appUrl("/"),
  appUrl("/index.php"),
  appUrl("/recursos/css/estilos.css"),
  appUrl("/recursos/css/tokens.css"),
  appUrl("/recursos/css/nav.css"),
  appUrl("/recursos/css/botoes.css"),
  appUrl("/recursos/css/global-ui.css"),
  appUrl("/recursos/css/paginas.css"),
  appUrl("/recursos/css/utilities.css"),
  appUrl("/recursos/css/pwa.css"),
  appUrl("/recursos/js/cliente_http.js"),
  appUrl("/recursos/js/acesso.js"),
  appUrl("/recursos/js/ui.js"),
  appUrl("/recursos/js/scripts_painel.js"),
  appUrl("/recursos/js/pwa.js"),
  appUrl("/recursos/js/login.js"),
  appUrl("/recursos/imagens/icon-192.png"),
  appUrl("/recursos/imagens/icon-512.png"),
  appUrl("/recursos/imagens/favicon.svg"),
  appUrl("/recursos/uploads/sem_foto.svg"),
  appUrl("/manifest.json"),
];

/** CDNs para cache em runtime (Cache-First) */
const CDN_HOSTS = [
  "cdn.jsdelivr.net",
  "cdnjs.cloudflare.com",
  "fonts.googleapis.com",
  "fonts.gstatic.com",
];

/* ── INSTALL ── */
self.addEventListener("install", (event) => {
  event.waitUntil(
    caches
      .open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS))
      .then(() => self.skipWaiting()),
  );
});

/* ── ACTIVATE — limpa caches antigos ── */
self.addEventListener("activate", (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((names) =>
        Promise.all(
          names
            .filter((name) => name !== CACHE_NAME)
            .map((name) => caches.delete(name)),
        ),
      )
      .then(() => self.clients.claim()),
  );
});

/* ── FETCH ── */
self.addEventListener("fetch", (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Ignorar métodos não-GET
  if (request.method !== "GET") return;

  // Ignorar requisições de API (sempre rede)
  if (url.pathname.includes("/apis/")) return;

  // Ignorar requisições de extensões do navegador
  if (url.protocol !== "http:" && url.protocol !== "https:") return;

  // CDN assets — Cache-First
  if (CDN_HOSTS.some((host) => url.hostname.includes(host))) {
    event.respondWith(cacheFirst(request));
    return;
  }

  // Imagens de upload — Stale-While-Revalidate
  if (url.pathname.includes("/recursos/uploads/")) {
    event.respondWith(staleWhileRevalidate(request));
    return;
  }

  // Navegação (HTML) — Network-First com fallback
  if (request.mode === "navigate") {
    event.respondWith(networkFirst(request));
    return;
  }

  // Assets locais (CSS, JS, imagens) — Cache-First
  if (url.pathname.startsWith(`${BASE_PATH}/recursos/`)) {
    event.respondWith(cacheFirst(request));
    return;
  }

  // Demais — Network-First
  event.respondWith(networkFirst(request));
});

/* ── Estratégias de Cache ── */

/** Cache-First: tenta cache, depois rede */
async function cacheFirst(request) {
  const cached = await caches.match(request);
  if (cached) return cached;

  try {
    const response = await fetch(request);
    if (response.ok) {
      const cache = await caches.open(CACHE_NAME);
      cache.put(request, response.clone());
    }
    return response;
  } catch {
    return new Response("", { status: 503, statusText: "Offline" });
  }
}

/** Network-First: tenta rede, fallback para cache */
async function networkFirst(request) {
  try {
    const response = await fetch(request);
    if (response.ok) {
      const cache = await caches.open(CACHE_NAME);
      cache.put(request, response.clone());
    }
    return response;
  } catch {
    const cached = await caches.match(request);
    if (cached) return cached;

    // Fallback offline — página de login
    const loginFallback = await caches.match(appUrl("/index.php"));
    if (loginFallback) return loginFallback;

    return new Response(offlineHTML(), {
      headers: { "Content-Type": "text/html; charset=utf-8" },
    });
  }
}

/** Stale-While-Revalidate: retorna cache e atualiza em background */
async function staleWhileRevalidate(request) {
  const cache = await caches.open(CACHE_NAME);
  const cached = await cache.match(request);

  const fetchPromise = fetch(request)
    .then((response) => {
      if (response.ok) cache.put(request, response.clone());
      return response;
    })
    .catch(() => cached);

  return cached || fetchPromise;
}

/** Página offline fallback inline */
function offlineHTML() {
  return `<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Offline — Sistema de Gerenciamento</title>
<style>
  *{margin:0;padding:0;box-sizing:border-box}
  body{min-height:100vh;display:flex;align-items:center;justify-content:center;
    font-family:"Segoe UI",system-ui,sans-serif;background:#f4f6fb;color:#4b5563;
    flex-direction:column;gap:16px;padding:24px;text-align:center}
  .icon{font-size:4rem;color:#f38a00}
  h1{font-size:1.5rem;color:#1f2937}
  p{max-width:360px;line-height:1.5}
  button{background:#f38a00;color:#fff;border:none;padding:12px 28px;
    border-radius:8px;font-size:1rem;cursor:pointer;font-weight:600}
  button:hover{background:#d47800}
</style>
</head>
<body>
<div class="icon">&#9889;</div>
<h1>Você está offline</h1>
<p>Não foi possível conectar ao servidor. Verifique sua conexão e tente novamente.</p>
<button onclick="location.reload()">Tentar novamente</button>
</body>
</html>`;
}
