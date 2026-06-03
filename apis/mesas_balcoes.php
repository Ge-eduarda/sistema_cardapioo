<?php
/**
 * API de mesas e balcões: listar mesas e balcões disponíveis.
 * Contrato: { "success", "message", "dados" }.
 */
require_once dirname(__DIR__) . '/configuracao/sessao_api.php';
require_once dirname(__DIR__) . '/configuracao/conexao_banco.php';
require_once dirname(__DIR__) . '/configuracao/resposta_json.php';

$acao = $_GET['acao'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'];

try {
    if ($metodo === 'GET' && $acao === 'listar_mesas') {
        $sql = 'SELECT id_mesa, numero_mesa, ativo FROM mesas WHERE ativo = 1 ORDER BY numero_mesa';
        $mesas = $conexao_pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        enviar_resposta_json(resposta_json(true, 'Mesas carregadas.', ['mesas' => $mesas]));
    }

    if ($metodo === 'GET' && $acao === 'listar_balcoes') {
        $sql = 'SELECT id_balcao, nome_balcao, ativo FROM balcoes WHERE ativo = 1 ORDER BY nome_balcao';
        $balcoes = $conexao_pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        enviar_resposta_json(resposta_json(true, 'Balcões carregados.', ['balcoes' => $balcoes]));
    }

    if ($metodo === 'GET' && $acao === 'listar_todos') {
        $sql_mesas = 'SELECT id_mesa, numero_mesa, ativo FROM mesas WHERE ativo = 1 ORDER BY numero_mesa';
        $mesas = $conexao_pdo->query($sql_mesas)->fetchAll(PDO::FETCH_ASSOC);
        
        $sql_balcoes = 'SELECT id_balcao, nome_balcao, ativo FROM balcoes WHERE ativo = 1 ORDER BY nome_balcao';
        $balcoes = $conexao_pdo->query($sql_balcoes)->fetchAll(PDO::FETCH_ASSOC);
        
        enviar_resposta_json(resposta_json(true, 'Mesas e balcões carregados.', [
            'mesas' => $mesas,
            'balcoes' => $balcoes
        ]));
    }

    enviar_resposta_json(resposta_json(false, 'Ação não reconhecida.', ['acao' => $acao, 'metodo' => $metodo]), 400);
} catch (Throwable $e) {
    enviar_resposta_json(resposta_json(false, 'Erro no servidor: ' . $e->getMessage(), new stdClass()), 500);
}
