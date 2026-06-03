<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__, 2) . '/configuracao/caminhos_da_aplicacao.php';

if (empty(['id_usuario_logado'])) {
    header('Location: ' . url_da_aplicacao('index.php'));
    exit;
}

header('Location: ' . url_da_aplicacao('publico/painel/pedidos.php'));
exit;

