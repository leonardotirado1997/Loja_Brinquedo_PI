<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

exigir_login();
garantir_tabelas_vendas();

$pedidos = db()->query(
    'SELECT p.id, p.status, p.forma_pagamento, p.total, p.criado_em, c.nome AS cliente_nome
     FROM pedidos p
     INNER JOIN clientes c ON c.id = p.cliente_id
     ORDER BY p.id DESC
     LIMIT 100'
)->fetchAll();

$pageTitle = 'Pedidos';
$activeMenu = 'pedidos';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="page-head">
    <div>
        <h1>Pedidos</h1>
        <p>Compras feitas pelos clientes da loja.</p>
    </div>
</section>

<?php if (!$pedidos): ?>
    <section class="card empty">
        <?= icon('carrinho') ?>
        <p>Nenhum pedido foi finalizado ainda.</p>
    </section>
<?php else: ?>
    <section class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Pedido</th>
                        <th>Cliente</th>
                        <th>Data</th>
                        <th>Pagamento</th>
                        <th>Total</th>
                        <th>Situação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pedidos as $pedido): ?>
                        <tr>
                            <td><a href="<?= e(base_url('pedidos/visualizar.php?id=' . (int) $pedido['id'])) ?>">#<?= (int) $pedido['id'] ?></a></td>
                            <td><?= e((string) $pedido['cliente_nome']) ?></td>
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
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
