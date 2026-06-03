<?php
require_once dirname(__DIR__) . '/configuracao/sessao_api.php';
require_once dirname(__DIR__) . '/configuracao/conexao_banco.php';
require_once dirname(__DIR__) . '/configuracao/resposta_json.php';

$METHOD = $_SERVER['REQUEST_METHOD'];
$acao = $_GET['acao'] ?? null;
$input = file_get_contents('php://input');
$data = is_array(json_decode($input, true)) ? json_decode($input, true) : [];

try {
    switch ($METHOD) {
        case 'GET':
            if ($acao === 'listar') {
                $stmt = $conexao_pdo->query('SELECT * FROM descontos_config ORDER BY id_desconto DESC');
                $linhas = $stmt->fetchAll(PDO::FETCH_ASSOC);
                enviar_resposta_json(resposta_json(true, 'Descontos carregados.', ['descontos' => $linhas]));
            }
            enviar_resposta_json(resposta_json(false, 'Ação GET inválida.', ['acao' => $acao]), 400);
            break;

        case 'POST':
            if ($acao === 'cadastrar') {
                if (empty($data['nome_promocao'])) {
                    enviar_resposta_json(resposta_json(false, 'Nome da promoção é obrigatório.', new stdClass()), 400);
                }
                $stmt = $conexao_pdo->prepare(
                    'INSERT INTO descontos_config (nome_promocao, codigo_desconto, tipo_desconto, valor, ativo) VALUES (?, ?, ?, ?, 1)'
                );
                $stmt->execute([
                    $data['nome_promocao'],
                    !empty($data['codigo_desconto']) ? $data['codigo_desconto'] : null,
                    $data['tipo_desconto'] ?? 'porcentagem',
                    (float) ($data['valor'] ?? 0),
                ]);
                enviar_resposta_json(resposta_json(true, 'Desconto cadastrado.', ['id_desconto' => (int) $conexao_pdo->lastInsertId()]));
            }

            if ($acao === 'editar') {
                $id = (int) ($data['id_desconto'] ?? 0);
                if ($id < 1 || empty($data['nome_promocao'])) {
                    enviar_resposta_json(resposta_json(false, 'Dados incompletos.', new stdClass()), 400);
                }
                $stmt = $conexao_pdo->prepare(
                    'UPDATE descontos_config SET nome_promocao = ?, codigo_desconto = ?, tipo_desconto = ?, valor = ? WHERE id_desconto = ?'
                );
                $stmt->execute([
                    $data['nome_promocao'],
                    !empty($data['codigo_desconto']) ? $data['codigo_desconto'] : null,
                    $data['tipo_desconto'] ?? 'porcentagem',
                    (float) ($data['valor'] ?? 0),
                    $id,
                ]);
                enviar_resposta_json(resposta_json(true, 'Desconto atualizado.', new stdClass()));
            }

            if ($acao === 'alternar_ativacao') {
                $id = (int) ($data['id_desconto'] ?? 0);
                if ($id < 1) {
                    enviar_resposta_json(resposta_json(false, 'ID inválido.', new stdClass()), 400);
                }
                $stmt = $conexao_pdo->prepare('UPDATE descontos_config SET ativo = NOT ativo WHERE id_desconto = ?');
                $stmt->execute([$id]);
                enviar_resposta_json(resposta_json(true, 'Ativação alternada.', new stdClass()));
            }

            enviar_resposta_json(resposta_json(false, 'Ação POST inválida.', ['acao' => $acao]), 400);
            break;

        default:
            enviar_resposta_json(resposta_json(false, 'Método não suportado.', new stdClass()), 405);
    }
} catch (Throwable $e) {
    enviar_resposta_json(resposta_json(false, 'Erro interno: ' . $e->getMessage(), new stdClass()), 500);
}
