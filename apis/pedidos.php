<?php
/**
 * API de pedidos: listar, criar, itens, adicionais, status, concluir, cancelar.
 * Contrato: { "success", "message", "dados" }.
 */
require_once dirname(__DIR__) . '/configuracao/sessao_api.php';
require_once dirname(__DIR__) . '/configuracao/conexao_banco.php';
require_once dirname(__DIR__) . '/configuracao/resposta_json.php';
require_once dirname(__DIR__) . '/configuracao/auxiliar_pedidos.php';
require_once dirname(__DIR__) . '/configuracao/auxiliar_caixa.php';

$acao = $_GET['acao'] ?? '';
$metodo = $_SERVER['REQUEST_METHOD'];

$STATUS_NUM = [
    1 => 'pendente',
    2 => 'em_preparo',
    3 => 'em_entrega',
    4 => 'concluido',
    5 => 'cancelado',
];
$STATUS_STR = [
    'pendente' => 1,
    'em_preparo' => 2,
    'em_entrega' => 3,
    'concluido' => 4,
    'cancelado' => 5,
];

/**
 * Monta lista de pedidos com itens e adicionais para o painel.
 */
function montar_pedidos_listagem(PDO $conexao_pdo, bool $somente_ativos, ?string $origem = null): array
{
    global $STATUS_NUM, $STATUS_STR;
    $sql = "SELECT p.*,
                   CASE p.status_pedido
                     WHEN 1 THEN 'pendente'
                     WHEN 2 THEN 'em_preparo'
                     WHEN 3 THEN 'em_entrega'
                     WHEN 4 THEN 'concluido'
                     WHEN 5 THEN 'cancelado'
                     ELSE 'pendente'
                   END AS `status`
            FROM pedidos p";
    $condicoes = [];

    if ($somente_ativos) {
        $condicoes[] = 'p.status_pedido NOT IN (4,5)';
    }

    if ($origem !== null && $origem !== '' && in_array($origem, ['mesa', 'balcao', 'delivery'], true)) {
        $condicoes[] = 'p.origem = ' . $conexao_pdo->quote($origem);
    }

    if ($condicoes !== []) {
        $sql .= ' WHERE ' . implode(' AND ', $condicoes);
    }

    $sql .= ' ORDER BY p.id_pedido DESC LIMIT 200';

    $pedidos_rows = $conexao_pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    $resultado = [];

    foreach ($pedidos_rows as $row) {
        $pid = (int) $row['id_pedido'];

        $stc = $conexao_pdo->prepare('SELECT nome, telefone, rua, numero, bairro FROM clientes WHERE id_cliente = ?');
        $stc->execute([$row['id_cliente']]);
        $cli = $stc->fetch(PDO::FETCH_ASSOC) ?: ['nome' => null, 'telefone' => null, 'rua' => null, 'numero' => null, 'bairro' => null];

        $sti = $conexao_pdo->prepare(
            'SELECT ip.id_item_pedido, ip.id_item, ip.quantidade, ip.preco_unitario, ip.subtotal, ip.observacoes, ip.eh_combo, ip.valor_combo, ic.nome AS nome_item
             FROM itens_do_pedido ip
             INNER JOIN itens_do_cardapio ic ON ic.id_item = ip.id_item
             WHERE ip.id_pedido = ?'
        );
        $sti->execute([$pid]);
        $linhas_itens = $sti->fetchAll(PDO::FETCH_ASSOC);

        $itens = [];
        foreach ($linhas_itens as $li) {
            $iid = (int) $li['id_item_pedido'];
            $sta = $conexao_pdo->prepare(
                'SELECT ipa.id_adicional_item_pedido, ipa.id_adicional, a.nome_adicional, ipa.quantidade, ipa.valor_unitario, ipa.subtotal
                 FROM adicionais_do_item_do_pedido ipa
                 INNER JOIN adicionais a ON a.id_adicional = ipa.id_adicional
                 WHERE ipa.id_item_pedido = ?'
            );
            $sta->execute([$iid]);
            $adis = $sta->fetchAll(PDO::FETCH_ASSOC);

            $itens[] = [
                'id_item_pedido' => (int) $li['id_item_pedido'],
                'id_item' => (int) $li['id_item'],
                'nome' => $li['nome_item'],
                'quantidade' => (int) $li['quantidade'],
                'preco_unitario' => (float) $li['preco_unitario'],
                'subtotal' => (float) $li['subtotal'],
                'observacoes' => $li['observacoes'],
                'eh_combo' => (int) ($li['eh_combo'] ?? 0),
                'valor_combo' => (float) ($li['valor_combo'] ?? 0),
                'adicionais' => array_map(static function ($a) {
                    return [
                        'id_adicional_item_pedido' => (int) $a['id_adicional_item_pedido'],
                        'id_adicional' => (int) $a['id_adicional'],
                        'nome' => $a['nome_adicional'],
                        'quantidade' => (int) $a['quantidade'],
                        'valor_unitario' => (float) $a['valor_unitario'],
                        'subtotal' => (float) $a['subtotal'],
                    ];
                }, $adis),
            ];
        }

        $resultado[] = [
            'id_pedido' => $pid,
            'cliente' => $cli['nome'],
            'cliente_nome' => $cli['nome'],
            'cliente_telefone' => $cli['telefone'],
            'mesa' => $row['identificador_mesa'],
            'origem' => $row['origem'],
            'valor_total' => number_format((float) $row['valor_total'], 2, ',', '.'),
            'valor_total_numero' => (float) $row['valor_total'],
            'status' => $row['status'],
            'status_pedido' => (int) ($STATUS_STR[$row['status']] ?? 0),
            'data_pedido' => $row['data_pedido'],
            'data_criacao' => $row['data_pedido'],
            'rua' => $cli['rua'],
            'numero' => $cli['numero'],
            'bairro' => $cli['bairro'],
            'taxa_entrega' => (float) $row['taxa_entrega'],
            'desconto' => (float) $row['desconto'],
            'observacoes' => $row['observacoes'],
            'itens' => $itens,
        ];
    }

    return $resultado;
}

