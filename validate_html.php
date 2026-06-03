<?php
/**
 * Quick HTML validation for the PDV modal structure
 */

$file = __DIR__ . '/publico/painel/pedidos.php';
$content = file_get_contents($file);

// Check if PHP is valid
$output = shell_exec("php -l \"$file\" 2>&1");
echo "=== PHP Syntax Check ===\n";
echo $output . "\n\n";

// Extract the modal section for HTML validation
if (preg_match('/<div class="modal fade" id="modal_pdv_itens".*?<\/div>\s*<\/div>/s', $content, $matches)) {
    $modal_html = $matches[0];
    
    // Basic HTML checks
    echo "=== HTML Structure Validation ===\n";
    
    // Check for required IDs
    $required_ids = [
        'modal_pdv_itens',
        'pdv_busca',
        'pdv_categorias',
        'pdv_grid_produtos',
        'pdv_itens_selecionados',
        'pdv_subtotal',
        'pdv_desconto',
        'pdv_total',
        'btn_confirmar_adicao_itens',
        'pdv_modal_detalhes',
        'pdv_detalhes_conteudo',
        'btn_confirmar_detalhes_pdv'
    ];
    
    $missing = [];
    foreach ($required_ids as $id) {
        if (strpos($content, "id=\"$id\"") === false) {
            $missing[] = $id;
        } else {
            echo "✓ Found: id=\"$id\"\n";
        }
    }
    
    if (!empty($missing)) {
        echo "\n⚠ Missing IDs: " . implode(', ', $missing) . "\n";
    }
    
    // Check for required classes
    echo "\n=== CSS Classes Used ===\n";
    $required_classes = [
        'pdv-layout',
        'pdv-sidebar-left',
        'pdv-main-area',
        'pdv-sidebar-right',
        'pdv-search-box',
        'pdv-categories-list',
        'pdv-products-grid',
        'pdv-summary-header',
        'pdv-summary-items',
        'pdv-summary-footer'
    ];
    
    foreach ($required_classes as $class) {
        if (strpos($modal_html, "class=\"" . $class) !== false || strpos($modal_html, $class . "\"") !== false) {
            echo "✓ Found: class=\"$class\"\n";
        }
    }
    
    // Check modal attributes
    echo "\n=== Modal Attributes ===\n";
    $checks = [
        'aria-labelledby="titulo_modal_pdv"' => 'Aria label',
        'tabindex="-1"' => 'Tab index',
        'inert' => 'Inert attribute',
        'fade' => 'Fade transition'
    ];
    
    foreach ($checks as $attr => $label) {
        if (strpos($modal_html, $attr) !== false) {
            echo "✓ $label: $attr\n";
        }
    }
    
    echo "\n=== Overall Status ===\n";
    if (empty($missing) && strpos($output, 'No syntax errors') !== false) {
        echo "✅ HTML structure appears valid!\n";
    }
} else {
    echo "Could not extract modal section\n";
}
?>
