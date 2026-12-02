<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!banco_tem_tabelas()) {
    exibir_instalacao();
}

$cliente = cliente_autenticado();
if ($cliente === null) {
    $_SESSION['depois_login'] = 'meus-pedidos.php';
    flash('aviso', 'Faça login para ver seus pedidos.');
    redirect('clientes/login.php');
}

$clienteLogado = $cliente;
$pedidoId = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    if (marcar_pedido_pago($pedidoId, (int) $cliente['id'])) {
        flash('sucesso', 'Pagamento confirmado nesta simulação.');
    } else {
        flash('aviso', 'Esse pedido não está aguardando pagamento.');
    }
    redirect('pedido.php?id=' . $pedidoId);
}

$pedido = buscar_pedido($pedidoId, (int) $cliente['id']);
if (!$pedido) {
    http_response_code(404);
    $pageTitle = 'Pedido não encontrado';
    require __DIR__ . '/includes/loja-header.php';
    ?>
    <section class="card empty">
        <h1>Pedido não encontrado</h1>
        <p><a class="btn btn-primary" href="<?= e(base_url('meus-pedidos.php')) ?>">Ver meus pedidos</a></p>
    </section>
    <?php
    require __DIR__ . '/includes/loja-footer.php';
    exit;
}

$pageTitle = 'Pedido ' . $pedidoId;
require __DIR__ . '/includes/loja-header.php';
$vencimento = '';
if (!empty($pedido['vencimento'])) {
    $data = DateTime::createFromFormat('Y-m-d', (string) $pedido['vencimento']);
    $vencimento = $data ? $data->format('d/m/Y') : '';
}
?>
<section class="page-head">
    <div>
        <h1>Pedido #<?= $pedidoId ?></h1>
        <p>Feito em <?= e(data_br((string) $pedido['criado_em'])) ?>.</p>
    </div>
    <?= badge_pedido((string) $pedido['status']) ?>
</section>

<div class="checkout-layout">
    <section class="card">
        <h2>Itens</h2>
        <ul class="resumo-itens">
            <?php foreach ($pedido['itens'] as $item): ?>
                <li>
                    <span><?= e((string) $item['nome']) ?> <small>× <?= (int) $item['quantidade'] ?></small></span>
                    <strong><?= e(dinheiro((float) $item['preco_unitario'] * (int) $item['quantidade'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="carrinho-total"><span>Total</span> <strong><?= e(dinheiro($pedido['total'])) ?></strong></p>
    </section>

    <aside class="card carrinho-resumo">
        <h2><?= e(rotulo_pagamento((string) $pedido['forma_pagamento'])) ?></h2>
        <?php if ($pedido['forma_pagamento'] === 'credito' || $pedido['forma_pagamento'] === 'debito'): ?>
            <p><?= e((string) $pedido['resumo_pagamento']) ?></p>
        <?php endif; ?>

        <?php if ($pedido['forma_pagamento'] === 'pix' && $pedido['codigo_pagamento']): ?>
            <p class="help">Código Pix de demonstração. Nenhum banco recebe este valor.</p>
            <p class="codigo-pagamento"><?= e((string) $pedido['codigo_pagamento']) ?></p>
        <?php endif; ?>

        <?php if ($pedido['forma_pagamento'] === 'boleto' && $pedido['codigo_pagamento']): ?>
            <p class="help">Linha digitável de
                demonstração<?= $vencimento !== '' ? '. Vencimento em ' . e($vencimento) : '' ?>.</p>
            <p class="codigo-pagamento"><?= e((string) $pedido['codigo_pagamento']) ?></p>
        <?php endif; ?>

        <?php if ($pedido['status'] === 'pago' && ($pedido['forma_pagamento'] === 'credito' || $pedido['forma_pagamento'] === 'debito')): ?>
            <p class="help">Cartão aprovado nesta simulação. O número completo não foi armazenado.</p>
        <?php endif; ?>

        <?php if ($pedido['status'] === 'aguardando_pagamento'): ?>
            <form method="post" action="">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $pedidoId ?>">
                <button class="btn btn-primary btn-block" type="submit">Já realizei o pagamento</button>
            </form>
        <?php endif; ?>

        <p><a href="<?= e(base_url('meus-pedidos.php')) ?>">Ver meus pedidos</a></p>
        <p><a href="<?= e(base_url('loja.php')) ?>">Continuar comprando</a></p>
    </aside>
</div>
<?php require __DIR__ . '/includes/loja-footer.php'; ?>