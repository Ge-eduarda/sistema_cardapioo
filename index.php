<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Login | Sistema de Gerenciamento</title>
    <link rel="manifest" href="./manifest.json">
    <meta name="theme-color" content="#f38a00">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="Cardápio">
    <link rel="apple-touch-icon" href="./recursos/imagens/apple-touch-icon.png">
    <link rel="icon" type="image/svg+xml" href="./recursos/imagens/favicon.svg">
    <link rel="icon" type="image/png" sizes="192x192" href="./recursos/imagens/icon-192.png">
    <link rel="icon" type="image/png" sizes="512x512" href="./recursos/imagens/icon-512.png">
    <meta name="description" content="Sistema de gerenciamento de cardápio, pedidos e funcionários">
    <meta name="mobile-web-app-capable" content="yes">
    <link rel="stylesheet" href="./recursos/css/estilos.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/js/all.min.js" crossorigin="anonymous"></script>
</head>
<body id="body_index" class="login-page">
    <div class="login-container">
        <form id="form_login" class="login-form">
            <h2>Bem-vindo</h2>
            <p>Por favor, faça login na sua conta.</p>
            
            <div id="loginError" class="login-error" role="alert" aria-live="assertive"></div>
            
            <div class="input-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" placeholder="seu@email.com" required>
            </div>

            <div class="input-group input-senha-wrap">
                <label for="password">Senha</label>
                <input type="password" id="password" name="senha" placeholder="••••••••" required autocomplete="current-password">
            </div>

            <div class="options">
                <a href="./publico/autenticacao/senha.php">Esqueceu a senha?</a>
            </div>

            <button type="submit" class="login-btn btn-app btn-app--primary">
                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                <span>Entrar</span>
            </button>

            <div class="footer">
                Precisa de ajuda? <a href="./publico/painel/suporte.php">Suporte</a>
            </div>
        </form>
    </div>

    <script src="./recursos/js/ui.js"></script>
    <script src="./recursos/js/login.js"></script>
    <script src="./recursos/js/pwa.js"></script>
</body>
</html>
