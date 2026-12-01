<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';

exigir_login();

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    if (marcar_pedido_pago($id)) {
        flash('sucesso', 'Pedido marcado como pago.');
    } else {
        flash('aviso', 'Esse pedido não está aguardando pagamento.');
    }
    redirect('pedidos/visualizar.php?id=' . $id);
}

$pedido = buscar_pedido($id);
if (!$pedido) {
    flash('erro', 'Pedido não encontrado.');
    redirect('pedidos/index.php');
}

$pageTitle = 'Pedido #' . $id;
$activeMenu = 'pedidos';
require dirname(__DIR__) . '/includes/header.php';

$vencimento = '';
if (!empty($pedido['vencimento'])) {
    $data = DateTime::createFromFormat('Y-m-d', (string) $pedido['vencimento']);
    $vencimento = $data ? $data->format('d/m/Y') : '';
}
?>
<section class="page-head">
    <div>
        <h1>Pedido #<?= $id ?></h1>
        <p><?= e((string) $pedido['cliente_nome']) ?> · <?= e((string) $pedido['cliente_email']) ?></p>
    </div>
    <?= badge_pedido((string) $pedido['status']) ?>
</section>

<section class="card">
    <dl class="detail-list">
        <dt>Data</dt>
        <dd><?= e(data_br((string) $pedido['criado_em'])) ?></dd>
        <dt>Pagamento</dt>
        <dd><?= e(rotulo_pagamento((string) $pedido['forma_pagamento'])) ?></dd>
        <dt>Resumo</dt>
        <dd><?= e((string) ($pedido['resumo_pagamento'] ?: '—')) ?></dd>
        <?php if ($vencimento !== ''): ?>
            <dt>Vencimento</dt>
            <dd><?= e($vencimento) ?></dd>
        <?php endif; ?>
        <?php if (!empty($pedido['codigo_pagamento'])): ?>
            <dt>Código</dt>
            <dd class="codigo-pagamento"><?= e((string) $pedido['codigo_pagamento']) ?></dd>
        <?php endif; ?>
        <dt>Total</dt>
        <dd><?= e(dinheiro($pedido['total'])) ?></dd>
    </dl>

    <h2 class="mt">Itens</h2>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr>
                    <th>Brinquedo</th>
                    <th>Qtd</th>
                    <th>Preço</th>
                    <th>Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedido['itens'] as $item): ?>
                    <tr>
                        <td><?= e((string) $item['nome']) ?></td>
                        <td><?= (int) $item['quantidade'] ?></td>
                        <td><?= e(dinheiro($item['preco_unitario'])) ?></td>
                        <td><?= e(dinheiro((float) $item['preco_unitario'] * (int) $item['quantidade'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pedido['status'] === 'aguardando_pagamento'): ?>
        <form method="post" action="">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <div class="form-actions">
                <button class="btn btn-primary" type="submit">Marcar como pago</button>
                <a class="btn btn-ghost" href="<?= e(base_url('pedidos/index.php')) ?>">Voltar</a>
            </div>
        </form>
    <?php else: ?>
        <p class="form-actions"><a class="btn btn-ghost" href="<?= e(base_url('pedidos/index.php')) ?>">Voltar</a></p>
    <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
