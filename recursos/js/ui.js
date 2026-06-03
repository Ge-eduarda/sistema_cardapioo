/**
 * UI global: transição de página, toggle de senha.
 */
(function () {
  "use strict";

  function initTransicaoPagina() {
    const main = document.querySelector("main");
    if (!main) return;
    main.classList.add("page-enter");
  }

  function criarToggleSenha(wrapper) {
    const input = wrapper.querySelector("input[type='password']");
    if (!input) return;

    if (wrapper.querySelector(".btn-toggle-senha")) return;

    const btn = document.createElement("button");
    btn.type = "button";
    btn.className = "btn-toggle-senha";
    btn.setAttribute("aria-label", "Mostrar senha");
    btn.innerHTML = '<i class="fa-solid fa-eye" aria-hidden="true"></i>';

    btn.addEventListener("click", () => {
      const visivel = input.type === "text";
      input.type = visivel ? "password" : "text";
      const icone = btn.querySelector("i");
      if (icone) {
        icone.classList.toggle("fa-eye", visivel);
        icone.classList.toggle("fa-eye-slash", !visivel);
      }
      btn.setAttribute(
        "aria-label",
        visivel ? "Mostrar senha" : "Ocultar senha",
      );
    });

    wrapper.appendChild(btn);
  }

  function initToggleSenha() {
    document.querySelectorAll(".input-senha-wrap").forEach(criarToggleSenha);
  }

  function uiAlert(message, title = "Atenção", icon = "info") {
    if (window.Swal) {
      return window.Swal.fire({
        title,
        text: message,
        icon,
        confirmButtonText: "Ok",
      });
    }

    return Promise.resolve(window.alert(message));
  }

  function uiConfirm(message, title = "Confirmação") {
    if (window.Swal) {
      return window.Swal.fire({
        title,
        text: message,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Sim",
        cancelButtonText: "Não",
      }).then((result) => result.isConfirmed);
    }

    return Promise.resolve(window.confirm(message));
  }

  function uiPrompt(message, title = "Entrada", defaultValue = "") {
    if (window.Swal) {
      return window.Swal.fire({
        title,
        input: "text",
        inputLabel: message,
        inputValue: defaultValue,
        showCancelButton: true,
        confirmButtonText: "Salvar",
        cancelButtonText: "Cancelar",
      }).then((result) => (result.isConfirmed ? result.value : null));
    }

    const value = window.prompt(message, defaultValue);
    return Promise.resolve(value !== null ? value : null);
  }

  window.uiAlert = uiAlert;
  window.uiConfirm = uiConfirm;
  window.uiPrompt = uiPrompt;

  function init() {
    initTransicaoPagina();
    initToggleSenha();
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
