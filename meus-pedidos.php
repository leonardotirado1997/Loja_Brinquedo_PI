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
garantir_tabelas_vendas();
$stmt = db()->prepare(
    'SELECT id, status, forma_pagamento, total, criado_em
     FROM pedidos
     WHERE cliente_id = :cliente
     ORDER BY id DESC'
);
$stmt->execute(['cliente' => (int) $cliente['id']]);
$pedidos = $stmt->fetchAll();

$pageTitle = 'Meus pedidos';
require __DIR__ . '/includes/loja-header.php';
?>
<section class="page-head">
    <div>
        <h1>Meus pedidos</h1>
        <p>Acompanhe as compras feitas na Toy Mania.</p>
    </div>
</section>

<?php if (!$pedidos): ?>
    <section class="card empty">
        <?= icon('carrinho') ?>
        <p>Você ainda não finalizou nenhuma compra.</p>
        <p><a class="btn btn-primary" href="<?= e(base_url('loja.php')) ?>">Ver brinquedos</a></p>
    </section>
<?php else: ?>
    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Data</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td><a
                                    href="<?= e(base_url('pedido.php?id=' . (int) $pedido['id'])) ?>">#<?= (int) $pedido['id'] ?></a>
                            </td>
                            <td><?= e(data_br((string) $pedido['criado_em'])) ?></td>
                            <td><?= e(rotulo_pagamento((string) $pedido['forma_pagamento'])) ?></td>
                            <td><?= e(dinheiro($pedido['total'])) ?></td>
                            <td><?= badge_pedido((string) $pedido['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php require __DIR__ . '/includes/loja-footer.php'; ?>