<?php
/**
 * Variáveis globais JS do painel (nível de acesso, URLs).
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../configuracao/caminhos_da_aplicacao.php';

$nivel_sessao = strtolower((string) ($_SESSION['nivel_usuario_logado'] ?? 'comum'));
$eh_admin = ($nivel_sessao === 'admin');
$pwa_js_path = __DIR__ . '/../recursos/js/pwa.js';
$pwa_js_version = filemtime($pwa_js_path) ?: time();
?>
<script>
window.__APP = Object.assign(window.__APP || {}, {
    nivel: <?php echo json_encode($nivel_sessao, JSON_UNESCAPED_UNICODE); ?>,
    isAdmin: <?php echo $eh_admin ? 'true' : 'false'; ?>,
    urlLogin: <?php echo json_encode(url_da_aplicacao('index.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>,
    urlPedidos: <?php echo json_encode(url_da_aplicacao('publico/painel/pedidos.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>,
    urlFinanceiro: <?php echo json_encode(url_da_aplicacao('publico/painel/financeiro.php'), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS); ?>
});
</script>
<script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/acesso.js')); ?>"></script>
<script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/ui.js')); ?>"></script>
<script src="<?php echo htmlspecialchars(url_da_aplicacao('recursos/js/pwa.js')) . '?v=' . $pwa_js_version; ?>"></script>
