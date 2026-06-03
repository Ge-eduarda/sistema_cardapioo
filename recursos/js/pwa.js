/**
 * PWA — Registro do Service Worker, prompt de instalação, detecção offline.
 */
(function () {
  "use strict";

  const manifestLink = document.querySelector('link[rel="manifest"]');
  const manifestUrl = manifestLink
    ? new URL(manifestLink.href, window.location.href)
    : null;
  const APP_BASE = manifestUrl
    ? `${manifestUrl.origin}${manifestUrl.pathname.replace(/\/manifest\.json$/, "")}`
    : window.location.origin +
      window.location.pathname.replace(/\/publico\/.*$/, "");

  function asset(path) {
    return `${APP_BASE}${path}`;
  }

  /* ── Service Worker Registration ── */
  if ("serviceWorker" in navigator) {
    navigator.serviceWorker
      .register(`${APP_BASE}/service-worker.js`)
      .then((reg) => {
        // Verificar atualizações a cada 60 minutos
        setInterval(() => reg.update(), 60 * 60 * 1000);

        // Novo SW disponível
        reg.addEventListener("updatefound", () => {
          const newWorker = reg.installing;
          newWorker.addEventListener("statechange", () => {
            if (
              newWorker.state === "installed" &&
              navigator.serviceWorker.controller
            ) {
              mostrarToastAtualizacao();
            }
          });
        });
      })
      .catch((err) => console.warn("[PWA] Falha ao registrar SW:", err));

    // Recarregar quando novo SW assume controle
    let refreshing = false;
    navigator.serviceWorker.addEventListener("controllerchange", () => {
      if (!refreshing) {
        refreshing = true;
        location.reload();
      }
    });
  }

  /* ── Prompt de Instalação ── */
  let deferredPrompt = null;
  const INSTALL_DISMISSED_KEY = "pwa_install_dismissed";

  window.addEventListener("beforeinstallprompt", (e) => {
    e.preventDefault();
    deferredPrompt = e;

    // Não mostrar se já foi dispensado recentemente (7 dias)
    const dismissed = localStorage.getItem(INSTALL_DISMISSED_KEY);
    if (dismissed && Date.now() - parseInt(dismissed) < 7 * 24 * 60 * 60 * 1000)
      return;

    mostrarBannerInstalacao();
  });

  window.addEventListener("appinstalled", () => {
    deferredPrompt = null;
    removerBannerInstalacao();
    localStorage.removeItem(INSTALL_DISMISSED_KEY);
  });

  function mostrarBannerInstalacao() {
    if (document.getElementById("pwa-install-banner")) return;

    const banner = document.createElement("div");
    banner.id = "pwa-install-banner";
    banner.innerHTML = `
      <div class="pwa-install-conteudo">
        <div class="pwa-install-icone">
          <img src="${asset("/recursos/imagens/icon-192.png")}" alt="" width="48" height="48">
        </div>
        <div class="pwa-install-texto">
          <strong>Instalar aplicativo</strong>
          <span>Acesse mais rápido pelo seu dispositivo</span>
        </div>
        <button id="pwa-install-btn" class="pwa-install-acao">Instalar</button>
        <button id="pwa-install-fechar" class="pwa-install-fechar" aria-label="Fechar">&times;</button>
      </div>
    `;
    document.body.appendChild(banner);

    // Forçar reflow para animação
    banner.offsetHeight;
    banner.classList.add("pwa-visivel");

    document
      .getElementById("pwa-install-btn")
      .addEventListener("click", async () => {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        const { outcome } = await deferredPrompt.userChoice;
        if (outcome === "accepted") {
          removerBannerInstalacao();
        }
        deferredPrompt = null;
      });

    document
      .getElementById("pwa-install-fechar")
      .addEventListener("click", () => {
        localStorage.setItem(INSTALL_DISMISSED_KEY, Date.now().toString());
        removerBannerInstalacao();
      });
  }

  function removerBannerInstalacao() {
    const banner = document.getElementById("pwa-install-banner");
    if (banner) {
      banner.classList.remove("pwa-visivel");
      setTimeout(() => banner.remove(), 300);
    }
  }

  /* ── Detecção Offline/Online ── */
  function mostrarToastOffline() {
    if (document.getElementById("pwa-offline-toast")) return;
    const toast = document.createElement("div");
    toast.id = "pwa-offline-toast";
    toast.innerHTML =
      '<span class="pwa-offline-icone">&#9888;</span> Você está offline. Algumas funcionalidades podem não funcionar.';
    document.body.appendChild(toast);
    toast.offsetHeight;
    toast.classList.add("pwa-visivel");
  }

  function removerToastOffline() {
    const toast = document.getElementById("pwa-offline-toast");
    if (toast) {
      toast.classList.remove("pwa-visivel");
      setTimeout(() => toast.remove(), 300);
    }
  }

  window.addEventListener("offline", mostrarToastOffline);
  window.addEventListener("online", () => {
    removerToastOffline();
    mostrarToastOnline();
  });

  function mostrarToastOnline() {
    const toast = document.createElement("div");
    toast.id = "pwa-online-toast";
    toast.innerHTML =
      '<span class="pwa-online-icone">&#10003;</span> Conexão restaurada!';
    document.body.appendChild(toast);
    toast.offsetHeight;
    toast.classList.add("pwa-visivel");
    setTimeout(() => {
      toast.classList.remove("pwa-visivel");
      setTimeout(() => toast.remove(), 300);
    }, 2500);
  }

  // Verificar estado inicial
  if (!navigator.onLine) mostrarToastOffline();

  /* ── Toast de atualização disponível ── */
  function mostrarToastAtualizacao() {
    if (document.getElementById("pwa-update-toast")) return;
    const toast = document.createElement("div");
    toast.id = "pwa-update-toast";
    toast.innerHTML = `
      <span>Nova versão disponível!</span>
      <button id="pwa-update-btn" class="pwa-update-acao">Atualizar</button>
    `;
    document.body.appendChild(toast);
    toast.offsetHeight;
    toast.classList.add("pwa-visivel");

    document.getElementById("pwa-update-btn").addEventListener("click", () => {
      if (navigator.serviceWorker.controller) {
        navigator.serviceWorker.controller.postMessage({
          type: "SKIP_WAITING",
        });
      }
    });
  }

  /* ── Splash Screen ── */
  window.addEventListener("load", () => {
    const splash = document.getElementById("pwa-splash");
    if (splash) {
      splash.classList.add("pwa-splash-saindo");
      setTimeout(() => splash.remove(), 500);
    }
  });

  /* ── Instruções para iOS (sem beforeinstallprompt) ── */
  function isIOS() {
    return /iphone|ipad|ipod/i.test(navigator.userAgent);
  }

  function isStandalone() {
    return (
      window.matchMedia("(display-mode: standalone)").matches ||
      window.navigator.standalone === true
    );
  }

  // Não fazer nada se já estiver instalado ou não for iOS
  if (isIOS() && !isStandalone()) {
    const dismissed = localStorage.getItem(INSTALL_DISMISSED_KEY);
    if (
      !dismissed ||
      Date.now() - parseInt(dismissed) > 7 * 24 * 60 * 60 * 1000
    ) {
      // Mostrar instruções iOS após 3 segundos
      setTimeout(() => {
        if (document.getElementById("pwa-install-banner")) return;
        const banner = document.createElement("div");
        banner.id = "pwa-install-banner";
        banner.innerHTML = `
          <div class="pwa-install-conteudo">
            <div class="pwa-install-icone">
              <img src="${asset("/recursos/imagens/icon-192.png")}" alt="" width="48" height="48">
            </div>
            <div class="pwa-install-texto">
              <strong>Instalar no iPhone</strong>
              <span>Toque em <strong>&#8593;</strong> e depois "Adicionar à Tela de Início"</span>
            </div>
            <button id="pwa-install-fechar" class="pwa-install-fechar" aria-label="Fechar">&times;</button>
          </div>
        `;
        document.body.appendChild(banner);
        banner.offsetHeight;
        banner.classList.add("pwa-visivel");

        document
          .getElementById("pwa-install-fechar")
          .addEventListener("click", () => {
            localStorage.setItem(INSTALL_DISMISSED_KEY, Date.now().toString());
            banner.classList.remove("pwa-visivel");
            setTimeout(() => banner.remove(), 300);
          });
      }, 3000);
    }
  }
})();
