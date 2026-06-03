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
    <link rel="stylesheet" href="<?php echo htmlspecialchars(url_da_aplicacao('recursos/css/estilos.css')); ?>">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" crossorigin="anonymous"></script>
    <title>Suporte</title>
</head>
<body>
    <?php include dirname(__DIR__, 2) . '/componentes/nav.php'; ?>
    <main id="main_suporte">
        <header>
            <h2>Suporte técnico</h2>
        </header>
        <div class="suporte-card">
            <p style="color:var(--cinza-texto);">
                Em caso de dúvidas ou problemas no sistema, registre o ocorrido com o administrador da sua unidade.
            </p>
            <p style="margin-top:1.25rem;">
                <a class="btn_login" href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/pedidos.php')); ?>">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span>Voltar aos pedidos</span>
                </a>
            </p>
        </div>
    </main>
    <?php include dirname(__DIR__, 2) . '/componentes/app_boot.php'; ?>
    <script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/scripts_painel.js')); ?>"></script>
</body>
</html>
