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
$operacoes_js_version = filemtime(dirname(__DIR__, 2) . '/recursos/js/operacoes.js') ?: time();
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <?php include dirname(__DIR__, 2) . '/componentes/pwa_head.php'; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo htmlspecialchars(url_da_aplicacao('recursos/css/estilos.css')) . '?v=' . $css_version; ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" crossorigin="anonymous"></script>
    <title>Operações — Sistema de Gestão</title>
</head>
<body>
    <?php include dirname(__DIR__, 2) . '/componentes/nav.php'; ?>

    <main id="main_operacoes">
        <header class="page-header page-header--with-actions">
            <div>
            <h2>Operações</h2>
            <p class="page-subtitle">Gerencie pedidos em preparo, em entrega e finalizados em um fluxo operacional único.</p>
            </div>
            <section id="section_filtro" aria-label="Filtrar pedidos por etapa">
                <button type="button" class="filtro_header btn-operacoes-status active" data-status="2" aria-pressed="true">Cozinha</button>
                <button type="button" class="filtro_header btn-operacoes-status" data-status="3" aria-pressed="false">Delivery</button>
            </section>
        </header>

        <section class="d-none" hidden aria-hidden="true">
            <div class="btn-bar btn-bar-wrap">
                <button type="button" class="btn_adicionar_laranja btn-operacoes-status active" data-status="2" aria-pressed="true">Cozinha</button>
                <button type="button" class="btn_adicionar_laranja btn-operacoes-status" data-status="3" aria-pressed="false">Saiu para entrega</button>
                <button type="button" class="btn_ocultar_laranja" id="btn_refresh_operacoes" title="Atualizar pedidos"> <i class="fa-solid fa-rotate"></i> <span>Atualizar</span></button>
            </div>
        </section>

        <section id="container_cards_pedidos" class="mt-3">
            <div id="operacoes_container"></div>
        </section>
    </main>

    <?php include dirname(__DIR__, 2) . '/componentes/app_boot.php'; ?>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/scripts_painel.js')); ?>"></script>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/cliente_http.js')); ?>"></script>
    <script>
        window.URL_API_PEDIDOS = <?php echo json_encode(url_da_aplicacao('apis/pedidos.php'), JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>;
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/operacoes.js')); ?>?v=<?php echo $operacoes_js_version; ?>"></script>
</body>
</html>
