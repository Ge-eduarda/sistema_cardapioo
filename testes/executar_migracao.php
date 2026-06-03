<?php
/**
 * Script de Migração de Banco de Dados: atualiza a estrutura para suportar mesas,
 * balcões fixos, novos campos de delivery e chaves estrangeiras.
 */
require_once dirname(__DIR__) . '/configuracao/conexao_banco.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 1. Criar tabela de mesas
    $conexao_pdo->exec("
        CREATE TABLE IF NOT EXISTS mesas (
            id_mesa INT UNSIGNED NOT NULL AUTO_INCREMENT,
            numero_mesa VARCHAR(32) NOT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id_mesa),
            UNIQUE KEY uq_numero_mesa (numero_mesa)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Inserir registros padrão de mesas
    $mesas_padrao = ['Mesa 1', 'Mesa 2', 'Mesa 3', 'Mesa 4', 'Mesa 5', 'Mesa 6', 'Mesa 7', 'Mesa 8', 'Mesa 9', 'Mesa 10'];
    $stmtMesa = $conexao_pdo->prepare("INSERT IGNORE INTO mesas (numero_mesa) VALUES (?)");
    foreach ($mesas_padrao as $m) {
        $stmtMesa->execute([$m]);
    }

    // 2. Criar tabela de balcões
    $conexao_pdo->exec("
        CREATE TABLE IF NOT EXISTS balcoes (
            id_balcao INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nome_balcao VARCHAR(32) NOT NULL,
            ativo TINYINT(1) NOT NULL DEFAULT 1,
            PRIMARY KEY (id_balcao),
            UNIQUE KEY uq_nome_balcao (nome_balcao)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // Inserir registros padrão de balcões
    $balcoes_padrao = ['Balcão 1', 'Balcão 2', 'Balcão 3', 'Balcão 4', 'Balcão 5'];
    $stmtBalcao = $conexao_pdo->prepare("INSERT IGNORE INTO balcoes (nome_balcao) VALUES (?)");
    foreach ($balcoes_padrao as $b) {
        $stmtBalcao->execute([$b]);
    }

    // Helper para adicionar coluna se não existir
    function adicionarColunaSeNaoExistir(PDO $pdo, string $tabela, string $coluna, string $definicao) {
        $q = $pdo->query("SHOW COLUMNS FROM `$tabela` LIKE '$coluna'");
        if ($q->rowCount() === 0) {
            $pdo->exec("ALTER TABLE `$tabela` ADD COLUMN `$coluna` $definicao");
            return true;
        }
        return false;
    }

    function adicionarIndiceSeNaoExistir(PDO $pdo, string $tabela, string $indice, string $definicao) {
        $q = $pdo->prepare("SHOW INDEX FROM `$tabela` WHERE Key_name = ?");
        $q->execute([$indice]);
        if ($q->rowCount() === 0) {
            $pdo->exec($definicao);
            return true;
        }
        return false;
    }

    // 3. Adicionar colunas na tabela clientes
    $cliComp = adicionarColunaSeNaoExistir($conexao_pdo, 'clientes', 'complemento', 'VARCHAR(255) DEFAULT NULL');
    $cliRef = adicionarColunaSeNaoExistir($conexao_pdo, 'clientes', 'referencia', 'VARCHAR(255) DEFAULT NULL');

    // 4. Adicionar colunas na tabela pedidos
    $pedMesa = adicionarColunaSeNaoExistir($conexao_pdo, 'pedidos', 'id_mesa', 'INT UNSIGNED DEFAULT NULL');
    $pedBalcao = adicionarColunaSeNaoExistir($conexao_pdo, 'pedidos', 'id_balcao', 'INT UNSIGNED DEFAULT NULL');
    $pedPag = adicionarColunaSeNaoExistir($conexao_pdo, 'pedidos', 'forma_pagamento', 'VARCHAR(60) DEFAULT NULL');
    $pedOrigem = adicionarIndiceSeNaoExistir($conexao_pdo, 'pedidos', 'idx_pedido_origem', 'ALTER TABLE pedidos ADD INDEX idx_pedido_origem (origem)');
    $itensObs = adicionarColunaSeNaoExistir($conexao_pdo, 'itens_do_pedido', 'observacoes', 'VARCHAR(255) DEFAULT NULL');

    // 5. Adicionar restrições de chave estrangeira em pedidos
    // Para fazer isso com segurança em MySQL, primeiro verificamos se a chave existe (ou apenas tentamos aplicar ignorando erro ou usando try-catch)
    try {
        $conexao_pdo->exec("
            ALTER TABLE pedidos
            ADD CONSTRAINT fk_pedido_mesa FOREIGN KEY (id_mesa) REFERENCES mesas (id_mesa) ON DELETE SET NULL,
            ADD CONSTRAINT fk_pedido_balcao FOREIGN KEY (id_balcao) REFERENCES balcoes (id_balcao) ON DELETE SET NULL
        ");
        $fks = true;
    } catch (PDOException $e) {
        // Provavelmente já existe
        $fks = false;
    }

    echo json_encode([
        'success' => true,
        'message' => 'Migração realizada com sucesso!',
        'detalhes' => [
            'mesas_inseridas' => count($mesas_padrao),
            'balcoes_inseridos' => count($balcoes_padrao),
            'coluna_cliente_complemento' => $cliComp ? 'adicionada' : 'já existia',
            'coluna_cliente_referencia' => $cliRef ? 'adicionada' : 'já existia',
            'coluna_pedido_id_mesa' => $pedMesa ? 'adicionada' : 'já existia',
            'coluna_pedido_id_balcao' => $pedBalcao ? 'adicionada' : 'já existia',
            'coluna_pedido_forma_pagamento' => $pedPag ? 'adicionada' : 'já existia',
            'indice_pedido_origem' => $pedOrigem ? 'adicionado' : 'já existia',
            'coluna_itens_observacoes' => $itensObs ? 'adicionada' : 'já existia',
            'chaves_estrangeiras' => $fks ? 'aplicadas' : 'já aplicadas ou erro ignorado'
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Erro durante a migração: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