function sincronizar_movimentacao_pedido_concluido(PDO $conexao_pdo, int $pedido_id): void
{
    $st = $conexao_pdo->prepare('SELECT status_pedido, valor_total FROM pedidos WHERE id_pedido = ?');
    $st->execute([$pedido_id]);
    $pedido = $st->fetch(PDO::FETCH_ASSOC);
    if (!$pedido || (int) $pedido['status_pedido'] !== 4) {
        return;
    }

    $valor = (float) $pedido['valor_total'];
    $descricao = 'Entrada referente ao pedido #' . $pedido_id;
    $up = $conexao_pdo->prepare(
        "UPDATE movimentacoes_do_caixa
         SET valor = ?, descricao = ?
         WHERE id_pedido = ? AND tipo = 'entrada' AND origem = 'pedido'"
    );
    $up->execute([$valor, $descricao, $pedido_id]);

    if ($up->rowCount() > 0) {
        return;
    }

    $uid = (int) ($_SESSION['id_usuario_logado'] ?? 0) ?: null;
    $sid = obter_id_sessao_caixa_aberta($conexao_pdo);
    if (movimentacoes_do_caixa_possui_coluna_sessao($conexao_pdo)) {
        $mov = $conexao_pdo->prepare(
            'INSERT INTO movimentacoes_do_caixa (tipo, origem, valor, descricao, id_pedido, id_usuario, id_sessao_do_caixa)
             VALUES (\'entrada\', \'pedido\', ?, ?, ?, ?, ?)'
        );
        $mov->execute([$valor, $descricao, $pedido_id, $uid, $sid]);
        return;
    }

    $mov = $conexao_pdo->prepare(
        'INSERT INTO movimentacoes_do_caixa (tipo, origem, valor, descricao, id_pedido, id_usuario)
         VALUES (\'entrada\', \'pedido\', ?, ?, ?, ?)'
    );
    $mov->execute([$valor, $descricao, $pedido_id, $uid]);
}

try {
    if ($metodo === 'GET' && $acao === 'listar') {
        $somente = ($_GET['somente_ativos'] ?? '1') === '1';
        $origem = isset($_GET['origem']) ? (string) $_GET['origem'] : null;
        $lista = montar_pedidos_listagem($conexao_pdo, $somente, $origem);
        enviar_resposta_json(resposta_json(true, 'Pedidos carregados.', ['pedidos' => $lista]));
    }

    if ($metodo === 'GET' && $acao === 'detalhe') {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id < 1) {
            enviar_resposta_json(resposta_json(false, 'ID inválido.', ['pedido' => null]), 400);
        }
        $lista = montar_pedidos_listagem($conexao_pdo, false);
        foreach ($lista as $p) {
            if ((int) $p['id_pedido'] === $id) {
                enviar_resposta_json(resposta_json(true, 'OK', ['pedido' => $p]));
            }
        }
        enviar_resposta_json(resposta_json(false, 'Pedido não encontrado.', ['pedido' => null]), 404);
    }

    $input = file_get_contents('php://input');
    $json = json_decode($input, true);

    if ($metodo === 'POST' && $acao === 'criar') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }

        $origem = preg_replace('/[^a-z_]/i', '', (string) ($json['origem'] ?? 'balcao'));
        /* Painel: mesa, balcao ou delivery. */
        if (!in_array($origem, ['mesa', 'balcao', 'delivery'], true)) {
            $origem = 'balcao';
        }

        $id_mesa = isset($json['id_mesa']) ? (int) $json['id_mesa'] : null;
        $id_balcao = isset($json['id_balcao']) ? (int) $json['id_balcao'] : null;
        $identificador_mesa = isset($json['identificador_mesa']) ? substr((string) $json['identificador_mesa'], 0, 60) : null;
        $taxa = isset($json['taxa_entrega']) ? (float) $json['taxa_entrega'] : 0;
        $desc = isset($json['desconto']) ? (float) $json['desconto'] : 0;
        $obs = isset($json['observacoes']) ? substr((string) $json['observacoes'], 0, 500) : null;
        $forma_pagamento = isset($json['forma_pagamento']) ? substr((string) $json['forma_pagamento'], 0, 60) : null;

        $id_cliente = null;
        if (!empty($json['id_cliente'])) {
            $id_cliente = (int) $json['id_cliente'];
        } elseif (!empty($json['cliente_rapido'])) {
            $cr = $json['cliente_rapido'];
            $ins = $conexao_pdo->prepare(
                'INSERT INTO clientes (nome, telefone, rua, numero, bairro, complemento, referencia) VALUES (?,?,?,?,?,?,?)'
            );
            $ins->execute([
                substr((string) ($cr['nome'] ?? 'Cliente'), 0, 120),
                isset($cr['telefone']) ? substr((string) $cr['telefone'], 0, 45) : null,
                isset($cr['rua']) ? substr((string) $cr['rua'], 0, 120) : null,
                isset($cr['numero']) ? substr((string) $cr['numero'], 0, 45) : null,
                isset($cr['bairro']) ? substr((string) $cr['bairro'], 0, 120) : null,
                isset($cr['complemento']) ? substr((string) $cr['complemento'], 0, 255) : null,
                isset($cr['referencia']) ? substr((string) $cr['referencia'], 0, 255) : null,
            ]);
            $id_cliente = (int) $conexao_pdo->lastInsertId();
        }

        $uid = (int) ($_SESSION['id_usuario_logado'] ?? 0) ?: null;

        $conexao_pdo->beginTransaction();
        try {
            $ins = $conexao_pdo->prepare(
                'INSERT INTO pedidos (id_cliente, valor_total, origem, identificador_mesa, id_mesa, id_balcao, status_pedido, id_usuario, taxa_entrega, desconto, observacoes, forma_pagamento)
                 VALUES (?, 0, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?)'
            );
            $ins->execute([$id_cliente, $origem, $identificador_mesa, $id_mesa, $id_balcao, $uid, $taxa, $desc, $obs, $forma_pagamento]);
            $pid = (int) $conexao_pdo->lastInsertId();
            recalcular_total_pedido($conexao_pdo, $pid);
            $conexao_pdo->commit();
            enviar_resposta_json(resposta_json(true, 'Pedido criado.', ['id_pedido' => $pid]));
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }
    }

    if ($metodo === 'POST' && $acao === 'adicionar_item') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }

        $id_pedido = (int) ($json['id_pedido'] ?? $json['pedido_id'] ?? 0);
        $id_item = (int) ($json['id_item'] ?? $json['item_id'] ?? 0);
        $qtd = max(1, (int) ($json['quantidade'] ?? 1));
        $eh_combo = !empty($json['eh_combo']) ? 1 : 0;
        $valor_combo = isset($json['valor_combo']) ? (float) $json['valor_combo'] : 0.00;

        if ($id_pedido < 1 || $id_item < 1) {
            enviar_resposta_json(resposta_json(false, 'id_pedido e id_item são obrigatórios.', new stdClass()), 400);
        }

    $st = $conexao_pdo->prepare('SELECT status_pedido FROM pedidos WHERE id_pedido = ?');
    $st->execute([$id_pedido]);
    $stt = (int) $st->fetchColumn();
    if ($stt < 1 || $stt === 5) {
        enviar_resposta_json(resposta_json(false, 'Pedido não permite alteração.', new stdClass()), 400);
    }
    if ($stt === 4) {
        $conexao_pdo->prepare('UPDATE pedidos SET status_pedido = 1 WHERE id_pedido = ?')->execute([$id_pedido]);
    }
        $st = $conexao_pdo->prepare('SELECT preco, id_categoria FROM itens_do_cardapio WHERE id_item = ? AND ativo = 1');
        $st->execute([$id_item]);
        $item_cardapio = $st->fetch(PDO::FETCH_ASSOC);
        $preco = (float) ($item_cardapio['preco'] ?? 0);
        if ($preco <= 0) {
            enviar_resposta_json(resposta_json(false, 'Item do cardápio inválido ou inativo.', new stdClass()), 400);
        }

        $categoria_item = (int) $item_cardapio['id_categoria'];
        $subtotal = round($qtd * ($preco + $valor_combo), 2);
        $observacoes = trim($json['observacoes'] ?? '');
        $conexao_pdo->beginTransaction();
        try {
            $ins = $conexao_pdo->prepare(
                'INSERT INTO itens_do_pedido (id_pedido, id_item, quantidade, preco_unitario, subtotal, eh_combo, valor_combo, observacoes) VALUES (?,?,?,?,?,?,?,?)'
            );
            $ins->execute([$id_pedido, $id_item, $qtd, $preco, $subtotal, $eh_combo, $valor_combo, $observacoes]);
            $id_linha = (int) $conexao_pdo->lastInsertId();

            if (!empty($json['adicionais']) && is_array($json['adicionais'])) {
                foreach ($json['adicionais'] as $ad) {
                    $aid = (int) ($ad['id_adicional'] ?? 0);
                    $qa = max(1, (int) ($ad['quantidade'] ?? 1));
                    if ($aid < 1) {
                        continue;
                    }
                    $sa = $conexao_pdo->prepare('SELECT valor_adicional, ativo FROM adicionais WHERE id_adicional = ? AND id_categoria = ?');
                    $sa->execute([$aid, $categoria_item]);
                    $rowa = $sa->fetch(PDO::FETCH_ASSOC);
                    if (!$rowa || !(int) $rowa['ativo']) {
                        continue;
                    }
                    $vu = (float) $rowa['valor_adicional'];
                    $subA = round($qa * $vu, 2);
                    $ina = $conexao_pdo->prepare(
                        'INSERT INTO adicionais_do_item_do_pedido (id_item_pedido, id_adicional, quantidade, valor_unitario, subtotal)
                         VALUES (?,?,?,?,?)'
                    );
                    $ina->execute([$id_linha, $aid, $qa, $vu, $subA]);
                }
            }

            recalcular_total_pedido($conexao_pdo, $id_pedido);
            sincronizar_movimentacao_pedido_concluido($conexao_pdo, $id_pedido);
            $conexao_pdo->commit();
            enviar_resposta_json(resposta_json(true, 'Item adicionado ao pedido.', ['id_item_pedido' => $id_linha]));
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }
    }

    if ($metodo === 'POST' && $acao === 'atualizar_status') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }
        $id_pedido = (int) ($json['id_pedido'] ?? $json['pedido_id'] ?? 0);
        $raw = $json['status'] ?? '';
        $status_num = is_numeric($raw) ? (int) $raw : ($STATUS_STR[(string) $raw] ?? 0);
        $permitidos = [1, 2, 3, 4, 5];
        if ($id_pedido < 1 || !in_array($status_num, $permitidos, true)) {
            enviar_resposta_json(resposta_json(false, 'Status ou pedido inválido.', new stdClass()), 400);
        }

        $conexao_pdo->beginTransaction();
        try {
            if ($status_num === 4) {
                recalcular_total_pedido($conexao_pdo, $id_pedido);
            }
            $up = $conexao_pdo->prepare('UPDATE pedidos SET status_pedido = ? WHERE id_pedido = ?');
            $up->execute([$status_num, $id_pedido]);
            sincronizar_movimentacao_pedido_concluido($conexao_pdo, $id_pedido);
            $conexao_pdo->commit();
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }

        $status_str = $STATUS_NUM[$status_num] ?? '';
        enviar_resposta_json(resposta_json(true, 'Status atualizado.', ['id_pedido' => $id_pedido, 'status' => $status_str, 'status_pedido' => $status_num]));
    }

    if ($metodo === 'POST' && $acao === 'concluir') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }
        $id_pedido = (int) ($json['id_pedido'] ?? $json['pedido_id'] ?? 0);
        if ($id_pedido < 1) {
            enviar_resposta_json(resposta_json(false, 'id_pedido obrigatório.', new stdClass()), 400);
        }

        $conexao_pdo->beginTransaction();
        try {
            recalcular_total_pedido($conexao_pdo, $id_pedido);
            $st = $conexao_pdo->prepare('SELECT valor_total, status_pedido FROM pedidos WHERE id_pedido = ?');
            $st->execute([$id_pedido]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row || (int) $row['status_pedido'] === 5) {
                $conexao_pdo->rollBack();
                enviar_resposta_json(resposta_json(false, 'Pedido inválido ou cancelado.', new stdClass()), 400);
            }

            if ((int) $row['status_pedido'] === 4) {
                $conexao_pdo->rollBack();
                enviar_resposta_json(resposta_json(false, 'Pedido já está concluído.', new stdClass()), 400);
            }

            $valor = (float) $row['valor_total'];
            $up = $conexao_pdo->prepare('UPDATE pedidos SET status_pedido = 4 WHERE id_pedido = ?');
            $up->execute([$id_pedido]);

            $uid = (int) ($_SESSION['id_usuario_logado'] ?? 0) ?: null;
            $sid = obter_id_sessao_caixa_aberta($conexao_pdo);
            if (movimentacoes_do_caixa_possui_coluna_sessao($conexao_pdo)) {
                $mov = $conexao_pdo->prepare(
                    'INSERT INTO movimentacoes_do_caixa (tipo, origem, valor, descricao, id_pedido, id_usuario, id_sessao_do_caixa)
                     VALUES (\'entrada\', \'pedido\', ?, ?, ?, ?, ?)'
                );
                $mov->execute([
                    $valor,
                    'Entrada referente ao pedido #' . $id_pedido,
                    $id_pedido,
                    $uid,
                    $sid,
                ]);
            } else {
                $mov = $conexao_pdo->prepare(
                    'INSERT INTO movimentacoes_do_caixa (tipo, origem, valor, descricao, id_pedido, id_usuario)
                     VALUES (\'entrada\', \'pedido\', ?, ?, ?, ?)'
                );
                $mov->execute([
                    $valor,
                    'Entrada referente ao pedido #' . $id_pedido,
                    $id_pedido,
                    $uid,
                ]);
            }

            $conexao_pdo->commit();
            enviar_resposta_json(resposta_json(true, 'Pedido concluído e registrado no caixa.', ['id_pedido' => $id_pedido]));
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }
    }

    if ($metodo === 'POST' && $acao === 'cancelar') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }
        $id_pedido = (int) ($json['id_pedido'] ?? $json['pedido_id'] ?? 0);
        if ($id_pedido < 1) {
            enviar_resposta_json(resposta_json(false, 'id_pedido obrigatório.', new stdClass()), 400);
        }

        $up = $conexao_pdo->prepare('UPDATE pedidos SET status_pedido = 5 WHERE id_pedido = ?');
        $up->execute([$id_pedido]);

        enviar_resposta_json(resposta_json(true, 'Pedido cancelado.', ['id_pedido' => $id_pedido]));
    }

    if ($metodo === 'POST' && $acao === 'atualizar_quantidade_item') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON invalido.', new stdClass()), 400);
        }
        $id_item_pedido = (int) ($json['id_item_pedido'] ?? 0);
        $quantidade = max(1, (int) ($json['quantidade'] ?? 1));
        if ($id_item_pedido < 1) {
            enviar_resposta_json(resposta_json(false, 'id_item_pedido obrigatorio.', new stdClass()), 400);
        }

        $st = $conexao_pdo->prepare(
            'SELECT ip.id_pedido, ip.preco_unitario, ip.valor_combo, p.status_pedido
             FROM itens_do_pedido ip
             INNER JOIN pedidos p ON p.id_pedido = ip.id_pedido
             WHERE ip.id_item_pedido = ?'
        );
        $st->execute([$id_item_pedido]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            enviar_resposta_json(resposta_json(false, 'Item do pedido nao encontrado.', new stdClass()), 404);
        }
        if ((int) $row['status_pedido'] === 5) {
            enviar_resposta_json(resposta_json(false, 'Pedido cancelado.', new stdClass()), 400);
        }

        $id_pedido = (int) $row['id_pedido'];
        $preco_unitario = (float) $row['preco_unitario'];
        $valor_combo = (float) ($row['valor_combo'] ?? 0);
        $subtotal = round(($preco_unitario + $valor_combo) * $quantidade, 2);

        $conexao_pdo->beginTransaction();
        try {
            $up = $conexao_pdo->prepare(
                'UPDATE itens_do_pedido SET quantidade = ?, subtotal = ? WHERE id_item_pedido = ?'
            );
            $up->execute([$quantidade, $subtotal, $id_item_pedido]);

            $upAdicionais = $conexao_pdo->prepare(
                'UPDATE adicionais_do_item_do_pedido
                 SET quantidade = ?, subtotal = valor_unitario * ?
                 WHERE id_item_pedido = ?'
            );
            $upAdicionais->execute([$quantidade, $quantidade, $id_item_pedido]);

            recalcular_total_pedido($conexao_pdo, $id_pedido);
            sincronizar_movimentacao_pedido_concluido($conexao_pdo, $id_pedido);
            $conexao_pdo->commit();
            enviar_resposta_json(resposta_json(true, 'Quantidade atualizada.', [
                'id_item_pedido' => $id_item_pedido,
                'quantidade' => $quantidade,
                'id_pedido' => $id_pedido,
            ]));
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }
    }

    if ($metodo === 'POST' && $acao === 'remover_item') {
        if (!is_array($json)) {
            enviar_resposta_json(resposta_json(false, 'JSON inválido.', new stdClass()), 400);
        }
        $id_item_pedido = (int) ($json['id_item_pedido'] ?? 0);
        if ($id_item_pedido < 1) {
            enviar_resposta_json(resposta_json(false, 'id_item_pedido obrigatório.', new stdClass()), 400);
        }

        $st = $conexao_pdo->prepare(
            'SELECT ip.id_pedido, p.status_pedido
             FROM itens_do_pedido ip
             INNER JOIN pedidos p ON p.id_pedido = ip.id_pedido
             WHERE ip.id_item_pedido = ?'
        );
        $st->execute([$id_item_pedido]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            enviar_resposta_json(resposta_json(false, 'Item do pedido não encontrado.', new stdClass()), 404);
        }
        $id_pedido = (int) $row['id_pedido'];
        if ((int) $row['status_pedido'] === 5) {
            enviar_resposta_json(resposta_json(false, 'Pedido cancelado.', new stdClass()), 400);
        }

        $conexao_pdo->beginTransaction();
        try {
            $del = $conexao_pdo->prepare('DELETE FROM adicionais_do_item_do_pedido WHERE id_item_pedido = ?');
            $del->execute([$id_item_pedido]);
            $delItem = $conexao_pdo->prepare('DELETE FROM itens_do_pedido WHERE id_item_pedido = ?');
            $delItem->execute([$id_item_pedido]);
            recalcular_total_pedido($conexao_pdo, $id_pedido);
            sincronizar_movimentacao_pedido_concluido($conexao_pdo, $id_pedido);
            $conexao_pdo->commit();
            enviar_resposta_json(resposta_json(true, 'Item removido do pedido.', ['id_item_pedido' => $id_item_pedido]));
        } catch (Throwable $e) {
            $conexao_pdo->rollBack();
            throw $e;
        }
    }

    enviar_resposta_json(resposta_json(false, 'Ação não reconhecida ou método inválido.', ['acao' => $acao, 'metodo' => $metodo]), 400);
} catch (Throwable $e) {
    enviar_resposta_json(resposta_json(false, 'Erro no servidor: ' . $e->getMessage(), new stdClass()), 500);
}
