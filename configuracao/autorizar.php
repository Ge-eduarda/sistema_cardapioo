<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/caminhos_da_aplicacao.php';

/**
 * Retorna o nível de acesso do usuário autenticado.
 */
function nivel_usuario_sessao(): string
{
    return strtolower((string) ($_SESSION['nivel_usuario_logado'] ?? 'comum'));
}

/**
 * Verifica se o usuário é administrador.
 */
function usuario_eh_admin(): bool
{
    return nivel_usuario_sessao() === 'admin';
}

/**
 * Redireciona para a página de pedidos quando o usuário não possui permissão.
 */
function autorizar_niveis(array $permissoes): void
{
    if (usuario_eh_admin()) {
        return;
    }

    $nivel = nivel_usuario_sessao();
    if (!in_array($nivel, $permissoes, true)) {
        header('Location: ' . url_da_aplicacao('publico/painel/pedidos.php'));
        exit;
    }
}

/**
 * Responde com JSON 403 quando o usuário da API não possui permissão.
 */
function autorizar_niveis_api(array $permissoes): void
{
    if (usuario_eh_admin()) {
        return;
    }

    $nivel = nivel_usuario_sessao();
    if (!in_array($nivel, $permissoes, true)) {
        require_once __DIR__ . '/resposta_json.php';
        enviar_resposta_json(resposta_json(false, 'Não autorizado.', (object) []), 403);
    }
}
