<?php
require_once dirname(__DIR__, 2) . '/configuracao/verificar_sessao.php';
require_once dirname(__DIR__, 2) . '/configuracao/caminhos_da_aplicacao.php';
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?php include dirname(__DIR__, 2) . '/componentes/pwa_head.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(url_da_aplicacao('recursos/css/estilos.css')); ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" crossorigin="anonymous"></script>

    <div class="fundo_modal" id="modal_desconto">
        <div class="caixa_modal">
            <div class="cabecalho_modal">
                <h3 id="titulo_modal_desc">Novo Desconto</h3>
                <button class="btn_fechar_modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="form_desconto" class="corpo_modal">
                <input type="hidden" id="id_desconto_edit" name="id_desconto">
                <div class="grupo_input">
                    <label>Nome da Promoção</label>
                    <input type="text" id="nome_promocao_input" name="nome_promocao" required placeholder="Ex: Sexta Burguer">
                </div>
                <div class="grupo_input">
                    <label>Código do Cupom (opcional)</label>
                    <input type="text" id="codigo_desconto_input" name="codigo_desconto" placeholder="Ex: SEXTA20">
                </div>
                <div class="grupo_input">
                    <label>Tipo</label>
                    <select id="tipo_desconto_input" name="tipo_desconto">
                        <option value="porcentagem">Porcentagem (%)</option>
                        <option value="fixo">Valor Fixo (R$)</option>
                    </select>
                </div>
                <div class="grupo_input">
                    <label>Valor</label>
                    <input type="number" step="0.01" id="valor_desconto_input" name="valor" required placeholder="20.00" min="0">
                </div>
                <div class="rodape_modal">
                    <button type="button" class="btn_cancelar">Cancelar</button>
                    <button type="submit" class="btn_salvar">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>Salvar Desconto</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <title>Sistema de Gerenciamento - Cardápio</title>
