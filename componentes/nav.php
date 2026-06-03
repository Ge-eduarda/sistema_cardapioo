<?php
require_once dirname(__DIR__) . '/configuracao/caminhos_da_aplicacao.php';
?>
<nav class="app-nav" id="app_nav" aria-label="Navegação principal">
    <h1 id="logo_nav">Sistema de <br><span>Gerenciamento</span></h1>

    <ul id="nav_link">
        <li class="pages_link">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/pedidos.php')); ?>" title="Pedidos">
                <i class="fa-solid fa-truck" aria-hidden="true"></i><span>Pedidos</span>
            </a>
        </li>

        <li class="pages_link">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/operacoes.php')); ?>" title="Operações">
                <i class="fa-solid fa-utensils" aria-hidden="true"></i><span>Operações</span>
            </a>
        </li>

        <li class="pages_link">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/cardapio.php')); ?>" title="Cardápio">
                <i class="fa-solid fa-book-open" aria-hidden="true"></i><span>Cardápio</span>
            </a>
        </li>

        <li class="pages_link">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/itens_excluidos.php')); ?>" title="Lixeira">
                <i class="fa-solid fa-trash" aria-hidden="true"></i><span>Lixeira</span>
            </a>
        </li>

        <li class="pages_link" data-nav-level="financeiro">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/financeiro.php')); ?>" title="Financeiro">
                <i class="fa-solid fa-dollar-sign" aria-hidden="true"></i><span>Financeiro</span>
            </a>
        </li>

        <li class="pages_link" data-nav-level="admin">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('publico/painel/funcionarios.php')); ?>" title="Funcionários">
                <i class="fa-solid fa-users" aria-hidden="true"></i><span>Funcionários</span>
            </a>
        </li>

        <li class="pages_link pages_link--sair">
            <a href="<?php echo htmlspecialchars(url_da_aplicacao('apis/encerrar_sessao.php')); ?>" title="Sair">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i><span>Sair</span>
            </a>
        </li>
    </ul>
</nav>
