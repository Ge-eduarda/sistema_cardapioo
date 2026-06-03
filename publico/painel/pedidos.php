<?php
require_once dirname(__DIR__, 2) . '/configuracao/verificar_sessao.php';
require_once dirname(__DIR__, 2) . '/configuracao/caminhos_da_aplicacao.php';
$css_files = [
    dirname(__DIR__, 2) . '/recursos/css/estilos.css',
    dirname(__DIR__, 2) . '/recursos/css/global-ui.css',
    dirname(__DIR__, 2) . '/recursos/css/paginas.css',
    dirname(__DIR__, 2) . '/recursos/css/utilities.css',
];
$css_version = max(array_map(static fn(string $path): int => filemtime($path) ?: 0, $css_files));
$pedidos_js_version = filemtime(dirname(__DIR__, 2) . '/recursos/js/pedidos.js') ?: time();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Pedidos — Sistema de Gerenciamento</title>
    <?php include dirname(__DIR__, 2) . '/componentes/pwa_head.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(url_da_aplicacao('recursos/css/estilos.css')) . '?v=' . $css_version; ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" crossorigin="anonymous"></script>
</head>
<body>

    <!-- Container oculto para impressão -->
    <div id="print_section"></div>

    <?php include dirname(__DIR__, 2) . '/componentes/nav.php'; ?>

    <main id="main_pedidos">
        <header id="header_pedidos" class="page-header page-header--with-actions">
            <div>
                <h2>Pedidos ativos</h2>
                <p class="page-subtitle">Gerencie os pedidos em andamento do estabelecimento.</p>
            </div>
            <section id="section_filtro" aria-label="Filtrar pedidos por origem">
                <button type="button" class="filtro_header active" data-filter-type="origem" data-filter-value="todos">Todos</button>
                <button type="button" class="filtro_header" data-filter-type="origem" data-filter-value="delivery">Delivery</button>
                <button type="button" class="filtro_header" data-filter-type="origem" data-filter-value="mesa">Mesa</button>
                <button type="button" class="filtro_header" data-filter-type="origem" data-filter-value="balcao">Balcao</button>
            </section>
        </header>
        <section class="d-none" hidden aria-hidden="true">
            <div id="section_filtro_orig" class="d-flex flex-wrap gap-2" aria-label="Filtrar por origem">
                <div class="filtro_header active" data-filter-type="origem" data-filter-value="todos">Todos</div>
                <div class="filtro_header" data-filter-type="origem" data-filter-value="delivery">Delivery</div>
                <div class="filtro_header" data-filter-type="origem" data-filter-value="mesa">Mesa</div>
                <div class="filtro_header" data-filter-type="origem" data-filter-value="balcao">Balcão</div>
            </div>
            <div id="section_filtro_status" class="d-flex flex-wrap gap-2" aria-label="Filtrar por status">
                <div class="filtro_header" data-filter-type="status" data-filter-value="todos">Todos</div>
                <div class="filtro_header active" data-filter-type="status" data-filter-value="pendente">Pendente</div>
                <div class="filtro_header" data-filter-type="status" data-filter-value="em_preparo">Em preparo</div>
                <div class="filtro_header" data-filter-type="status" data-filter-value="em_entrega">Em entrega</div>
                <div class="filtro_header" data-filter-type="status" data-filter-value="concluido">Concluído</div>
                <div class="filtro_header" data-filter-type="status" data-filter-value="cancelado">Cancelado</div>
            </div>
        </section>
        <button id="btn_abrir_novo_pedido" type="button" class="btn btn-lg rounded-circle btn-criar-pedido position-fixed d-flex align-items-center justify-content-center" data-bs-toggle="modal" data-bs-target="#modal_novo_pedido" aria-label="Criar novo pedido"><i class="fa-solid fa-plus fs-4" aria-hidden="true"></i></button>

        <section id="container_cards_pedidos" class="mt-3">
            <p class="text-secondary py-4 text-center">Carregando pedidos…</p>
        </section>
    </main>

    <!-- Modal: novo pedido (Mesa, Balcão ou Delivery) -->
    <div class="modal fade" id="modal_novo_pedido" tabindex="-1" aria-labelledby="titulo_modal_novo_pedido" >
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo_modal_novo_pedido">Novo pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">Escolha a origem do pedido. Depois, adicione itens no card do pedido.</p>
                    <div class="mb-3">
                        <label for="modal_np_origem" class="form-label">Origem</label>
                        <select id="modal_np_origem" class="form-select">
                            <option value="balcao">Balcão</option>
                            <option value="mesa">Mesa</option>
                            <option value="delivery">Delivery</option>
                        </select>
                    </div>
                    
                    <!-- Campos para Mesa -->
                    <div id="campo_mesa" class="origem-campo mb-3" style="display: none;">
                        <label for="modal_np_mesa_select" class="form-label">Selecione a mesa</label>
                        <select id="modal_np_mesa_select" class="form-select">
                            <option value="">Carregando mesas...</option>
                        </select>
                    </div>
                    
                    <!-- Campos para Balcão -->
                    <div id="campo_balcao" class="origem-campo mb-3" style="display: none;">
                        <label for="modal_np_balcao_select" class="form-label">Selecione o balcão</label>
                        <select id="modal_np_balcao_select" class="form-select">
                            <option value="">Carregando balcões...</option>
                        </select>
                    </div>
                    
                    <!-- Campos para Delivery -->
                    <div id="campo_delivery" class="origem-campo" style="display: none;">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_nome" class="form-label">Nome do cliente *</label>
                                <input type="text" id="modal_np_nome" class="form-control" placeholder="Nome completo" autocomplete="off">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_telefone" class="form-label">Telefone *</label>
                                <input type="text" id="modal_np_telefone" class="form-control" placeholder="(00) 00000-0000" autocomplete="off">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-8 mb-3">
                                <label for="modal_np_rua" class="form-label">Endereço *</label>
                                <input type="text" id="modal_np_rua" class="form-control" placeholder="Rua, Avenida, etc." autocomplete="off">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="modal_np_numero" class="form-label">Número *</label>
                                <input type="text" id="modal_np_numero" class="form-control" placeholder="Nº" autocomplete="off">
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_bairro" class="form-label">Bairro *</label>
                                <input type="text" id="modal_np_bairro" class="form-control" placeholder="Bairro" autocomplete="off">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_complemento" class="form-label">Complemento</label>
                                <input type="text" id="modal_np_complemento" class="form-control" placeholder="Apto, Bloco, etc." autocomplete="off">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="modal_np_referencia" class="form-label">Ponto de referência</label>
                            <input type="text" id="modal_np_referencia" class="form-control" placeholder="Próximo a..." autocomplete="off">
                        </div>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_forma_pagamento" class="form-label">Forma de pagamento</label>
                                <select id="modal_np_forma_pagamento" class="form-select">
                                    <option value="">Selecione...</option>
                                    <option value="dinheiro">Dinheiro</option>
                                    <option value="cartao_credito">Cartão de Crédito</option>
                                    <option value="cartao_debito">Cartão de Débito</option>
                                    <option value="pix">PIX</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="modal_np_taxa_entrega" class="form-label">Taxa de entrega</label>
                                <input type="number" id="modal_np_taxa_entrega" class="form-control" placeholder="0.00" step="0.01" min="0" value="0">
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="modal_np_observacoes" class="form-label">Observações</label>
                            <textarea id="modal_np_observacoes" class="form-control" rows="2" placeholder="Observações gerais do pedido..."></textarea>
                        </div>
                    </div>
                    
                    <!-- Campo para cliente rápido (Mesa/Balcão) -->
                    <div id="campo_cliente_rapido" class="mb-3">
                        <label for="modal_np_cliente" class="form-label">Cliente (nome, opcional)</label>
                        <input type="text" id="modal_np_cliente" class="form-control" placeholder="Nome rápido do cliente">
                    </div>
                </div>
                <div class="modal-footer btn-bar btn-bar--end">
                    <button type="button" class="btn-app btn-app--ghost" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="button" class="btn-app btn-app--primary" id="btn_confirmar_novo_pedido">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Criar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: PDV para adicionar itens (3-column professional layout) -->
    <div class="modal fade" id="modal_pdv_itens" tabindex="-1" aria-labelledby="titulo_modal_pdv" >
        <div class="modal-dialog modal-fullscreen">
            <div class="modal-content pdv-layout">
                <!-- Modal Header -->
                <div class="modal-header border-bottom">
                    <h5 class="modal-title" id="titulo_modal_pdv">Adicionar itens ao pedido</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>

                <div class="modal-body p-0">
                    <div class="pdv-layout">
                        <div class="pdv-layout__main">
                            <div class="pdv-toolbar">
                                <div class="pdv-search-box">
                                    <i class="fa-solid fa-magnifying-glass"></i>
                                    <input
                                        type="text"
                                        id="pdv_busca"
                                        placeholder="Buscar produtos, bebidas ou adicionais"
                                    >
                                </div>

                                <div class="pdv-categories">
                                    <div class="pdv-categories-label">
                                        <i class="fa-solid fa-filter"></i>
                                        Categorias
                                    </div>
                                    <div class="pdv-categories-list" id="pdv_categorias">
                                        <button
                                            type="button"
                                            class="pdv-category-btn active"
                                            data-category="">
                                            <i class="fa-solid fa-utensils"></i>
                                            <span>Todos</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="pdv-main-area">
                                <div id="pdv_grid_produtos" class="pdv-products-grid">
                                    <div class="pdv-empty-state pdv-empty-state--wide">
                                        <div class="pdv-empty-state__icon">
                                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                                        </div>
                                        <h3>Carregando catálogo</h3>
                                        <p>Estamos sincronizando os produtos para o PDV.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <aside class="pdv-sidebar-right">
                            <div class="pdv-summary-header">
                                <div>
                                    <p class="pdv-summary-eyebrow">Resumo do pedido</p>
                                    <h3>Itens selecionados</h3>
                                </div>
                                <span class="pdv-summary-pill">Pronto para fechar</span>
                            </div>

                            <div class="pdv-summary-items" id="pdv_itens_selecionados">
                                <div class="pdv-empty-state">
                                    <div class="pdv-empty-state__icon">
                                        <i class="fa-solid fa-basket-shopping"></i>
                                    </div>
                                    <h3>Nenhum item selecionado</h3>
                                    <p>Adicione produtos do catálogo para montar o pedido.</p>
                                </div>
                            </div>

                            <div class="pdv-sidebar-footer">
                                <div class="pdv-summary-footer">
                                    <div class="pdv-summary-line">
                                        <span class="pdv-summary-line--label">Subtotal</span>
                                        <span class="pdv-summary-line--value">R$ <span id="pdv_subtotal">0.00</span></span>
                                    </div>
                                    <div class="pdv-summary-line">
                                        <span class="pdv-summary-line--label">Desconto</span>
                                        <span class="pdv-summary-line--value text-danger">R$ <span id="pdv_desconto">0.00</span></span>
                                    </div>
                                    <div class="pdv-summary-line pdv-desconto-select" style="padding-top:4px">
                                        <select id="pdv_desconto_select" class="form-select form-select-sm" style="font-size:0.8rem">
                                            <option value="">Sem desconto</option>
                                        </select>
                                    </div>
                                    <div class="pdv-summary-total">
                                        <span class="pdv-summary-total--label">Total</span>
                                        <span class="pdv-summary-total--value">R$ <span id="pdv_total">0.00</span></span>
                                    </div>
                                </div>

                                <div class="pdv-sidebar-actions">
                                    <button
                                        type="button"
                                        class="btn-app btn-app--primary w-100"
                                        id="btn_confirmar_adicao_itens">
                                        <i class="fa-solid fa-check"></i>
                                        <span>Adicionar itens</span>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn-app btn-app--ghost w-100"
                                        data-bs-dismiss="modal">
                                        <i class="fa-solid fa-xmark"></i>
                                        <span>Cancelar</span>
                                    </button>
                                </div>
                            </div>
                        </aside>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Product Details (Internal) -->
    <div class="modal fade" id="pdv_modal_detalhes" tabindex="-1" aria-labelledby="titulo_modal_pdv_detalhes" >
        <div class="modal-dialog modal-dialog-centered modal-sm pdv-modal-compact">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo_modal_pdv_detalhes">Detalhes do produto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div id="pdv_detalhes_conteudo">
                        <!-- Conteúdo dinâmico -->
                    </div>
                </div>
                <div class="modal-footer btn-bar btn-bar--end">
                    <button type="button" class="btn-app btn-app--ghost" data-bs-dismiss="modal">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Cancelar</span>
                    </button>
                    <button type="button" class="btn-app btn-app--primary" id="btn_confirmar_detalhes_pdv">
                        <i class="fa-solid fa-check"></i>
                        <span>Adicionar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Detalhes do item com adicionais -->
    <div class="modal fade" id="modal_detalhes_item" tabindex="-1" aria-labelledby="titulo_modal_detalhes" >
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="titulo_modal_detalhes">Detalhes do item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body">
                    <div id="detalhes_item_conteudo">
                        <!-- Conteúdo dinâmico -->
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-app btn-app--ghost" data-bs-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn-app btn-app--primary" id="btn_confirmar_item">
                        <i class="fa-solid fa-check"></i>
                        <span>Confirmar</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php include dirname(__DIR__, 2) . '/componentes/app_boot.php'; ?>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/scripts_painel.js')); ?>"></script>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/cliente_http.js')); ?>"></script>
    <script>
        window.APP_BASE = <?php echo json_encode(url_da_aplicacao(''), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_SEM_FOTO = <?php echo json_encode(url_publica_imagem(null), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_API_PEDIDOS = <?php echo json_encode(url_da_aplicacao('apis/pedidos.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_API_ITENS = <?php echo json_encode(url_da_aplicacao('apis/itens_do_cardapio.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_API_ADICIONAIS = <?php echo json_encode(url_da_aplicacao('apis/adicionais.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_API_DESCONTOS = <?php echo json_encode(url_da_aplicacao('apis/descontos.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        window.URL_API_MESAS_BALCOES = <?php echo json_encode(url_da_aplicacao('apis/mesas_balcoes.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/pedidos.js')); ?>?v=<?php echo $pedidos_js_version; ?>"></script>
</body>
</html>
