(function () {
  const NUM_STATUS = {
    2: "em_preparo",
    3: "em_entrega",
    4: "concluido",
  };
  const STR_STATUS = {
    pendente: 1,
    em_preparo: 2,
    em_entrega: 3,
    concluido: 4,
    cancelado: 5,
  };
  const STATUS_LABEL = {
    2: "Em preparo",
    3: "Em entrega",
    4: "Concluído",
  };
  const STATUS_CLASS = {
    2: "status-badge--info",
    3: "status-badge--primary",
    4: "status-badge--success",
  };

  const state = {
    pedidos: [],
    statusFilter: "2",
  };

  const selectors = {
    container: document.getElementById("operacoes_container"),
    statusButtons: Array.from(
      document.querySelectorAll(".btn-operacoes-status"),
    ),
    refreshButton: document.getElementById("btn_refresh_operacoes"),
  };

  function safeText(value) {
    const text = String(value || "");
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
  }

  function showToast(message, type = "info") {
    const toast = document.createElement("div");
    toast.className =
      "position-fixed bottom-0 end-0 m-3 px-3 py-2 rounded shadow-sm text-white";
    const bg =
      type === "erro" ? "#dc3545" : type === "sucesso" ? "#198754" : "#0d6efd";
    toast.style.background = bg;
    toast.style.zIndex = 9999;
    toast.textContent = message;

    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 2500);
  }

  function formatMoney(value) {
    const amount = Number(value) || 0;
    return amount.toLocaleString("pt-BR", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

  function formatDateTime(value) {
    if (!value) {
      return "";
    }
    const date = new Date(String(value).replace(" ", "T"));
    return date.toLocaleString("pt-BR", {
      dateStyle: "short",
      timeStyle: "short",
    });
  }

  async function requestJson(url, options = {}) {
    const headers = { ...(options.headers || {}) };
    const body = options.body;

    if (
      body !== undefined &&
      body !== null &&
      !(body instanceof FormData) &&
      typeof body !== "string"
    ) {
      headers["Content-Type"] = "application/json";
      options = { ...options, body: JSON.stringify(body), headers };
    } else {
      options = { ...options, headers };
    }

    return apiFetch(url, options);
  }

  function getResumoItens(pedido) {
    if (!pedido.itens || pedido.itens.length === 0) {
      return "Sem itens";
    }
    return pedido.itens
      .map((item) => `${item.quantidade}x ${item.nome}`)
      .join(", ");
  }

  function renderOrders() {
    if (!selectors.container) {
      return;
    }

    const filterNum = parseInt(state.statusFilter, 10);
    const pedidosFiltrados = state.pedidos.filter((pedido) => {
      return (pedido.status_pedido || STR_STATUS[pedido.status]) === filterNum;
    });

    if (pedidosFiltrados.length === 0) {
      selectors.container.innerHTML =
        '<p class="text-center text-muted py-5">Nenhum pedido encontrado para este filtro.</p>';
      return;
    }

    selectors.container.innerHTML = pedidosFiltrados
      .map((pedido) => {
        const itens = Array.isArray(pedido.itens) ? pedido.itens : [];
        const itensHtml = itens.length
          ? itens
              .map(
                (item) => {
                  const ehCombo = Number(item.eh_combo || 0);
                  const nomeCombo = ehCombo ? `${safeText(item.nome)} [COMBO]` : safeText(item.nome);
                  return `<li>• ${safeText(item.quantidade)}x ${nomeCombo}</li>`;
                },
              )
              .join("")
          : "<li>Nenhum item</li>";

        const sp = pedido.status_pedido || STR_STATUS[pedido.status] || 0;
        const statusLabel = STATUS_LABEL[sp] || pedido.status;
        const statusClass = STATUS_CLASS[sp] || "status-badge--default";
        const podeEnviarEntrega = sp === 2;
        const podeConcluir = sp === 3;
        const podeCancelar = sp === 2 || sp === 3;
        const resumoTexto = getResumoItens(pedido);

        return `
          <article class="card_pedido pedido-card mb-3 tipo_${pedido.origem}">
            <div class="pedido-card__header">
              <div class="pedido-card__title-wrap">
                <p class="pedido-card__eyebrow">${safeText(pedido.local_label || pedido.origem)}</p>
                <h3>${safeText(pedido.cliente_nome || `Pedido #${pedido.id_pedido}`)}</h3>
                <div class="pedido-card__status ${safeText(statusClass)}">${safeText(statusLabel)}</div>
                <p class="pedido-card__subtitle" title="${safeText(resumoTexto)}">
                  ${safeText(resumoTexto)}
                </p>
              </div>
              <span class="timer-display pedido-card__time" data-inicio="${pedido.data_criacao}">00:00</span>
            </div>

            <div class="pedido-card__meta">
              ${pedido.telefone ? `<span class="pedido-card__meta-item"><i class="fa-solid fa-phone"></i>${safeText(pedido.telefone)}</span>` : ""}
              <span class="pedido-card__meta-item"><i class="fa-solid fa-location-dot"></i>${safeText(pedido.endereco || "Consumo no local")}</span>
            </div>

            <div class="pedido-card__actions">
              ${podeEnviarEntrega ? `<button class="btn btn-light border" data-id="${pedido.id_pedido}" data-action="enviar_entrega" title="Enviar para entrega"><i class="fa-solid fa-shipping-fast"></i></button>` : ""}
              ${podeConcluir ? `<button class="btn btn-light border" data-id="${pedido.id_pedido}" data-action="concluir" title="Marcar como finalizado"><i class="fa-solid fa-check"></i></button>` : ""}
              ${podeCancelar ? `<button class="btn btn-light border btn-excluir" data-id="${pedido.id_pedido}" data-action="excluir" title="Cancelar pedido"><i class="fa-solid fa-xmark"></i></button>` : ""}
              <button class="btn btn-light border" data-bs-toggle="collapse" data-bs-target="#detalhes_${pedido.id_pedido}" aria-label="Ver detalhes" title="Ver detalhes"><i class="fa-solid fa-chevron-down"></i></button>
            </div>

            <div class="collapse pedido-card__details" id="detalhes_${pedido.id_pedido}">
              <div class="small text-secondary">
                <div class="mb-2"><span class="pedido-card__detail-label">Itens do pedido:</span></div>
                <ul class="pedido-card__detail-list">${itensHtml}</ul>
                <div class="mb-2"><span class="pedido-card__detail-label">Observações:</span> ${safeText(pedido.observacoes || "Sem observações")}</div>
                <div class="pedido-card__detail-price">
                  <span>Total atual</span>
                  <strong>R$ ${formatMoney(pedido.total)}</strong>
                </div>
              </div>
            </div>
          </article>`;
      })
      .join("");

    updateTimers();
  }

  async function loadOrders() {
    if (!selectors.container) {
      return;
    }

    try {
      const response = await requestJson(
        `${window.URL_API_PEDIDOS}?acao=listar&somente_ativos=0`,
        {
          method: "GET",
        },
      );

      if (!response.success) {
        showToast(
          response.message || "Não foi possível carregar os pedidos.",
          "erro",
        );
        selectors.container.innerHTML =
          '<p class="text-center text-muted py-5">Erro ao carregar pedidos.</p>';
        return;
      }

      const pedidos = Array.isArray(response.dados?.pedidos)
        ? response.dados.pedidos.map((pedido) => pedido)
        : [];

      state.pedidos = pedidos;
      renderOrders();
    } catch (error) {
      console.error("Erro ao carregar pedidos:", error);
      showToast("Falha ao sincronizar pedidos.", "erro");
      selectors.container.innerHTML =
        '<p class="text-center text-muted py-5">Falha ao sincronizar pedidos.</p>';
    }
  }

  async function atualizarStatusPedido(id, statusNum, message, title) {
    const confirmed = await window.uiConfirm(message, title);
    if (!confirmed) {
      return;
    }

    const response = await requestJson(
      `${window.URL_API_PEDIDOS}?acao=atualizar_status`,
      {
        method: "POST",
        body: { id_pedido: id, status: statusNum },
      },
    );

    if (response.success) {
      showToast(
        `Pedido atualizado para ${STATUS_LABEL[statusNum] || statusNum}.`,
        "sucesso",
      );
      await loadOrders();
    } else {
      showToast(
        response.message || "Não foi possível atualizar o pedido.",
        "erro",
      );
    }
  }

  async function cancelarPedido(id) {
    const confirmed = await window.uiConfirm(
      "Tem certeza que deseja cancelar este pedido? Esta ação não pode ser desfeita.",
      "Cancelar pedido",
    );
    if (!confirmed) {
      return;
    }

    const response = await requestJson(
      `${window.URL_API_PEDIDOS}?acao=cancelar`,
      {
        method: "POST",
        body: { id_pedido: id },
      },
    );

    if (response.success) {
      showToast("Pedido cancelado.", "sucesso");
      await loadOrders();
    } else {
      showToast(
        response.message || "Não foi possível cancelar o pedido.",
        "erro",
      );
    }
  }

  function setActiveStatusButton() {
    selectors.statusButtons.forEach((button) => {
      const active = button.dataset.status === state.statusFilter;
      button.classList.toggle("active", active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    });
  }

  function updateTimers() {
    document.querySelectorAll(".timer-display").forEach((element) => {
      const inicio = element.dataset.inicio;
      if (!inicio) {
        return;
      }
      const inicioDate = new Date(String(inicio).replace(" ", "T"));
      const agora = new Date();
      const diffMs = agora - inicioDate;
      if (Number.isNaN(diffMs) || diffMs < 0) {
        element.textContent = "00:00";
        return;
      }
      const totalSeconds = Math.floor(diffMs / 1000);
      const minutes = String(Math.floor(totalSeconds / 60)).padStart(2, "0");
      const seconds = String(totalSeconds % 60).padStart(2, "0");
      element.textContent = `${minutes}:${seconds}`;
    });
  }

  function attachCardActions() {
    if (!selectors.container) {
      return;
    }

    selectors.container.onclick = async (event) => {
      const button = event.target.closest("button[data-action]");
      if (!button) {
        return;
      }

      const pedidoId = Number(button.dataset.id);
      const action = button.dataset.action;

      if (action === "enviar_entrega") {
        await atualizarStatusPedido(
          pedidoId,
          3,
          "Enviar este pedido para entrega?",
          "Enviar para entrega",
        );
        return;
      }

      if (action === "concluir") {
        await atualizarStatusPedido(
          pedidoId,
          4,
          "Marcar este pedido como concluído?",
          "Finalizar pedido",
        );
        return;
      }

      if (action === "excluir") {
        await cancelarPedido(pedidoId);
        return;
      }
    };
  }

  function bindStatusButtons() {
    selectors.statusButtons.forEach((button) => {
      button.addEventListener("click", () => {
        const status = button.dataset.status;
        if (!status) {
          return;
        }
        state.statusFilter = status;
        setActiveStatusButton();
        renderOrders();
      });
    });
  }

  function bindRefreshButton() {
    if (!selectors.refreshButton) {
      return;
    }

    selectors.refreshButton.addEventListener("click", async () => {
      await loadOrders();
    });
  }

  async function init() {
    bindStatusButtons();
    bindRefreshButton();
    setActiveStatusButton();
    attachCardActions();
    await loadOrders();
    updateTimers();
    setInterval(updateTimers, 60000);
  }

  init();
})();
