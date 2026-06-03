/**
 * SISTEMA DE GERENCIAMENTO DE CARDÁPIO
 * Navegação, acesso, UI e utilitários do painel
 */

document.addEventListener("DOMContentLoaded", () => {
  document.body.classList.add("has-app-nav");

  marcarLinkAtivo();
  inicializarModal();

  const btnOlho = document.getElementById("icone_olho_geral");
  if (btnOlho) {
    btnOlho.addEventListener("click", toggleGlobalValores);
  }

  manterSanfonasAbertas();
});

/**
 * Marca o link da página atual no menu
 */
function marcarLinkAtivo() {
  const paginaAtual =
    window.location.pathname.split("/").pop() || "index.php";

  document.querySelectorAll("#nav_link a").forEach((link) => {
    link.classList.remove("nav_link_active");
    link.removeAttribute("aria-current");

    const href = link.getAttribute("href") || "";
    const arquivo = href.split("/").pop() || "";

    if (arquivo && arquivo === paginaAtual) {
      link.classList.add("nav_link_active");
      link.setAttribute("aria-current", "page");
    }
  });
}

/**
 * Financeiro: mantém conteúdo das sessões sempre visível
 */
function manterSanfonasAbertas() {
  document.querySelectorAll(".container_lista_sanfona").forEach((el) => {
    el.setAttribute("open", "");
    el.addEventListener("toggle", (e) => {
      e.preventDefault();
      el.setAttribute("open", "");
    });
  });
}

/**
 * Gerencia a abertura e fechamento do modal (legado funcionários)
 */
function inicializarModal() {
  const botaoNovoFuncionario = document.querySelector(".filtro_funcionarios");
  const modal = document.getElementById("modal_funcionario");
  const fecharModal = document.getElementById("fechar_modal");

  if (botaoNovoFuncionario && modal) {
    botaoNovoFuncionario.addEventListener("click", (e) => {
      e.preventDefault();
      modal.classList.add("active");
    });

    if (fecharModal) {
      fecharModal.addEventListener("click", () => {
        modal.classList.remove("active");
      });
    }

    window.addEventListener("click", (e) => {
      if (e.target === modal) modal.classList.remove("active");
    });
  }
}

/**
 * Esconde ou mostra valores sensíveis no financeiro
 */
function toggleGlobalValores() {
  const valores = document.querySelectorAll(".valor_sensivel");
  const iconeGeral = document.getElementById("icone_olho_geral");

  if (!iconeGeral) return;

  const estaOculto = iconeGeral.classList.contains("fa-eye");

  valores.forEach((v) => {
    if (estaOculto) {
      const valorReal = v.getAttribute("data-valor");
      v.innerText = valorReal ? valorReal : v.innerText;
      v.classList.remove("valor_oculto");
    } else {
      v.innerText = "•••••";
      v.classList.add("valor_oculto");
    }
  });

  if (estaOculto) {
    iconeGeral.classList.replace("fa-eye", "fa-eye-slash");
  } else {
    iconeGeral.classList.replace("fa-eye-slash", "fa-eye");
  }
}
