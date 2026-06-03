/**
 * Controle de acesso por nível e função.
 */
(function () {
  "use strict";

  function nivelUsuario() {
    return (window.__APP && window.__APP.nivel) || "comum";
  }

  function isAdmin() {
    if (window.__APP && typeof window.__APP.isAdmin === "boolean") {
      return window.__APP.isAdmin;
    }
    return nivelUsuario() === "admin";
  }

  function paginaAtual() {
    return window.location.pathname.split("/").pop() || "";
  }

  function temAcesso(audiencia) {
    if (isAdmin()) {
      return true;
    }

    const nivel = nivelUsuario();
    return Array.isArray(audiencia) && audiencia.includes(nivel);
  }

  function ocultarNavPorNivel() {
    document.querySelectorAll("[data-nav-level]").forEach((el) => {
      const nivelRequerido = el.getAttribute("data-nav-level");
      if (!nivelRequerido) {
        return;
      }
      const permissoes = nivelRequerido.split(",").map((nome) => nome.trim());
      if (!temAcesso(permissoes)) {
        el.style.display = "none";
      }
    });
  }

  function ocultarConteudoProtegido() {
    document.querySelectorAll("[data-admin-only]").forEach((el) => {
      if (!isAdmin()) {
        el.style.display = "none";
      }
    });
  }

  function bloquearAcessoPagina() {
    const pagina = paginaAtual();
    if (pagina === "funcionarios.php" && !temAcesso(["admin"])) {
      const destino =
        (window.__APP && window.__APP.urlPedidos) || "pedidos.php";
      window.location.replace(destino);
    }
    if (pagina === "financeiro.php" && !temAcesso(["admin", "financeiro"])) {
      const destino =
        (window.__APP && window.__APP.urlPedidos) || "pedidos.php";
      window.location.replace(destino);
    }
  }

  function initControleAcesso() {
    ocultarNavPorNivel();
    ocultarConteudoProtegido();
    bloquearAcessoPagina();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initControleAcesso);
  } else {
    initControleAcesso();
  }

  window.controleAcesso = { isAdmin, nivelUsuario, temAcesso };
})();
