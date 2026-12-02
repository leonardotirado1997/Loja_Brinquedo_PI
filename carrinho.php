<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!banco_tem_tabelas()) {
    exibir_instalacao();
}

$cliente = cliente_autenticado();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $acao = (string) ($_POST['acao'] ?? '');
    $produtoId = (int) ($_POST['produto_id'] ?? 0);
    $quantidade = (int) ($_POST['quantidade'] ?? 1);

    if ($cliente === null) {
        if ($acao === 'adicionar' && $produtoId > 0) {
            $_SESSION['carrinho_pendente'] = [
                'produto_id' => $produtoId,
                'quantidade' => max(1, $quantidade),
            ];
        }
        $_SESSION['depois_login'] = 'carrinho.php';
        flash('aviso', 'Faça login para adicionar produtos ao carrinho.');
        redirect('clientes/login.php');
    }

    $clienteId = (int) $cliente['id'];

    if ($acao === 'adicionar') {
        $resultado = adicionar_ao_carrinho($clienteId, $produtoId, $quantidade);
        if ($resultado === 'ok') {
            flash('sucesso', 'Brinquedo adicionado ao carrinho.');
        } elseif ($resultado === 'ajustado') {
            flash('aviso', 'A quantidade foi ajustada ao estoque disponível.');
        } else {
            flash('erro', $resultado);
            redirect('produto.php?id=' . $produtoId);
        }
        redirect('carrinho.php');
    }

    if ($acao === 'atualizar') {
        $aviso = atualizar_item_carrinho($clienteId, $produtoId, $quantidade);
        flash($aviso === '' ? 'sucesso' : 'aviso', $aviso === '' ? 'Quantidade atualizada.' : $aviso);
        redirect('carrinho.php');
    }

    if ($acao === 'remover') {
        remover_item_carrinho($clienteId, $produtoId);
        flash('sucesso', 'Item removido do carrinho.');
        redirect('carrinho.php');
    }

    redirect('carrinho.php');
}

if ($cliente === null) {
    $_SESSION['depois_login'] = 'carrinho.php';
    flash('aviso', 'Faça login para acessar seu carrinho.');
    redirect('clientes/login.php');
}

$clienteLogado = $cliente;
$itens = listar_carrinho((int) $cliente['id']);
$total = total_carrinho($itens);
$pendencia = carrinho_tem_pendencia($itens);

$pageTitle = 'Carrinho';
require __DIR__ . '/includes/loja-header.php';
?>
<section class="page-head">
    <div>
        <h1><?= icon('carrinho') ?> Carrinho</h1>
        <p>Confira os brinquedos antes de finalizar a compra.</p>
    </div>
    <a class="btn btn-ghost" href="<?= e(base_url('loja.php')) ?>">Continuar comprando</a>
</section>

<?php if (!$itens): ?>
    <section class="card empty">
        <?= icon('carrinho') ?>
        <h2>Seu carrinho está vazio</h2>
        <p>Quando o administrador publicar brinquedos, eles podem entrar aqui.</p>
        <p><a class="btn btn-primary" href="<?= e(base_url('loja.php')) ?>">Ver brinquedos</a></p>
    </section>
<?php else: ?>
    <div class="checkout-layout">
        <section class="card carrinho-lista">
            <?php foreach ($itens as $item): ?>
                <article class="carrinho-item<?= $item['disponivel'] ? '' : ' is-problema' ?>">
                    <?php if (!empty($item['imagem'])): ?>
                        <img src="<?= e(url_upload((string) $item['imagem'])) ?>" alt="<?= e('Foto de ' . $item['nome']) ?>">
                    <?php else: ?>
                        <span class="carrinho-sem-foto" aria-hidden="true"><?= icon('imagem') ?></span>
                    <?php endif; ?>
                    <div>
                        <h2><a href="<?= e(base_url('produto.php?id=' . $item['produto_id'])) ?>"><?= e($item['nome']) ?></a>
                        </h2>
                        <p class="muted"><?= e(dinheiro($item['preco'])) ?></p>
                        <?php if (!$item['disponivel']): ?>
                            <p class="field-error">Indisponível no estoque atual. Remova ou diminua a quantidade.</p>
                        <?php endif; ?>
                        <form class="carrinho-acoes" method="post" action="">
                            <?= csrf_field() ?>
                            <input type="hidden" name="produto_id" value="<?= $item['produto_id'] ?>">
                            <input type="hidden" name="acao" value="atualizar">
                            <label class="qtd-campo" for="qtd-<?= $item['produto_id'] ?>">Qtd</label>
                            <input id="qtd-<?= $item['produto_id'] ?>" name="quantidade" type="number" min="1"
                                max="<?= max(1, $item['estoque']) ?>" value="<?= $item['quantidade'] ?>" <?= $item['estoque'] < 1 ? 'disabled' : '' ?>>
                            <button class="btn btn-ghost btn-small" type="submit">Atualizar</button>
                            <button class="btn btn-danger btn-small" type="submit" name="acao" value="remover">Remover</button>
                        </form>
                    </div>
                    <strong class="carrinho-subtotal"><?= e(dinheiro($item['subtotal'])) ?></strong>
                </article>
            <?php endforeach; ?>
        </section>
        <aside class="card carrinho-resumo">
            <h2>Resumo</h2>
            <p class="carrinho-total"><span>Total</span> <strong><?= e(dinheiro($total)) ?></strong></p>
            <?php if ($pendencia): ?>
                <p class="field-error">Ajuste os itens indisponíveis para finalizar.</p>
            <?php else: ?>
                <a class="btn btn-primary btn-block" href="<?= e(base_url('checkout.php')) ?>">Finalizar compra</a>
            <?php endif; ?>
        </aside>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/loja-footer.php'; ?>