</head>
<body>

    <?php include dirname(__DIR__, 2) . '/componentes/nav.php'; ?>

    <main id="main_cardapio">
        <div class="container-fluid px-2 px-md-3 pb-4">
            <header id="header_cardapio" class="page-header">
                <h2>Monte aqui o seu cardápio</h2>
                <p>Gerencie categorias, produtos e adicionais do seu estabelecimento.</p>
            </header>

            <section class="conteudo_gerenciamento_desktop">
                <div class="row g-3 align-items-stretch">
                    <div class="col-12 col-lg-6">
                        <div class="bloco_secao h-100">
                            <div class="cabecalho_secao">
                                <h3>Categoria</h3>
                                <button class="btn_adicionar" id="btn_nova_categoria" type="button" title="Nova Categoria">
                                    <i class="fa-solid fa-plus"></i> <span>Categoria</span>
                                </button>
                            </div>
                            <ul class="lista_categorias"></ul>
                        </div>
                    </div>

                    <div class="col-12 col-lg-6">
                        <div class="bloco_secao h-100">
                            <div class="cabecalho_secao">
                                <h3>Adicionais extras</h3>
                                <button class="btn_adicionar" id="btn_novo_adicional" type="button" title="Novo Adicional">
                                    <i class="fa-solid fa-plus"></i> <span>Adicional</span>
                                </button>
                            </div>
                            <div class="grid_adicionais" id="lista_adicionais"></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-0">
                    <div class="col-12">
                        <div class="bloco_secao secao_produtos_desktop">
                            <div class="cabecalho_secao">
                                <h3>Produtos do cardápio</h3>
                                <button class="btn_adicionar" id="btn_novo_produto" type="button" title="Novo Produto">
                                    <i class="fa-solid fa-plus"></i> <span>Novo produto</span>
                                </button>
                            </div>
                            <div class="barra_busca_produtos">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <input type="text" id="input_busca_produto" placeholder="Pesquisar produto...">
                            </div>
                            <div class="grid_produtos" id="lista_produtos"></div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="bloco_secao">
                            <div class="cabecalho_secao">
                                <h3>Descontos e Cupons</h3>
                                <button class="btn_adicionar" id="btn_novo_desconto" type="button" title="Novo Desconto">
                                    <i class="fa-solid fa-plus"></i> <span>Novo desconto</span>
                                </button>
                            </div>
                            <div class="grid_descontos" id="lista_descontos"></div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </main>

    <div class="fundo_modal" id="modal_categoria">
        <div class="caixa_modal">
            <div class="cabecalho_modal">
                <h3 id="titulo_modal_cat">Nova Categoria</h3>
                <button class="btn_fechar_modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="form_categoria" class="corpo_modal">
                <input type="hidden" id="id_categoria_edit" name="id_categoria">
                <div class="grupo_input">
                    <label for="nome_categoria_input">Nome da Categoria</label>
                    <input type="text" id="nome_categoria_input" name="nome_categoria" placeholder="Ex: Bebidas" required>
                </div>
                <div class="rodape_modal">
                    <button type="button" class="btn_cancelar">Cancelar</button>
                    <button type="submit" class="btn_salvar">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>Salvar Categoria</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="fundo_modal" id="modal_produto">
        <div class="caixa_modal caixa_modal_grande">
            <div class="cabecalho_modal">
                <h3 id="titulo_modal_prod">Novo Produto</h3>
                <button class="btn_fechar_modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="form_produto" class="corpo_modal" enctype="multipart/form-data">
                <input type="hidden" id="id_produto_edit" name="id_item_cardapio">
                <input type="hidden" id="imagem_atual_input" name="imagem_atual">
                
                <div class="linha_inputs_duplos">
                    <div class="grupo_input">
                        <label>Categoria</label>
                        <select id="categoria_produto_input" name="id_categoria" required>
                            <option value="">Carregando...</option>
                        </select>
                    </div>
                    <div class="grupo_input">
                        <label>Nome do Produto</label>
                        <input type="text" name="nome_item" id="nome_item_input" required placeholder="Ex: X-Salada">
                    </div>
                </div>

                <div class="linha_inputs_duplos">
                    <div class="grupo_input">
                        <label>Preço (R$)</label>
                        <input type="number" step="0.01" name="valor_item" id="valor_item_input" required placeholder="0.00">
                    </div>
                    <div class="grupo_input">
                        <label>Foto do Produto</label>
                        <input type="file" name="foto_item" id="foto_item_input" accept="image/*">
                    </div>
                </div>

                <div class="grupo_input">
                    <label>Descrição/Ingredientes</label>
                    <textarea name="descricao_item" id="descricao_item_input" rows="3" placeholder="Ex: Pão, carne 180g, queijo..."></textarea>
                </div>

                <div class="rodape_modal">
                    <button type="button" class="btn_cancelar">Cancelar</button>
                    <button type="submit" class="btn_salvar">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>Salvar Produto</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="fundo_modal" id="modal_adicional">
        <div class="caixa_modal">
            <div class="cabecalho_modal">
                <h3 id="titulo_modal_adic">Novo Adicional</h3>
                <button class="btn_fechar_modal"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <form id="form_adicional" class="corpo_modal">
                <input type="hidden" id="id_adicional_edit" name="id_adicional">
                <div class="grupo_input">
                    <label>Categoria Vinculada</label>
                    <select id="categoria_adicional_input" name="id_categoria" required>
                        <option value="">Carregando...</option>
                    </select>
                </div>
                <div class="grupo_input">
                    <label>Nome do Adicional</label>
                    <input type="text" name="nome_adicional" id="nome_adicional_input" required placeholder="Ex: Bacon Extra">
                </div>
                <div class="grupo_input">
                    <label>Valor (R$)</label>
                    <input type="number" step="0.01" name="valor_adicional" id="valor_adicional_input" required placeholder="2.50">
                </div>
                <div class="rodape_modal">
                    <button type="button" class="btn_cancelar">Cancelar</button>
                    <button type="submit" class="btn_salvar">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i>
                        <span>Salvar Adicional</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php include dirname(__DIR__, 2) . '/componentes/app_boot.php'; ?>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/scripts_painel.js')); ?>"></script>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/cliente_http.js')); ?>"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script>
        const API_CATEGORIAS = <?php echo json_encode(url_da_aplicacao('apis/categorias.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        const API_ADICIONAIS = <?php echo json_encode(url_da_aplicacao('apis/adicionais.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        const API_PRODUTOS = <?php echo json_encode(url_da_aplicacao('apis/itens_do_cardapio.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        const API_DESCONTOS = <?php echo json_encode(url_da_aplicacao('apis/descontos.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
        const URL_SEM_FOTO = <?php echo json_encode(url_publica_imagem(null), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;

        /** Espelha url_publica_imagem() do PHP para caminhos vindos da API. */
        function urlFotoProduto(guardado) {
            let g = String(guardado || '').trim();
            if (!g) return URL_SEM_FOTO;
            if (/^https?:\/\//i.test(g)) return g;
            if (g.charAt(0) === '/') return g;
            g = g.replace(/^\.\.\//g, '').replace(/\\/g, '/').replace(/^\//, '');
            if (g.indexOf('assets/uploads/') === 0) {
                g = 'recursos/uploads/' + g.slice('assets/uploads/'.length);
            }
            const base = <?php echo json_encode(rtrim(url_da_aplicacao(''), '/'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
            const path = (base ? base + '/' : '/') + g;
            return path.indexOf('//') === 0 ? path.replace('//', '/') : path;
        }

        // --- FUNÇÕES DE INTERFACE ---
        function abrirModal(id) {
            document.getElementById(id).classList.add('modal_ativo');
        }

        function fecharModais() {
            document.querySelectorAll('.fundo_modal').forEach(modal => {
                modal.classList.remove('modal_ativo');
            });
        }

        // --- LISTAGEM DE CATEGORIAS ---
        async function listarCategorias() {
            const listaUl = document.querySelector('.lista_categorias');
            const selectCatProd = document.getElementById('categoria_produto_input');
            const selectCatAdic = document.getElementById('categoria_adicional_input');
            listaUl.innerHTML = '<p style="padding:12px;font-size:13px;color:var(--cinza-texto)">Carregando…</p>';

            const result = await apiFetch(`${API_CATEGORIAS}?acao=listar_categorias`);
            if (!result.success) {
                listaUl.innerHTML = '<p style="padding:12px;color:var(--vermelho-excluir)">' + (result.message || 'Erro ao carregar.') + '</p>';
                return;
            }
            const cats = (result.dados && result.dados.categorias) ? result.dados.categorias : [];
            if (!cats.length) {
                listaUl.innerHTML = '<p style="padding:12px;font-size:13px;color:var(--cinza-texto)">Nenhuma categoria cadastrada.</p>';
                if (selectCatProd) selectCatProd.innerHTML = '<option value="">Selecione…</option>';
                if (selectCatAdic) selectCatAdic.innerHTML = '<option value="">Selecione…</option>';
                return;
            }
            listaUl.innerHTML = cats.map(cat => `
                        <li class="item_categoria">
                            <div class="info_categoria">
                                <i class="fa-solid fa-tags" style="color: var(--cor-principal);"></i>
                                <span class="nome_categoria">${cat.nome_categoria}</span>
                            </div>
                            <div class="acoes_botoes">
                                <button type="button" class="btn_icone_editar" onclick="prepararEdicaoCat(${cat.id_categoria}, '${String(cat.nome_categoria).replace(/'/g, "\\'")}')">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn_icone_excluir" onclick="deletarCat(${cat.id_categoria})">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </li>
                    `).join('');

            const options = '<option value="">Selecione...</option>' +
                cats.map(c => `<option value="${c.id_categoria}">${c.nome_categoria}</option>`).join('');
            if (selectCatProd) selectCatProd.innerHTML = options;
            if (selectCatAdic) selectCatAdic.innerHTML = options;
        }

        // --- LISTAGEM DE ADICIONAIS ---
        async function listarAdicionais() {
            const listaDiv = document.getElementById('lista_adicionais');
            listaDiv.innerHTML = '<p style="padding:12px;font-size:13px;color:var(--cinza-texto)">Carregando…</p>';
            const result = await apiFetch(`${API_ADICIONAIS}?acao=listar_adicionais`);
            if (!result.success) {
                listaDiv.innerHTML = '<p style="padding:12px;color:var(--vermelho-excluir)">' + (result.message || 'Erro.') + '</p>';
                return;
            }
            const dados = (result.dados && result.dados.adicionais) ? result.dados.adicionais : [];
            if (!dados.length) {
                listaDiv.innerHTML = '<p style="padding:12px;color:var(--cinza-texto)">Nenhum adicional cadastrado.</p>';
                return;
            }
            listaDiv.innerHTML = dados.map(adic => `
                        <div class="card_item_gerenciamento">
                            <div class="info_item">
                                <strong>${adic.nome_adicional}</strong> <br>
                                <small>${adic.nome_categoria || 'Sem categoria'}</small>
                                <p class="preco_adicional" style="margin: 0;">R$ ${parseFloat(adic.valor_adicional || 0).toFixed(2)}</p>
                            </div>
                            <div class="acoes_botoes">
                                <button type="button" class="btn_icone_editar" onclick="prepararEdicaoAdicional(${adic.id_adicional}, '${String(adic.nome_adicional).replace(/'/g, "\\'")}', ${adic.valor_adicional}, ${adic.id_categoria})">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                </button>
                                <button type="button" class="btn_icone_excluir" onclick="deletarAdicional(${adic.id_adicional})">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    `).join('');
        }

        // --- LISTAGEM DE PRODUTOS ---
        let listaProdutos = [];

        async function listarProdutos() {
            const grid = document.getElementById('lista_produtos');
            grid.innerHTML = '<p style="padding:12px;font-size:13px;color:var(--cinza-texto)">Carregando…</p>';
            const result = await apiFetch(`${API_PRODUTOS}?acao=listar_itens`);
            if (!result.success) {
                grid.innerHTML = '<p style="padding:12px;color:var(--vermelho-excluir)">' + (result.message || 'Erro.') + '</p>';
                return;
            }
            listaProdutos = (result.dados && result.dados.itens) ? result.dados.itens : [];
            aplicarFiltroProdutos();
        }

        function aplicarFiltroProdutos() {
            const busca = (document.getElementById('input_busca_produto')?.value || '').toLowerCase();
            const filtrados = listaProdutos.filter(p => !busca || p.nome.toLowerCase().includes(busca));
            renderizarProdutos(filtrados);
        }

        function renderizarProdutos(itens) {
            const grid = document.getElementById('lista_produtos');
            if (!itens.length) {
                grid.innerHTML = '<p style="padding:12px;color:var(--cinza-texto)">Nenhum produto encontrado.</p>';
                return;
            }
            grid.innerHTML = itens.map(prod => {
                const foto = urlFotoProduto(prod.url_imagem);
                const prodDados = JSON.stringify(prod).replace(/'/g, "&apos;");
                const isRecomendado = prod.recomendacao_dia == 1;
                return `
                        <div class="card_produto">
                            <div class="card_img_container">
                                <img src="${foto}" alt="${prod.nome}" class="card_img">
                                <button type="button" class="btn_recomendacao ${isRecomendado ? 'ativo' : ''}"
                                        data-id-item="${prod.id_item}"
                                        title="${isRecomendado ? 'Remover recomendação' : 'Marcar como recomendação do dia'}">
                                    <i class="${isRecomendado ? 'fa-solid' : 'fa-regular'} fa-star"></i>
                                </button>
                            </div>
                            <div class="info_produto">
                                <h4 class="card_titulo">${prod.nome}</h4>
                                <p class="card_descricao">${prod.descricao || 'Sem descrição cadastrada.'}</p>
                                <strong class="card_preco">R$ ${parseFloat(prod.preco || 0).toFixed(2)}</strong>
                            </div>
                            <div class="acoes_card">
                                <button type="button" onclick='prepararEdicaoProduto(${prodDados})' class="btn_editar_texto"><i class="fa-solid fa-pen-to-square"></i> Editar</button>
                                <button type="button" onclick="deletarProduto(${prod.id_item})" class="btn_excluir_texto"><i class="fa-solid fa-trash-can"></i> Excluir</button>
                            </div>
                        </div>`;
            }).join('');
        }

        // --- DESCONTOS ---
        let listaDescontos = [];

        async function listarDescontos() {
            const result = await apiFetch(`${API_DESCONTOS}?acao=listar`);
            if (!result.success) return;
            listaDescontos = result.dados.descontos || [];
            const container = document.getElementById('lista_descontos');
            if (!listaDescontos.length) {
                container.innerHTML = '<p class="text-muted text-center py-3">Nenhum desconto cadastrado.</p>';
                return;
            }
            container.innerHTML = listaDescontos.map(d => `
                <div class="card_desconto ${d.ativo ? '' : 'inativo'}">
                    <div class="desconto_info">
                        <strong>${d.nome_promocao}</strong>
                        ${d.codigo_desconto ? `<code class="desconto_codigo">${d.codigo_desconto}</code>` : ''}
                        <span class="desconto_valor">${d.tipo_desconto === 'porcentagem' ? `${d.valor}%` : `R$ ${parseFloat(d.valor).toFixed(2)}`}</span>
                        <span class="desconto_status ${d.ativo ? 'ativo' : 'inativo'}">${d.ativo ? 'Ativo' : 'Inativo'}</span>
                    </div>
                    <div class="acoes_card">
                        <button type="button" class="btn_editar_texto" onclick="prepararEdicaoDesconto(${d.id_desconto})"><i class="fa-solid fa-pen-to-square"></i></button>
                        <button type="button" class="btn_alternar_desconto" data-id="${d.id_desconto}" title="${d.ativo ? 'Desativar' : 'Ativar'}"><i class="fa-solid ${d.ativo ? 'fa-toggle-on' : 'fa-toggle-off'}"></i></button>
                    </div>
                </div>
            `).join('');
        }

        window.prepararEdicaoDesconto = async (id) => {
            const d = listaDescontos.find(item => item.id_desconto == id);
            if (!d) return;
            document.getElementById('id_desconto_edit').value = d.id_desconto;
            document.getElementById('nome_promocao_input').value = d.nome_promocao;
            document.getElementById('codigo_desconto_input').value = d.codigo_desconto || '';
            document.getElementById('tipo_desconto_input').value = d.tipo_desconto;
            document.getElementById('valor_desconto_input').value = d.valor;
            document.getElementById('titulo_modal_desc').innerText = "Editar Desconto";
            abrirModal('modal_desconto');
        };

        // --- RECOMENDAÇÃO DO DIA ---
        document.getElementById('lista_produtos').addEventListener('click', async function(e) {
            const btn = e.target.closest('.btn_recomendacao');
            if (!btn) return;

            const idItem = btn.dataset.idItem;
            if (!idItem) return;

            const icon = btn.querySelector('svg, i');
            const isCurrentlyActive = btn.classList.contains('ativo');

            // UI otimista
            btn.classList.toggle('ativo');
            if (icon) {
                icon.classList.toggle('fa-regular', isCurrentlyActive);
                icon.classList.toggle('fa-solid', !isCurrentlyActive);
            }

            const url = `${API_PRODUTOS}?acao=alternar_recomendacao`;
            const body = JSON.stringify({ id_item: parseInt(idItem) });

            try {
                const res = await apiFetch(url, { method: 'POST', body: body });

                if (!res.success) {
                    // Reverter
                    btn.classList.toggle('ativo');
                    if (icon) {
                        icon.classList.toggle('fa-solid', isCurrentlyActive);
                        icon.classList.toggle('fa-regular', !isCurrentlyActive);
                    }
                    await uiAlert(res.message || 'Erro ao atualizar recomendação.', 'Erro', 'error');
                    return;
                }

                const item = listaProdutos.find(p => p.id_item == idItem);
                if (item) {
                    item.recomendacao_dia = isCurrentlyActive ? 0 : 1;
                }
            } catch (err) {
                btn.classList.toggle('ativo');
                if (icon) {
                    icon.classList.toggle('fa-solid', isCurrentlyActive);
                    icon.classList.toggle('fa-regular', !isCurrentlyActive);
                }
                await uiAlert('Erro inesperado: ' + err.message, 'Erro', 'error');
            }
        });

        // --- PREPARAÇÃO DE EDIÇÃO ---
        window.prepararEdicaoProduto = (prod) => {
            document.getElementById('id_produto_edit').value = prod.id_item;
            document.getElementById('nome_item_input').value = prod.nome;
            document.getElementById('valor_item_input').value = prod.preco;
            document.getElementById('categoria_produto_input').value = prod.id_categoria;
            document.getElementById('descricao_item_input').value = prod.descricao;
            document.getElementById('imagem_atual_input').value = prod.url_imagem;
            document.getElementById('titulo_modal_prod').innerText = "Editar Produto";
            abrirModal('modal_produto');
        };

        window.prepararEdicaoCat = (id, nome) => {
            document.getElementById('id_categoria_edit').value = id;
            document.getElementById('nome_categoria_input').value = nome;
            document.getElementById('titulo_modal_cat').innerText = "Editar Categoria";
            abrirModal('modal_categoria');
        };

        window.prepararEdicaoAdicional = (id, nome, valor, catId) => {
            document.getElementById('id_adicional_edit').value = id;
            document.getElementById('nome_adicional_input').value = nome;
            document.getElementById('valor_adicional_input').value = valor;
            document.getElementById('categoria_adicional_input').value = catId;
            document.getElementById('titulo_modal_adic').innerText = "Editar Adicional";
            abrirModal('modal_adicional');
        };

        // --- EXCLUSÃO ---
        window.deletarProduto = async (id) => {
            if (!(await uiConfirm('Excluir produto?', 'Excluir produto'))) return;
            const data = await apiFetch(`${API_PRODUTOS}?acao=deletar_item&id=${id}`, { method: 'DELETE' });
            if (data.success) listarProdutos();
            else await uiAlert(data.message || 'Erro ao excluir.', 'Erro', 'error');
        };

        window.deletarCat = async (id) => {
            if (!(await uiConfirm('Excluir categoria? Isso pode afetar produtos e adicionais vinculados.', 'Excluir categoria'))) return;
            const data = await apiFetch(`${API_CATEGORIAS}?acao=deletar_categoria&id=${id}`, { method: 'DELETE' });
            if (data.success) { listarCategorias(); listarProdutos(); listarAdicionais(); }
            else await uiAlert(data.message || 'Erro.', 'Erro', 'error');
        };

        window.deletarAdicional = async (id) => {
            if (!(await uiConfirm('Excluir adicional?', 'Excluir adicional'))) return;
            const data = await apiFetch(`${API_ADICIONAIS}?acao=deletar_adicional&id=${id}`, { method: 'DELETE' });
            if (data.success) listarAdicionais();
            else await uiAlert(data.message || 'Erro.', 'Erro', 'error');
        };

        // --- SUBMITS ---
        document.addEventListener('DOMContentLoaded', () => {
            listarCategorias();
            listarAdicionais();
            listarProdutos();
            listarDescontos();

            // Busca de produtos
            document.getElementById('input_busca_produto').addEventListener('input', aplicarFiltroProdutos);

            // Botões de abertura Novo
            document.getElementById('btn_novo_produto').onclick = () => {
                document.getElementById('form_produto').reset();
                document.getElementById('id_produto_edit').value = '';
                document.getElementById('imagem_atual_input').value = '';
                document.getElementById('titulo_modal_prod').innerText = "Novo Produto";
                abrirModal('modal_produto');
            };

            document.getElementById('btn_nova_categoria').onclick = () => {
                document.getElementById('form_categoria').reset();
                document.getElementById('id_categoria_edit').value = '';
                document.getElementById('titulo_modal_cat').innerText = "Nova Categoria";
                abrirModal('modal_categoria');
            };

            document.getElementById('btn_novo_adicional').onclick = () => {
                document.getElementById('form_adicional').reset();
                document.getElementById('id_adicional_edit').value = '';
                document.getElementById('titulo_modal_adic').innerText = "Novo Adicional";
                abrirModal('modal_adicional');
            };

            document.getElementById('btn_novo_desconto').onclick = () => {
                document.getElementById('form_desconto').reset();
                document.getElementById('id_desconto_edit').value = '';
                document.getElementById('titulo_modal_desc').innerText = "Novo Desconto";
                abrirModal('modal_desconto');
            };

            document.querySelectorAll('.btn_fechar_modal, .btn_cancelar').forEach(btn => {
                btn.onclick = fecharModais;
            });

            // Clique nos botões de alternar ativação de desconto
            document.getElementById('lista_descontos').addEventListener('click', async function(e) {
                const btn = e.target.closest('.btn_alternar_desconto');
                if (!btn) return;
                const id = btn.dataset.id;
                if (!(await uiConfirm('Alterar ativação deste desconto?', 'Desconto'))) return;
                const res = await apiFetch(`${API_DESCONTOS}?acao=alternar_ativacao`, {
                    method: 'POST',
                    body: JSON.stringify({ id_desconto: parseInt(id) })
                });
                if (res.success) listarDescontos();
                else await uiAlert(res.message || 'Erro.', 'Erro', 'error');
            });

            // SUBMIT PRODUTO (POST para upload de arquivo)
            document.getElementById('form_produto').onsubmit = async (e) => {
                e.preventDefault();
                const id = document.getElementById('id_produto_edit').value;
                const acao = id ? 'editar_item' : 'cadastrar_item';
                const formData = new FormData(e.target);
                
                const data = await apiFetch(`${API_PRODUTOS}?acao=${acao}`, { method: 'POST', body: formData });
                if (data.success) { fecharModais(); listarProdutos(); }
                else await uiAlert(data.message || 'Erro ao salvar produto', 'Erro', 'error');
            };

            // SUBMIT CATEGORIA (Usando POST/JSON para facilitar pro PHP)
            document.getElementById('form_categoria').onsubmit = async (e) => {
                e.preventDefault();
                const id = document.getElementById('id_categoria_edit').value;
                const nome = document.getElementById('nome_categoria_input').value;
                const acao = id ? 'editar_categoria' : 'cadastrar_categoria';
                
                const data = await apiFetch(`${API_CATEGORIAS}?acao=${acao}`, {
                    method: 'POST',
                    body: JSON.stringify({ id_categoria: id, nome_categoria: nome })
                });
                if (data.success) { fecharModais(); listarCategorias(); listarAdicionais(); }
                else await uiAlert(data.message || 'Erro ao salvar categoria.', 'Erro', 'error');
            };

            // SUBMIT ADICIONAL (POST/JSON)
            document.getElementById('form_adicional').onsubmit = async (e) => {
                e.preventDefault();
                const id = document.getElementById('id_adicional_edit').value;
                const acao = id ? 'editar_adicional' : 'cadastrar_adicional';
                const formData = new FormData(e.target);
                const obj = Object.fromEntries(formData.entries());

                const data = await apiFetch(`${API_ADICIONAIS}?acao=${acao}`, {
                    method: 'POST',
                    body: JSON.stringify(obj)
                });
                if (data.success) { fecharModais(); listarAdicionais(); }
                else await uiAlert(data.message || 'Erro ao salvar adicional.', 'Erro', 'error');
            };

            // SUBMIT DESCONTO (POST/JSON)
            document.getElementById('form_desconto').onsubmit = async (e) => {
                e.preventDefault();
                const id = document.getElementById('id_desconto_edit').value;
                const acao = id ? 'editar' : 'cadastrar';
                const formData = new FormData(e.target);
                const obj = Object.fromEntries(formData.entries());

                const res = await apiFetch(`${API_DESCONTOS}?acao=${acao}`, {
                    method: 'POST',
                    body: JSON.stringify(obj)
                });
                if (res.success) { fecharModais(); listarDescontos(); }
                else await uiAlert(res.message || 'Erro ao salvar desconto.', 'Erro', 'error');
            };
        });
    </script>
</body>
</html>