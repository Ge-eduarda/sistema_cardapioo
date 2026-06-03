<?php
/**
 * Painel web de diagnóstico (requer sessão). Não exponha publicamente em produção sem proteção extra.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/configuracao/verificar_sessao.php';
require_once dirname(__DIR__, 2) . '/configuracao/caminhos_da_aplicacao.php';
require_once dirname(__DIR__, 2) . '/configuracao/conexao_banco.php';
require_once dirname(__DIR__, 2) . '/configuracao/verificar_sistema.php';

$relatorio = executar_verificacao_sistema($conexao_pdo);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Diagnóstico do sistema</title>
    <?php include dirname(__DIR__, 2) . '/componentes/pwa_head.php'; ?>
    <link rel="stylesheet" href="<?php echo htmlspecialchars(url_da_aplicacao('recursos/css/estilos.css')); ?>">
</head>
<body class="page-diagnostico">
    <h1>Diagnóstico do sistema</h1>
    <p><a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/pedidos.php')); ?>">← Voltar ao painel</a></p>
    <p><strong>Status geral:</strong> <?php echo $relatorio['ok'] ? 'OK' : 'Com pendências'; ?>
        · <?php echo htmlspecialchars($relatorio['timestamp']); ?></p>

    <div class="table-wrap table-responsive">
        <table>
            <thead>
                <tr>
                    <th>Grupo</th>
                    <th>Verificação</th>
                    <th>OK</th>
                    <th>Detalhe</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($relatorio['itens'] as $it): ?>
                    <tr>
                        <td><?php echo htmlspecialchars((string) $it['grupo']); ?></td>
                        <td><?php echo htmlspecialchars((string) $it['nome']); ?></td>
                        <td><?php echo $it['ok'] ? 'Sim' : 'Não'; ?></td>
                        <td><?php echo htmlspecialchars((string) $it['detalhe']); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="page-subtitle" style="margin-top:1.5rem;">Documentação: <code>docs/diagnostico_sistema.md</code></p>
</body>
</html>
