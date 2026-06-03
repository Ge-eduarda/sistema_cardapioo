(() => {
  "use strict";

  window.currentOriginFilter = window.currentOriginFilter || "todos";
  window.currentStatusFilter = window.currentStatusFilter || "todos";

  const state = {
    pedidosAtivos: [],
    produtos: [],
    categorias: [],
    adicionais: [],
    selectedItems: {},
    currentOrderId: null,
    modalNovoPedido: null,
    modalPdv: null,
    modalDetalhesPdv: null,
    pendingProduct: null,
    filtrosCarregados: false,
  };

  const selectors = {
    containerCards: document.getElementById("container_cards_pedidos"),
    btnConfirmarNovoPedido: document.getElementById(
      "btn_confirmar_novo_pedido",
    ),
    modalNovoPedidoEl: document.getElementById("modal_novo_pedido"),
    modalPdvEl: document.getElementById("modal_pdv_itens"),
    modalDetalhesPdvEl: document.getElementById("pdv_modal_detalhes"),
    origemSelect: document.getElementById("modal_np_origem"),
    campoMesa: document.getElementById("campo_mesa"),
    campoBalcao: document.getElementById("campo_balcao"),
    campoDelivery: document.getElementById("campo_delivery"),
    campoClienteRapido: document.getElementById("campo_cliente_rapido"),
    mesaSelect: document.getElementById("modal_np_mesa_select"),
    balcaoSelect: document.getElementById("modal_np_balcao_select"),
    nomeCliente: document.getElementById("modal_np_nome"),
    telefoneCliente: document.getElementById("modal_np_telefone"),
    ruaCliente: document.getElementById("modal_np_rua"),
    numeroCliente: document.getElementById("modal_np_numero"),
    bairroCliente: document.getElementById("modal_np_bairro"),
    complementoCliente: document.getElementById("modal_np_complemento"),
    referenciaCliente: document.getElementById("modal_np_referencia"),
    formaPagamento: document.getElementById("modal_np_forma_pagamento"),
    taxaEntrega: document.getElementById("modal_np_taxa_entrega"),
    observacoesPedido: document.getElementById("modal_np_observacoes"),
    clienteRapido: document.getElementById("modal_np_cliente"),
    pdvGrid: document.getElementById("pdv_grid_produtos"),
    pdvCategorias: document.getElementById("pdv_categorias"),
    pdvBusca: document.getElementById("pdv_busca"),
    pdvSelecionados: document.getElementById("pdv_itens_selecionados"),
    pdvSubtotal: document.getElementById("pdv_subtotal"),
    pdvDesconto: document.getElementById("pdv_desconto"),
    pdvDescontoSelect: document.getElementById("pdv_desconto_select"),
    pdvTotal: document.getElementById("pdv_total"),
    pdvDetalhesConteudo: document.getElementById("pdv_detalhes_conteudo"),
    btnConfirmarDetalhesPdv: document.getElementById(
      "btn_confirmar_detalhes_pdv",
    ),
    btnConfirmarAdicaoItens: document.getElementById(
      "btn_confirmar_adicao_itens",
    ),
  };

  const statusLabels = {
    todos: "Todos",
    pendente: "Pendente",
    em_preparo: "Em preparo",
    em_entrega: "Em entrega",
    concluido: "Concluído",
    cancelado: "Cancelado",
  };

  const statusClasses = {
    pendente: "status-badge--warning",
    em_preparo: "status-badge--info",
    em_entrega: "status-badge--primary",
    concluido: "status-badge--success",
    cancelado: "status-badge--danger",
  };

  const safeText = (txt) => {
    const div = document.createElement("div");
    div.textContent = txt || "";
    return div.innerHTML;
  };

  const formatMoney = (value) => {
    const numero = Number(value || 0);
    if (Number.isNaN(numero)) {
      return "0.00";
    }
    return numero.toLocaleString("pt-BR", {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  };

  const formatTimer = (diffInSeconds) => {
    if (!Number.isFinite(diffInSeconds) || diffInSeconds < 0) {
      return "00:00";
    }

    const minutes = Math.floor(diffInSeconds / 60)
      .toString()
      .padStart(2, "0");
    const seconds = (diffInSeconds % 60).toString().padStart(2, "0");
    return `${minutes}:${seconds}`;
  };

  const showToast = (message, type = "info") => {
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
  };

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

  function normalizeItem(item = {}) {
    const quantidade = Number(item.quantidade || 1);
    const precoUnitario = Number(item.preco_unitario || item.preco || 0);
    const subtotal = Number(item.subtotal || quantidade * precoUnitario || 0);

    return {
      id_item_pedido: Number(item.id_item_pedido || 0),
      id_item: Number(item.id_item || 0),
      nome: item.nome || item.nome_item || "Item",
      quantidade:
        Number.isFinite(quantidade) && quantidade > 0 ? quantidade : 1,
      preco_unitario: Number.isFinite(precoUnitario) ? precoUnitario : 0,
      subtotal: Number.isFinite(subtotal) ? subtotal : 0,
      observacoes: item.observacoes || "",
      adicionais: Array.isArray(item.adicionais) ? item.adicionais : [],
      eh_combo: Number(item.eh_combo || 0),
      valor_combo: Number(item.valor_combo || 0),
    };
  }

  function normalizePedido(pedido = {}) {
    const origem = String(pedido.origem || "balcao").toLowerCase();
    const clienteNome =
      pedido.cliente_nome ||
      pedido.cliente ||
      pedido.nome_cliente ||
      pedido.nome_mesa ||
      `Pedido #${pedido.id_pedido || ""}`;

    const telefone = pedido.cliente_telefone || pedido.telefone || "";
    const endereco =
      pedido.endereco ||
      [pedido.rua, pedido.numero, pedido.bairro].filter(Boolean).join(", ") ||
      (origem === "delivery" ? "Endereço não informado" : "Consumo no local");

    const localLabel =
      origem === "mesa"
        ? `Mesa ${pedido.mesa || pedido.identificador_mesa || pedido.id_mesa || ""}`
        : origem === "balcao"
          ? `Balcão ${pedido.mesa || pedido.identificador_mesa || pedido.id_balcao || ""}`
          : "Delivery";

    const total = Number(
      pedido.total ??
        pedido.valor_total_numero ??
        pedido.valor_total ??
        pedido.valor_total_number ??
        0,
    );

    const itens = Array.isArray(pedido.itens)
      ? pedido.itens.map((item) => normalizeItem(item))
      : [];

    const dataCriacao =
      pedido.data_criacao || pedido.data_pedido || new Date().toISOString();

    const desconto = Number(pedido.desconto ?? 0);

    return {
      ...pedido,
      origem,
      cliente_nome: clienteNome,
      telefone,
      endereco,
      local_label: localLabel,
      total,
      desconto,
      itens,
      data_criacao: dataCriacao,
    };
  }

  function getOrderTitle(pedido) {
    if (
      pedido.cliente_nome &&
      pedido.cliente_nome !== `Pedido #${pedido.id_pedido}`
    ) {
      return pedido.cliente_nome;
    }

    return pedido.local_label || `Pedido #${pedido.id_pedido}`;
  }

  function getResumoItens(pedido) {
    if (!pedido.itens || pedido.itens.length === 0) {
      return "Sem itens";
    }

    return pedido.itens
      .map((item) => {
        const ehCombo = Number(item.eh_combo || 0);
        const comboText = ehCombo ? " [COMBO]" : "";
        return `${item.quantidade}x ${item.nome}${comboText}`;
      })
      .join(", ");
  }

  function renderItemPedidoLinha(item, pedido) {
    const adicionais = Array.isArray(item.adicionais) ? item.adicionais : [];
    const ehCombo = Number(item.eh_combo || 0);
    const comboTag = ehCombo ? ' <span class="badge bg-warning text-dark" style="font-size:0.6rem;vertical-align:middle;">COMBO</span>' : "";
    const adicionaisHtml = adicionais.length
      ? `<div class="pedido-item__adicionais">${adicionais
          .map(
            (adicional) =>
              `<span class="pedido-item__adicional">${safeText(adicional.quantidade)}x ${safeText(adicional.nome || adicional.nome_adicional || "Adicional")}</span>`,
          )
          .join("")}</div>`
      : "";
    const podeEditar = pedido.status !== "cancelado" && item.id_item_pedido > 0;
    const controls = podeEditar
      ? `
        <div class="pedido-item-line__actions">
          <button type="button" class="pedido-item-line__btn btn-ajustar-item-pedido" data-id="${item.id_item_pedido}" data-quantidade="${Math.max(1, item.quantidade - 1)}" title="Diminuir quantidade" aria-label="Diminuir quantidade">
            <i class="fa-solid fa-minus"></i>
          </button>
          <span class="pedido-item-line__qty">${item.quantidade}</span>
          <button type="button" class="pedido-item-line__btn btn-ajustar-item-pedido" data-id="${item.id_item_pedido}" data-quantidade="${item.quantidade + 1}" title="Aumentar quantidade" aria-label="Aumentar quantidade">
            <i class="fa-solid fa-plus"></i>
          </button>
          <button type="button" class="pedido-item-line__btn pedido-item-line__btn--danger btn-remover-item-pedido" data-id="${item.id_item_pedido}" title="Remover item" aria-label="Remover item">
            <i class="fa-solid fa-trash-can"></i>
          </button>
        </div>`
      : `<span class="pedido-item-line__qty">${item.quantidade}x</span>`;

    return `
      <li class="pedido-item-line">
        <div class="pedido-item-line__main">
          <div>
            <strong>${safeText(item.nome)}${comboTag}</strong>
            ${adicionaisHtml}
            ${item.observacoes ? `<span class="pedido-item__observacao">${safeText(item.observacoes)}</span>` : ""}
          </div>
          <div class="pedido-item-line__side">
            ${controls}
            <span class="pedido-item-line__subtotal">R$ ${formatMoney(item.subtotal)}</span>
          </div>
        </div>
      </li>`;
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

  function renderPrintablePedido(pedido) {
    const itens = Array.isArray(pedido.itens) ? pedido.itens : [];
    const itensHtml = itens
      .map(
        (item) => {
          const ehCombo = Number(item.eh_combo || 0);
          const nomeCombo = ehCombo ? `${safeText(item.nome)} [COMBO]` : safeText(item.nome);
          const adicionaisStr = Array.isArray(item.adicionais) && item.adicionais.length
            ? `<div style="font-size:0.85rem;color:#555;margin-top:4px;">${item.adicionais.map(a => `${a.quantidade}x ${safeText(a.nome || a.nome_adicional || 'Adicional')}`).join(', ')}</div>`
            : '';
          const obsStr = item.observacoes
            ? `<div style="font-size:0.85rem;color:#888;margin-top:2px;font-style:italic;">Obs: ${safeText(item.observacoes)}</div>`
            : '';
          return `<tr><td>${item.quantidade}x ${nomeCombo}${adicionaisStr}${obsStr}</td><td>${formatMoney(item.subtotal)}</td></tr>`;
        },
      )
      .join("");

    return `<!doctype html>
<html lang="pt-br">
<head>
<meta charset="utf-8">
<title>Pedido #${safeText(pedido.id_pedido)}</title>
<style>
  body{font-family:Arial,Helvetica,sans-serif;color:#111;margin:0;padding:24px;}
  h1,h2,h3,h4{margin:0 0 8px;}
  table{width:100%;border-collapse:collapse;margin-top:16px;}
  th,td{padding:8px 6px;border-bottom:1px solid #ddd;text-align:left;}
  .meta{margin-top:12px;font-size:0.95rem;color:#444;}
  .total{margin-top:16px;font-size:1rem;font-weight:700;}
</style>
</head>
<body>
  <h1>Pedido #${safeText(pedido.id_pedido)}</h1>
  <p class="meta">Cliente: ${safeText(pedido.cliente_nome || "Consumidor")}</p>
  <p class="meta">Origem: ${safeText(pedido.local_label || pedido.origem)}</p>
  <p class="meta">Status: ${safeText(statusLabels[pedido.status] || pedido.status)}</p>
  <p class="meta">Iniciado em: ${formatDateTime(pedido.data_criacao)}</p>
  <table>
    <thead>
      <tr><th>Item</th><th>Subtotal</th></tr>
    </thead>
    <tbody>
      ${itensHtml}
    </tbody>
  </table>
  <div class="total">Total: R$ ${formatMoney(pedido.total)}</div>
  <div class="meta" style="margin-top:20px;">Observações: ${safeText(
    pedido.observacoes || "Sem observações",
  )}</div>
</body>
</html>`;
  }

  function printOrder(pedido) {
    const printWindow = window.open("", "_blank", "width=900,height=700");
    if (!printWindow) {
      showToast("Não foi possível abrir a janela de impressão.", "erro");
      return false;
    }

    printWindow.document.write(renderPrintablePedido(pedido));
    printWindow.document.close();
    printWindow.focus();
    printWindow.print();
    return true;
  }

  function renderOrders() {
    if (!selectors.containerCards) {
      return;
    }

    selectors.containerCards.innerHTML = `
      <div class="text-center py-5">
        <div class="spinner-border text-primary" role="status"></div>
        <p class="mt-2 text-muted">Sincronizando pedidos...</p>
      </div>`;

    const pedidosFiltrados = state.pedidosAtivos.filter((pedido) => {
      const origemOk =
        window.currentOriginFilter === "todos" ||
        String(pedido.origem).toLowerCase() === window.currentOriginFilter;
      const statusOk =
        window.currentStatusFilter === "todos" ||
        String(pedido.status).toLowerCase() === window.currentStatusFilter;
      return origemOk && statusOk;
    });

    if (pedidosFiltrados.length === 0) {
      selectors.containerCards.innerHTML = `<p class="text-center text-muted py-5">Nenhum pedido encontrado.</p>`;
      return;
    }

    selectors.containerCards.innerHTML = pedidosFiltrados
      .map((pedido) => {
        const itensHtml = pedido.itens.length
          ? pedido.itens.map((item) => renderItemPedidoLinha(item, pedido)).join("")
          : '<li class="pedido-item-line pedido-item-line--empty">Nenhum item</li>';

        const resumoTexto = getResumoItens(pedido);
        const podeEditarPedido = pedido.status !== "cancelado";
        const statusLabel = statusLabels[pedido.status] || pedido.status;
        const statusClass =
          statusClasses[pedido.status] || "status-badge--default";
        const podeModificar = !["concluido", "cancelado"].includes(
          pedido.status,
        );
        const podeImprimir = pedido.status === "pendente";

        return `
          <article class="card_pedido pedido-card mb-3 tipo_${pedido.origem}">
            <div class="pedido-card__header">
              <div class="pedido-card__title-wrap">
                <p class="pedido-card__eyebrow">${safeText(pedido.local_label || pedido.origem)}</p>
                <h3>${safeText(getOrderTitle(pedido))}</h3>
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
              ${podeEditarPedido ? `<button type="button" class="pedido-card__quick-add btn-abrir-pdv" data-id="${pedido.id_pedido}" aria-label="Adicionar itens ao pedido" title="Adicionar itens ao pedido"><i class="fa-solid fa-circle-plus"></i></button>` : ""}
            </div>

            <div class="pedido-card__actions">
              ${podeImprimir ? `<button class="btn btn-light border btn-imprimir" data-id="${pedido.id_pedido}" data-action="imprimir" aria-label="Imprimir pedido" title="Imprimir e enviar para produção"><i class="fa-solid fa-print"></i></button>` : ""}
              ${podeModificar ? `<button class="btn btn-light border btn-excluir" data-id="${pedido.id_pedido}" data-action="excluir" aria-label="Excluir pedido" title="Excluir pedido"><i class="fa-solid fa-xmark"></i></button>` : ""}
              <button class="btn btn-light border" data-bs-toggle="collapse" data-bs-target="#detalhes_${pedido.id_pedido}" aria-label="Ver detalhes" title="Ver detalhes"><i class="fa-solid fa-chevron-down"></i></button>
            </div>

            <div class="collapse pedido-card__details" id="detalhes_${pedido.id_pedido}">
              <div class="small text-secondary">
                <div class="mb-2"><span class="pedido-card__detail-label">Itens do pedido:</span></div>
                <ul class="pedido-card__detail-list">${itensHtml}</ul>
                <div class="mb-2"><span class="pedido-card__detail-label">Observações:</span> ${safeText(pedido.observacoes || "Sem observações")}</div>
                ${pedido.desconto > 0 ? `<div class="pedido-card__detail-price" style="color:#dc3545">
                  <span>Desconto</span>
                  <strong>- R$ ${formatMoney(pedido.desconto)}</strong>
                </div>` : ""}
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
    if (!selectors.containerCards) {
      return;
    }

    try {
      const response = await requestJson(
        `${window.URL_API_PEDIDOS}?acao=listar`,
        {
          method: "GET",
        },
      );

      if (!response.success) {
        showToast(
          response.message || "Não foi possível carregar os pedidos.",
          "erro",
        );
        return;
      }

      const pedidos = Array.isArray(response.dados?.pedidos)
        ? response.dados.pedidos.map((pedido) => normalizePedido(pedido))
        : [];

      state.pedidosAtivos = pedidos;
      renderOrders();
    } catch (error) {
      console.error("Erro ao carregar pedidos:", error);
      showToast("Falha ao sincronizar pedidos.", "erro");
    }
  }

  function loadLocations() {
    if (!window.URL_API_MESAS_BALCOES) {
      return;
    }

    requestJson(`${window.URL_API_MESAS_BALCOES}?acao=listar_todos`, {
      method: "GET",
    })
      .then((response) => {
        if (!response.success) {
          showToast(
            response.message || "Não foi possível carregar mesas e balcões.",
            "erro",
          );
          return;
        }

        const mesas = Array.isArray(response.dados?.mesas)
          ? response.dados.mesas
          : [];
        const balcoes = Array.isArray(response.dados?.balcoes)
          ? response.dados.balcoes
          : [];

        const renderOptions = (selectEl, itens, placeholder) => {
          if (!selectEl) {
            return;
          }

          selectEl.innerHTML = "";
          const placeholderOption = document.createElement("option");
          placeholderOption.value = "";
          placeholderOption.textContent = placeholder;
          selectEl.appendChild(placeholderOption);

          itens.forEach((item) => {
            const option = document.createElement("option");
            option.value = item.id_mesa || item.id_balcao || "";
            option.textContent = item.numero_mesa || item.nome_balcao || "";
            selectEl.appendChild(option);
          });
        };

        renderOptions(selectors.mesaSelect, mesas, "Selecione a mesa");
        renderOptions(selectors.balcaoSelect, balcoes, "Selecione o balcão");
      })
      .catch(() => {
        showToast("Falha ao carregar mesas e balcões.", "erro");
      });
  }

  function toggleOrigem() {
    const origem = selectors.origemSelect?.value || "balcao";

    const exibir = {
      mesa: ["campo_mesa", "campo_cliente_rapido"],
      balcao: ["campo_balcao", "campo_cliente_rapido"],
      delivery: ["campo_delivery"],
    };

    [
      "campo_mesa",
      "campo_balcao",
      "campo_delivery",
      "campo_cliente_rapido",
    ].forEach((id) => {
      const el = document.getElementById(id);
      if (!el) {
        return;
      }
      el.style.display = exibir[origem]?.includes(id) ? "block" : "none";
    });
  }

  function clearNovoPedidoForm() {
    if (!selectors.modalNovoPedidoEl) {
      return;
    }

    selectors.origemSelect.value = "balcao";
    selectors.mesaSelect.value = "";
    selectors.balcaoSelect.value = "";
    selectors.nomeCliente.value = "";
    selectors.telefoneCliente.value = "";
    selectors.ruaCliente.value = "";
    selectors.numeroCliente.value = "";
    selectors.bairroCliente.value = "";
    selectors.complementoCliente.value = "";
    selectors.referenciaCliente.value = "";
    selectors.formaPagamento.value = "";
    selectors.taxaEntrega.value = "0";
    selectors.observacoesPedido.value = "";
    selectors.clienteRapido.value = "";
    toggleOrigem();
  }

  async function createPedido() {
    const origem = selectors.origemSelect?.value || "balcao";

    if (
      !selectors.origemSelect ||
      !selectors.mesaSelect ||
      !selectors.balcaoSelect
    ) {
      return;
    }

    if (origem === "mesa" && !selectors.mesaSelect.value) {
      showToast("Selecione uma mesa para continuar.", "erro");
      return;
    }

    if (origem === "balcao" && !selectors.balcaoSelect.value) {
      showToast("Selecione um balcão para continuar.", "erro");
      return;
    }

    if (origem === "delivery") {
      const camposObrigatorios = [
        selectors.nomeCliente,
        selectors.telefoneCliente,
        selectors.ruaCliente,
        selectors.numeroCliente,
        selectors.bairroCliente,
      ];

      const valido = camposObrigatorios.every(
        (input) => input && input.value.trim(),
      );
      if (!valido) {
        showToast("Preencha os campos obrigatórios do delivery.", "erro");
        return;
      }
    }

    const payload = {
      origem,
      id_mesa: origem === "mesa" ? Number(selectors.mesaSelect.value) : null,
      id_balcao:
        origem === "balcao" ? Number(selectors.balcaoSelect.value) : null,
      identificador_mesa:
        origem === "mesa"
          ? selectors.mesaSelect.options[selectors.mesaSelect.selectedIndex]
              ?.textContent || ""
          : null,
      taxa_entrega: Number(selectors.taxaEntrega?.value || 0),
      desconto: (function() {
        const sel = selectors.pdvDescontoSelect;
        const subtotal = calcularNumeroSubtotal();
        if (!sel || !sel.value || !subtotal) return 0;
        const parts = sel.value.split('|');
        const tipo = parts[1];
        const valor = parseFloat(parts[2]) || 0;
        return tipo === 'porcentagem' ? +(subtotal * (valor / 100)).toFixed(2) : Math.min(valor, subtotal);
      })(),
      observacoes: selectors.observacoesPedido?.value || "",
      forma_pagamento: selectors.formaPagamento?.value || "",
      cliente_rapido: {
        nome:
          selectors.clienteRapido?.value?.trim() ||
          selectors.nomeCliente?.value?.trim() ||
          "Cliente",
        telefone: selectors.telefoneCliente?.value?.trim() || "",
        rua: selectors.ruaCliente?.value?.trim() || "",
        numero: selectors.numeroCliente?.value?.trim() || "",
        bairro: selectors.bairroCliente?.value?.trim() || "",
        complemento: selectors.complementoCliente?.value?.trim() || "",
        referencia: selectors.referenciaCliente?.value?.trim() || "",
      },
    };

    if (origem !== "delivery") {
      payload.cliente_rapido = {
        nome: selectors.clienteRapido?.value?.trim() || "Cliente",
        telefone: "",
        rua: "",
        numero: "",
        bairro: "",
        complemento: "",
        referencia: "",
      };
    }

    if (selectors.btnConfirmarNovoPedido) {
      selectors.btnConfirmarNovoPedido.disabled = true;
      selectors.btnConfirmarNovoPedido.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Criando...';
    }

    try {
      const response = await requestJson(
        `${window.URL_API_PEDIDOS}?acao=criar`,
        {
          method: "POST",
          body: payload,
        },
      );

      if (!response.success) {
        showToast(
          response.message || "Não foi possível criar o pedido.",
          "erro",
        );
        return;
      }

      const idPedido = response.dados?.id_pedido;
      if (!idPedido) {
        showToast(
          "Pedido criado, mas não foi possível identificar o ID.",
          "erro",
        );
        return;
      }

      state.currentOrderId = Number(idPedido);
      showToast("Pedido criado com sucesso.", "sucesso");
      clearNovoPedidoForm();

      if (state.modalNovoPedido) {
        state.modalNovoPedido.hide();
      }

      state.selectedItems = {};
      updatePdvSummary();
      openPdvModal();
      await loadOrders();
    } catch (error) {
      console.error("Erro ao criar pedido:", error);
      showToast("Falha ao criar pedido.", "erro");
    } finally {
      if (selectors.btnConfirmarNovoPedido) {
        selectors.btnConfirmarNovoPedido.disabled = false;
        selectors.btnConfirmarNovoPedido.innerHTML =
          '<i class="fa-solid fa-plus me-2"></i><span>Criar</span>';
      }
    }
  }

  function normalizeProductImageUrl(value) {
    let g = String(value || "").trim();

    if (!g) {
      return window.URL_SEM_FOTO || "";
    }

    if (/^https?:\/\//i.test(g) || g.startsWith("data:")) {
      return g;
    }

    if (g.charAt(0) === "/") {
      return g;
    }

    g = g
      .replace(/^\.\.\//g, "")
      .replace(/\\/g, "/")
      .replace(/^\//, "");

    if (g.indexOf("assets/uploads/") === 0) {
      g = "recursos/uploads/" + g.slice("assets/uploads/".length);
    }

    const base = String(window.APP_BASE || "").replace(/\/$/, "");
    const path = base ? `${base}/${g}` : `/${g}`;

    return path;
  }

  function getAdicionaisDoProduto(product) {
    const adicionais = Array.isArray(state.adicionais) ? state.adicionais : [];
    return adicionais.filter(
      (adicional) =>
        String(adicional.id_categoria) === String(product.id_categoria) ||
        Number(adicional.id_categoria) === Number(product.id_categoria),
    );
  }

  function buildSelectionKey(productId, adicionais = []) {
    const extraKey = normalizeSelectedAdicionais(adicionais)
      .map((adicional) => `${adicional.id_adicional}:${adicional.quantidade}`)
      .sort()
      .join("|");
    return `${productId}::${extraKey}`;
  }

  function getQuantidadeSelecionadaProduto(productId) {
    return Object.values(state.selectedItems).reduce((total, item) => {
      return String(item.id) === String(productId)
        ? total + Number(item.quantity || 0)
        : total;
    }, 0);
  }

  function formatProductCard(item) {
    const preco = formatMoney(item.preco || 0);
    const imagem = normalizeProductImageUrl(
      item.url_imagem || item.imagem || "",
    );
    const possuiImagem = Boolean(imagem);
    const quantidadeSelecionada = getQuantidadeSelecionadaProduto(item.id_item);

    return `
      <article class="pdv-product-card ${quantidadeSelecionada ? "pdv-product-card--selected" : ""}">
        <div class="pdv-product-card__media">
          ${possuiImagem ? `<img src="${imagem}" alt="${safeText(item.nome)}" onerror="this.onerror=null;this.src='${window.URL_SEM_FOTO || ""}';">` : `<i class="fa-solid fa-utensils pdv-product-card__media-icon"></i>`}
          ${quantidadeSelecionada ? `<span class="pdv-product-card__badge">${quantidadeSelecionada} no pedido</span>` : ""}
        </div>

        <div class="pdv-product-card__content">
          <div class="pdv-product-card__header">
            <div class="pdv-product-card__title-wrap">
              <p class="pdv-product-card__name">${safeText(item.nome)}</p>
              <span class="pdv-product-card__category">${safeText(item.nome_categoria || "Categoria")}</span>
            </div>
            <strong class="pdv-product-card__price">R$ ${preco}</strong>
          </div>

          <div class="pdv-product-card__footer">
            <span class="pdv-product-card__qty">${quantidadeSelecionada ? `${quantidadeSelecionada} selecionado${quantidadeSelecionada > 1 ? "s" : ""}` : "Disponível"}</span>
            <button
              type="button"
              class="pdv-product-card__add-btn btn-add-produto"
              data-product-id="${item.id_item}"
              data-product-name="${encodeURIComponent(item.nome)}"
              data-product-price="${item.preco || 0}"
              aria-label="Adicionar ${safeText(item.nome)}"
              title="Adicionar ${safeText(item.nome)}"
            >
              <i class="fa-solid fa-plus"></i>
            </button>
          </div>
        </div>
      </article>`;
  }

  function calcularNumeroSubtotal() {
    return Object.values(state.selectedItems).reduce((total, item) => {
      const extrasTotal = Array.isArray(item.adicionais)
        ? item.adicionais.reduce(
            (extraSum, adicional) =>
              extraSum +
              Number(adicional.valor_adicional || 0) *
                Number(adicional.quantidade || 1),
            0,
          )
        : 0;
      const precoBase = Number(item.preco || 0) + Number(item.valor_combo || 0);
      return total + (precoBase + extrasTotal) * Number(item.quantity);
    }, 0);
  }

  function updatePdvSummary() {
    const items = Object.values(state.selectedItems);
    const subtotal = calcularNumeroSubtotal();

    if (!selectors.pdvSelecionados) {
      return;
    }

    if (items.length === 0) {
      selectors.pdvSelecionados.innerHTML = `
        <div class="pdv-empty-state">
          <div class="pdv-empty-state__icon">
            <i class="fa-solid fa-basket-shopping"></i>
          </div>
          <h3>Nenhum item selecionado</h3>
          <p>Adicione produtos do catálogo para montar o pedido.</p>
        </div>`;
    } else {
      selectors.pdvSelecionados.innerHTML = items
        .map(
          (item) => {
            const ehCombo = Number(item.eh_combo || 0);
            const comboTag = ehCombo ? ' <span class="badge bg-warning text-dark" style="font-size:0.6rem;">COMBO</span>' : "";
            const adicionaisResumo = Array.isArray(item.adicionais) && item.adicionais.length
              ? `<div class="pdv-summary-item--addons">${item.adicionais
                  .map(
                    (adicional) =>
                      `<span>${safeText(adicional.nome_adicional || "Adicional")} + R$ ${formatMoney(adicional.valor_adicional || 0)}</span>`,
                  )
                  .join("")}</div>`
              : "";
            const obsResumo = item.observacoes
              ? `<div class="pdv-summary-item--obs">${safeText(item.observacoes)}</div>`
              : "";

            return `
            <div class="pdv-summary-item">
              <div class="pdv-summary-item--header">
                <div>
                  <p class="pdv-summary-item--name">${safeText(item.nome)}${comboTag}</p>
                  ${adicionaisResumo}
                  ${obsResumo}
                </div>
                <button
                  type="button"
                  class="pdv-summary-item--remove btn-remove-item"
                  data-selection-key="${item.key}"
                  aria-label="Remover ${safeText(item.nome)}"
                >
                  <i class="fa-solid fa-xmark"></i>
                </button>
              </div>
              <div class="pdv-summary-item--qty">
                <button
                  type="button"
                  class="pdv-qty-btn btn-adjust-qty"
                  data-selection-key="${item.key}"
                  data-step="-1"
                  aria-label="Diminuir quantidade"
                >
                  −
                </button>
                <span class="pdv-qty-display">${item.quantity}</span>
                <button
                  type="button"
                  class="pdv-qty-btn btn-adjust-qty"
                  data-selection-key="${item.key}"
                  data-step="1"
                  aria-label="Aumentar quantidade"
                >
                  +
                </button>
              </div>
              <div class="d-flex justify-content-between align-items-center">
                <span class="small text-muted">Preço unitário</span>
                <strong class="pdv-summary-item--price">R$ ${formatMoney(Number(item.preco) + Number(item.valor_combo || 0))}</strong>
              </div>
            </div>`;
          },
        )
        .join("");
    }

    if (selectors.pdvSubtotal) {
      selectors.pdvSubtotal.textContent = formatMoney(subtotal);
    }

    let descontoValor = 0;
    if (selectors.pdvDescontoSelect) {
      const val = selectors.pdvDescontoSelect.value;
      if (val) {
        const parts = val.split('|');
        const tipo = parts[1];
        const valor = parseFloat(parts[2]) || 0;
        if (tipo === 'porcentagem') {
          descontoValor = subtotal * (valor / 100);
        } else {
          descontoValor = Math.min(valor, subtotal);
        }
      }
    }

    if (selectors.pdvDesconto) {
      selectors.pdvDesconto.textContent = formatMoney(descontoValor);
    }

    if (selectors.pdvTotal) {
      selectors.pdvTotal.textContent = formatMoney(subtotal - descontoValor);
    }

    if (selectors.pdvGrid) {
      filterProducts();
    }
  }

  function normalizeSelectedAdicionais(adicionais = []) {
    return adicionais
      .filter((adicional) => Number(adicional.id_adicional || 0) > 0)
      .map((adicional) => ({
        id_adicional: Number(adicional.id_adicional),
        nome_adicional: adicional.nome_adicional || "Adicional",
        valor_adicional: Number(adicional.valor_adicional || 0),
        quantidade: Number(adicional.quantidade || 1),
      }));
  }

  function addProductToSelection(product, adicionais = [], combo = {}, observacoes = "") {
    const id = String(product.id_item);
    const extras = normalizeSelectedAdicionais(adicionais);
    const eh_combo = combo.eh_combo || false;
    const valor_combo = eh_combo ? Number(combo.valor_combo || 0) : 0;
    const obsKey = observacoes ? `::obs:${observacoes}` : "";
    const key = buildSelectionKey(id, extras) + (eh_combo ? "::combo" : "") + obsKey;

    if (!state.selectedItems[key]) {
      state.selectedItems[key] = {
        key,
        id,
        nome: product.nome,
        preco: Number(product.preco || 0),
        quantity: 1,
        adicionais: extras,
        eh_combo: eh_combo ? 1 : 0,
        valor_combo: valor_combo,
        observacoes,
      };
    } else {
      state.selectedItems[key].quantity += 1;
    }

    updatePdvSummary();
  }

  function renderProductDetailsModal(product) {
    const adicionaisCategoria = getAdicionaisDoProduto(product);

    if (!selectors.pdvDetalhesConteudo) {
      addProductToSelection(product);
      return;
    }

    const comboValorPadrao = 5.00;

    selectors.pdvDetalhesConteudo.innerHTML = `
      <div class="mb-3">
        <div class="small text-muted mb-1">Produto</div>
        <h6 class="mb-1">${safeText(product.nome)}</h6>
        <p class="mb-0 text-muted">${safeText(product.descricao || "Selecione os adicionais desejados para este item.")}</p>
      </div>
      <div class="mb-2">
        <div class="small text-muted mb-2">Preço base</div>
        <strong class="text-primary">R$ ${formatMoney(product.preco || 0)}</strong>
      </div>
      <div class="mb-3">
        <label class="pdv-addon-option" style="border-left: 3px solid var(--cor-principal);">
          <input type="checkbox" id="pdv_combo_checkbox" data-valor-combo="${comboValorPadrao}">
          <span class="pdv-addon-option__text">
            <strong>Transformar em Combo</strong>
            <small class="text-muted">+ R$ ${formatMoney(comboValorPadrao)} (acompanhamento + bebida)</small>
          </span>
        </label>
      </div>
      ${
        adicionaisCategoria.length > 0
          ? `
        <div class="pdv-details-adicionais">
          <div>
            <div class="small text-muted mb-1">Adicionais opcionais</div>
            <p class="mb-0 small text-muted">Marque os extras que deseja adicionar ao produto.</p>
          </div>
          ${adicionaisCategoria
            .map((adicional) => `
                <label class="pdv-addon-option">
                  <input type="checkbox"
                    class="pdv-addon-checkbox"
                    data-id="${adicional.id_adicional}"
                    data-name="${safeText(adicional.nome_adicional || 'Adicional')}"
                    data-price="${Number(adicional.valor_adicional || 0)}">
                  <span class="pdv-addon-option__text">
                    <strong>${safeText(adicional.nome_adicional || 'Adicional')}</strong>
                    <small class="text-muted">+ R$ ${formatMoney(adicional.valor_adicional || 0)}</small>
                  </span>
                </label>`,
            )
            .join("")}
        </div>`
          : `
        <div class="alert alert-light border mb-0">
          <i class="fa-solid fa-circle-info me-2"></i>
          Este produto não possui adicionais cadastrados para a categoria selecionada.
        </div>`
      }
      <div class="mb-0">
        <label class="small text-muted mb-1" for="pdv_item_observacao">Observação para este item</label>
        <textarea id="pdv_item_observacao" class="form-control" rows="2" placeholder="Ex: Sem cebola, bem passado, etc." maxlength="255"></textarea>
      </div>
    `;

    if (state.modalDetalhesPdv) {
      state.modalDetalhesPdv.show();
    }
  }

  function getComboDetalhes() {
    if (!selectors.pdvDetalhesConteudo) {
      return { eh_combo: false, valor_combo: 0 };
    }
    const checkbox = selectors.pdvDetalhesConteudo.querySelector("#pdv_combo_checkbox");
    if (!checkbox || !checkbox.checked) {
      return { eh_combo: false, valor_combo: 0 };
    }
    return {
      eh_combo: true,
      valor_combo: Number(checkbox.dataset.valorCombo || 0),
    };
  }

  function getCheckedAdicionais() {
    if (!selectors.pdvDetalhesConteudo) {
      return [];
    }

    return Array.from(
      selectors.pdvDetalhesConteudo.querySelectorAll(
        ".pdv-addon-checkbox:checked",
      ),
    ).map((checkbox) => ({
      id_adicional: Number(checkbox.dataset.id || 0),
      nome_adicional: checkbox.dataset.name || "Adicional",
      valor_adicional: Number(checkbox.dataset.price || 0),
      quantidade: 1,
    }));
  }

  function confirmPdvDetalhes() {
    if (!state.pendingProduct) {
      return;
    }

    const adicionais = getCheckedAdicionais();
    const combo = getComboDetalhes();
    const obsEl = selectors.pdvDetalhesConteudo?.querySelector("#pdv_item_observacao");
    const observacoes = obsEl?.value?.trim() || "";
    addProductToSelection(state.pendingProduct, adicionais, combo, observacoes);
    state.pendingProduct = null;

    if (state.modalDetalhesPdv) {
      state.modalDetalhesPdv.hide();
    }
  }

  function filterProducts() {
    if (!selectors.pdvGrid) {
      return;
    }

    const query = (selectors.pdvBusca?.value || "").toLowerCase().trim();
    const activeCategory =
      selectors.pdvCategorias
        ?.querySelector(".active")
        ?.getAttribute("data-category") || "";
    const produtosFiltrados = state.produtos.filter((produto) => {
      const categoriaOk =
        !activeCategory ||
        String(produto.nome_categoria || "").toLowerCase() === activeCategory;
      const buscaOk =
        !query ||
        String(produto.nome || "")
          .toLowerCase()
          .includes(query);
      return categoriaOk && buscaOk;
    });

    selectors.pdvGrid.innerHTML = produtosFiltrados.length
      ? produtosFiltrados.map((produto) => formatProductCard(produto)).join("")
      : `
        <div class="pdv-empty-state pdv-empty-state--wide">
          <div class="pdv-empty-state__icon">
            <i class="fa-solid fa-magnifying-glass"></i>
          </div>
          <h3>Nenhum produto encontrado</h3>
          <p>Tente buscar por outro termo ou trocar a categoria selecionada.</p>
        </div>`;
  }

  function renderCategories() {
    if (!selectors.pdvCategorias) {
      return;
    }

    const categorias = [
      "",
      ...new Set(state.produtos.map((produto) => produto.nome_categoria || "")),
    ];

    selectors.pdvCategorias.innerHTML = categorias
      .map((categoria) => {
        const label = categoria || "Todos";
        const icon = categoria ? "fa-tag" : "fa-utensils";
        const active = !categoria ? "active" : "";
        return `<button type="button" class="pdv-category-btn ${active}" data-category="${String(categoria).toLowerCase()}">
          <i class="fa-solid ${icon}"></i>
          <span>${safeText(label)}</span>
        </button>`;
      })
      .join("");

    selectors.pdvCategorias
      .querySelectorAll(".pdv-category-btn")
      .forEach((button) => {
        button.addEventListener("click", () => {
          selectors.pdvCategorias
            .querySelectorAll(".pdv-category-btn")
            .forEach((item) => item.classList.remove("active"));
          button.classList.add("active");
          filterProducts();
        });
      });
  }

  async function loadCatalog() {
    if (!window.URL_API_ITENS) {
      return;
    }

    try {
      const response = await requestJson(
        `${window.URL_API_ITENS}?acao=listar_itens`,
        {
          method: "GET",
        },
      );

      if (!response.success) {
        showToast(
          response.message || "Não foi possível carregar o catálogo.",
          "erro",
        );
        return;
      }

      state.produtos = Array.isArray(response.dados?.itens)
        ? response.dados.itens
        : [];
      await loadAdicionais();
      renderCategories();
      filterProducts();
    } catch (error) {
      console.error("Erro ao carregar catálogo:", error);
      showToast("Falha ao carregar o catálogo.", "erro");
    }
  }

  async function loadAdicionais() {
    if (!window.URL_API_ADICIONAIS) {
      state.adicionais = [];
      return;
    }

    try {
      const response = await requestJson(
        `${window.URL_API_ADICIONAIS}?acao=listar_adicionais`,
        {
          method: "GET",
        },
      );

      if (!response.success) {
        state.adicionais = [];
        return;
      }

      state.adicionais = Array.isArray(response.dados?.adicionais)
        ? response.dados.adicionais
        : [];
    } catch (error) {
      console.error("Erro ao carregar adicionais:", error);
      state.adicionais = [];
    }
  }

  let stateDescontos = [];

  async function loadDiscounts() {
    if (!window.URL_API_DESCONTOS || !selectors.pdvDescontoSelect) {
      return;
    }
    try {
      const response = await requestJson(
        `${window.URL_API_DESCONTOS}?acao=listar`,
        { method: "GET" },
      );
      stateDescontos = response.success && Array.isArray(response.dados?.descontos)
        ? response.dados.descontos.filter(d => d.ativo == 1)
        : [];
      selectors.pdvDescontoSelect.innerHTML =
        '<option value="">Sem desconto</option>' +
        stateDescontos.map(d => {
          const label = d.codigo_desconto
            ? `${d.nome_promocao} (${d.codigo_desconto})`
            : d.nome_promocao;
          const value = d.tipo_desconto === 'porcentagem'
            ? `%${d.valor}`
            : `R$${d.valor}`;
          return `<option value="${d.id_desconto}|${d.tipo_desconto}|${d.valor}">${label} — ${d.tipo_desconto === 'porcentagem' ? `${d.valor}%` : `R$ ${parseFloat(d.valor).toFixed(2)}`}</option>`;
        }).join('');
    } catch (error) {
      console.error("Erro ao carregar descontos:", error);
    }
  }

  async function addSelectedItems() {
    if (!state.currentOrderId) {
      showToast("Nenhum pedido selecionado para receber itens.", "erro");
      return;
    }

    const produtosSelecionados = Object.values(state.selectedItems);
    if (produtosSelecionados.length === 0) {
      showToast("Selecione ao menos um item para adicionar.", "erro");
      return;
    }

    if (selectors.btnConfirmarAdicaoItens) {
      selectors.btnConfirmarAdicaoItens.disabled = true;
      selectors.btnConfirmarAdicaoItens.innerHTML =
        '<span class="spinner-border spinner-border-sm me-2" role="status"></span> Adicionando...';
    }

    try {
      for (const item of produtosSelecionados) {
        if (item.id_item_pedido) {
          continue;
        }

        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=adicionar_item`,
          {
            method: "POST",
            body: {
              id_pedido: state.currentOrderId,
              id_item: Number(item.id),
              quantidade: Number(item.quantity),
              eh_combo: Number(item.eh_combo || 0),
              valor_combo: Number(item.valor_combo || 0),
              observacoes: item.observacoes || "",
              adicionais: (item.adicionais || []).map((adicional) => ({
                id_adicional: Number(adicional.id_adicional),
                quantidade:
                  Number(adicional.quantidade || 1) * Number(item.quantity || 1),
              })),
            },
          },
        );

        if (!response.success) {
          showToast(
            response.message || `Não foi possível adicionar ${item.nome}.`,
            "erro",
          );
          return;
        }
      }

      showToast("Itens adicionados ao pedido.", "sucesso");
      state.selectedItems = {};
      updatePdvSummary();
      if (state.modalPdv) {
        state.modalPdv.hide();
      }
      await loadOrders();
    } catch (error) {
      console.error("Erro ao adicionar itens:", error);
      showToast("Falha ao adicionar itens ao pedido.", "erro");
    } finally {
      if (selectors.btnConfirmarAdicaoItens) {
        selectors.btnConfirmarAdicaoItens.disabled = false;
        selectors.btnConfirmarAdicaoItens.innerHTML =
          '<i class="fa-solid fa-check me-2"></i><span>Adicionar itens</span>';
      }
    }
  }

  async function loadOrderForEdit(pedidoId) {
    try {
      const response = await requestJson(
        `${window.URL_API_PEDIDOS}?acao=detalhe&id=${pedidoId}`,
        { method: "GET" },
      );

      if (!response.success || !response.dados?.pedido) {
        showToast(
          response.message || "Não foi possível carregar o pedido.",
          "erro",
        );
        return false;
      }

      const pedido = normalizePedido(response.dados.pedido);
      state.selectedItems = {};

      for (const item of pedido.itens) {
        const id = String(item.id_item);
        const extras = normalizeSelectedAdicionais(item.adicionais);
        const eh_combo = Number(item.eh_combo || 0);
        const valor_combo = Number(item.valor_combo || 0);
        const key = buildSelectionKey(id, extras) + (eh_combo ? "::combo" : "");

        if (state.selectedItems[key]) {
          state.selectedItems[key].quantity += Number(item.quantidade || 1);
        } else {
          state.selectedItems[key] = {
            key,
            id,
            nome: item.nome,
            preco: Number(item.preco_unitario || 0),
            quantity: Number(item.quantidade || 1),
            adicionais: extras,
            eh_combo,
            valor_combo,
            id_item_pedido: Number(item.id_item_pedido || 0),
            observacoes: item.observacoes || "",
          };
        }
      }

      updatePdvSummary();
      return true;
    } catch (error) {
      console.error("Erro ao carregar pedido para edição:", error);
      showToast("Falha ao carregar dados do pedido.", "erro");
      return false;
    }
  }

  function openPdvModal() {
    if (!state.modalPdv) {
      return;
    }

    state.modalPdv.show();
  }

  function attachCardActions() {
    const container = selectors.containerCards;
    if (!container) {
      return;
    }

    container.onclick = async (event) => {
      const button = event.target.closest("button[data-id]");
      if (!button) {
        return;
      }

      const pedidoId = Number(button.dataset.id);

      if (button.classList.contains("btn-ajustar-item-pedido")) {
        const quantidade = Number(button.dataset.quantidade || 1);
        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=atualizar_quantidade_item`,
          {
            method: "POST",
            body: {
              id_item_pedido: pedidoId,
              quantidade,
            },
          },
        );

        if (response.success) {
          showToast("Quantidade atualizada.", "sucesso");
          await loadOrders();
        } else {
          showToast(
            response.message || "Nao foi possivel atualizar o item.",
            "erro",
          );
        }
        return;
      }

      if (button.classList.contains("btn-remover-item-pedido")) {
        const confirmed = await window.uiConfirm(
          "Remover este item do pedido?",
          "Remover item",
        );
        if (!confirmed) {
          return;
        }

        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=remover_item`,
          {
            method: "POST",
            body: {
              id_item_pedido: pedidoId,
            },
          },
        );

        if (response.success) {
          showToast("Item removido.", "sucesso");
          await loadOrders();
        } else {
          showToast(
            response.message || "Nao foi possivel remover o item.",
            "erro",
          );
        }
        return;
      }

      if (button.classList.contains("btn-abrir-pdv")) {
        state.currentOrderId = pedidoId;
        await loadOrderForEdit(pedidoId);
        openPdvModal();
        return;
      }

      if (button.dataset.action === "finalizar") {
        const confirmed = await window.uiConfirm(
          "Deseja finalizar este pedido e mover para o histórico?",
          "Finalizar pedido",
        );
        if (!confirmed) {
          return;
        }

        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=concluir`,
          {
            method: "POST",
            body: { id_pedido: pedidoId },
          },
        );

        if (response.success) {
          showToast("Pedido concluído.", "sucesso");
          await loadOrders();
        } else {
          showToast(
            response.message || "Não foi possível concluir o pedido.",
            "erro",
          );
        }
        return;
      }

      if (button.dataset.action === "imprimir") {
        const pedido = state.pedidosAtivos.find(
          (item) => Number(item.id_pedido) === pedidoId,
        );
        if (!pedido) {
          showToast("Pedido não encontrado.", "erro");
          return;
        }

        const confirmed = await window.uiConfirm(
          "Deseja imprimir este pedido e enviar para produção?",
          "Imprimir pedido",
        );
        if (!confirmed) {
          return;
        }

        const printed = printOrder(pedido);
        if (!printed) {
          return;
        }

        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=atualizar_status`,
          {
            method: "POST",
            body: { id_pedido: pedidoId, status: 2 },
          },
        );

        if (response.success) {
          showToast("Pedido impresso e enviado para produção.", "sucesso");
          state.pedidosAtivos = state.pedidosAtivos.filter(
            (item) => Number(item.id_pedido) !== pedidoId,
          );
          renderOrders();
          setTimeout(() => {
            window.location.href =
              window.APP_BASE + "publico/painel/operacoes.php";
          }, 800);
        } else {
          showToast(
            response.message ||
              "Não foi possível atualizar o status do pedido.",
            "erro",
          );
        }
        return;
      }

      if (button.dataset.action === "excluir") {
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
            body: { id_pedido: pedidoId },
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
        return;
      }

      if (button.dataset.action === "cozinha") {
        const pedido = state.pedidosAtivos.find(
          (item) => Number(item.id_pedido) === pedidoId,
        );
        if (!pedido) {
          showToast("Pedido não encontrado.", "erro");
          return;
        }

        let novoStatus = null;
        let label = "Mover para próxima etapa";

        if (pedido.status === "pendente") {
          novoStatus = "em_preparo";
          label = "Enviar para preparo";
        } else if (pedido.status === "em_preparo") {
          novoStatus = "em_entrega";
          label = "Pronto para entrega";
        } else if (pedido.status === "em_entrega") {
          const confirmed = await window.uiConfirm(
            "O pedido está em entrega. Deseja finalizar agora?",
            "Finalizar pedido",
          );
          if (!confirmed) {
            return;
          }
          const response = await requestJson(
            `${window.URL_API_PEDIDOS}?acao=concluir`,
            {
              method: "POST",
              body: { id_pedido: pedidoId },
            },
          );
          if (response.success) {
            showToast("Pedido concluído.", "sucesso");
            await loadOrders();
          } else {
            showToast(
              response.message || "Não foi possível concluir o pedido.",
              "erro",
            );
          }
          return;
        }

        if (!novoStatus) {
          return;
        }

        const confirmed = await window.uiConfirm(label, "Atualizar status");
        if (!confirmed) {
          return;
        }

        const response = await requestJson(
          `${window.URL_API_PEDIDOS}?acao=atualizar_status`,
          {
            method: "POST",
            body: { id_pedido: pedidoId, status: novoStatus },
          },
        );

        if (response.success) {
          showToast(
            `Pedido atualizado para ${statusLabels[novoStatus]}.`,
            "sucesso",
          );
          await loadOrders();
        } else {
          showToast(
            response.message || "Não foi possível atualizar o status.",
            "erro",
          );
        }
        return;
      }
    };
  }

  function bindPdvEvents() {
    if (!selectors.pdvGrid) {
      return;
    }

    selectors.pdvGrid.onclick = async (event) => {
      const btn = event.target.closest(".btn-add-produto");
      if (!btn) {
        return;
      }

      const produto = state.produtos.find(
        (item) => String(item.id_item) === String(btn.dataset.productId),
      );
      if (!produto) {
        return;
      }

      if (getAdicionaisDoProduto(produto).length > 0) {
        state.pendingProduct = produto;
        renderProductDetailsModal(produto);
        return;
      }

      addProductToSelection(produto);
    };

    if (selectors.pdvSelecionados) {
      selectors.pdvSelecionados.onclick = (event) => {
        const removeBtn = event.target.closest(".btn-remove-item");
        if (removeBtn) {
          delete state.selectedItems[removeBtn.dataset.selectionKey];
          updatePdvSummary();
          return;
        }

        const adjustBtn = event.target.closest(".btn-adjust-qty");
        if (!adjustBtn) {
          return;
        }

        const id = adjustBtn.dataset.selectionKey;
        const step = Number(adjustBtn.dataset.step || 1);
        if (!state.selectedItems[id]) {
          return;
        }

        state.selectedItems[id].quantity = Math.max(
          1,
          state.selectedItems[id].quantity + step,
        );
        updatePdvSummary();
      };
    }

    if (selectors.pdvBusca) {
      selectors.pdvBusca.addEventListener("input", filterProducts);
    }
  }

  function bindModalEvents() {
    if (!selectors.modalNovoPedidoEl) {
      return;
    }

    selectors.origemSelect?.addEventListener("change", toggleOrigem);
    selectors.btnConfirmarNovoPedido?.addEventListener("click", createPedido);

    selectors.modalNovoPedidoEl.addEventListener(
      "hidden.bs.modal",
      clearNovoPedidoForm,
    );

    if (selectors.modalPdvEl) {
      state.modalPdv = new bootstrap.Modal(selectors.modalPdvEl);
      selectors.modalPdvEl.addEventListener("shown.bs.modal", () => {
        loadCatalog();
        loadDiscounts();
      });
      selectors.modalPdvEl.addEventListener("hidden.bs.modal", () => {
        state.selectedItems = {};
        updatePdvSummary();
      });
    }

    if (selectors.pdvDescontoSelect) {
      selectors.pdvDescontoSelect.addEventListener("change", updatePdvSummary);
    }

    if (selectors.modalDetalhesPdvEl) {
      state.modalDetalhesPdv = new bootstrap.Modal(
        selectors.modalDetalhesPdvEl,
      );
      selectors.modalDetalhesPdvEl.addEventListener("hidden.bs.modal", () => {
        state.pendingProduct = null;
      });
    }

    if (selectors.btnConfirmarDetalhesPdv) {
      selectors.btnConfirmarDetalhesPdv.addEventListener(
        "click",
        confirmPdvDetalhes,
      );
    }

    if (selectors.modalNovoPedidoEl) {
      state.modalNovoPedido = new bootstrap.Modal(selectors.modalNovoPedidoEl);
    }

    if (selectors.btnConfirmarAdicaoItens) {
      selectors.btnConfirmarAdicaoItens.addEventListener(
        "click",
        addSelectedItems,
      );
    }
  }

  function bindFilterEvents() {
    document.querySelectorAll(".filtro_header").forEach((filtro) => {
      filtro.addEventListener("click", () => {
        const tipo = filtro.getAttribute("data-filter-type") || "origem";
        const valor = filtro.getAttribute("data-filter-value") || "todos";

        document
          .querySelectorAll(`.filtro_header[data-filter-type="${tipo}"]`)
          .forEach((b) => b.classList.remove("active"));
        filtro.classList.add("active");

        if (tipo === "status") {
          window.currentStatusFilter = valor;
        } else {
          window.currentOriginFilter = valor;
        }

        renderOrders();
      });
    });
  }

  function updateTimers() {
    document.querySelectorAll(".timer-display").forEach((elemento) => {
      const diffInSeconds = Math.floor(
        (Date.now() - new Date(elemento.dataset.inicio).getTime()) / 1000,
      );
      elemento.textContent = formatTimer(diffInSeconds);

      if (diffInSeconds > 1800) {
        elemento.style.backgroundColor = "#fed7d7";
        elemento.style.color = "#c53030";
      }
    });
  }

  function init() {
    if (!selectors.containerCards) {
      return;
    }

    bindModalEvents();
    bindPdvEvents();
    bindFilterEvents();
    attachCardActions();
    toggleOrigem();
    loadLocations();
    loadOrders();

    setInterval(updateTimers, 1000);
    setInterval(loadOrders, 60000);
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", init);
  } else {
    init();
  }
})();
