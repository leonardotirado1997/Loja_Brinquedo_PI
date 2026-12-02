<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!banco_tem_tabelas()) {
    exibir_instalacao();
}

$cliente = cliente_autenticado();
if ($cliente === null) {
    $_SESSION['depois_login'] = 'checkout.php';
    flash('aviso', 'Faça login para finalizar a compra.');
    redirect('clientes/login.php');
}

$clienteLogado = $cliente;
$clienteId = (int) $cliente['id'];
$itens = listar_carrinho($clienteId);

if (!$itens) {
    flash('aviso', 'Seu carrinho está vazio.');
    redirect('carrinho.php');
}

if (carrinho_tem_pendencia($itens)) {
    flash('erro', 'Há itens sem estoque no carrinho. Ajuste antes de pagar.');
    redirect('carrinho.php');
}

$forma = (string) ($_POST['forma'] ?? 'credito');
if (!isset(formas_pagamento()[$forma])) {
    $forma = 'credito';
}

$cartao = [
    'nome' => trim((string) ($_POST['cartao_nome'] ?? '')),
    'numero' => trim((string) ($_POST['cartao_numero'] ?? '')),
    'validade' => trim((string) ($_POST['cartao_validade'] ?? '')),
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificar_csrf();
    $final = '';

    if ($forma === 'credito' || $forma === 'debito') {
        $validacao = validar_dados_cartao($_POST);
        $erros = $validacao['erros'];
        $cartao['nome'] = $validacao['nome'];
        $cartao['numero'] = $validacao['numero'];
        $cartao['validade'] = $validacao['validade'];
        $final = $validacao['final'];
    }

    if (!$erros) {
        try {
            $pedidoId = finalizar_pedido($clienteId, $forma, $final);
            flash('sucesso', 'Pedido registrado. Confira os dados do pagamento.');
            redirect('pedido.php?id=' . $pedidoId);
        } catch (RuntimeException $e) {
            if ($e instanceof PDOException) {
                throw $e;
            }
            flash('erro', $e->getMessage());
            redirect('carrinho.php');
        }
    }
}

$total = total_carrinho($itens);
$pageTitle = 'Finalizar compra';
require __DIR__ . '/includes/loja-header.php';
?>
<section class="page-head">
    <div>
        <h1>Finalizar compra</h1>
        <p>Escolha crédito, débito, Pix ou boleto. O pagamento desta loja é uma simulação: nada é cobrado de verdade.
        </p>
    </div>
</section>

<div class="checkout-layout">
    <form class="card checkout-form" method="post" action="">
        <?= csrf_field() ?>
        <fieldset class="pagamento-opcoes">
            <legend>Forma de pagamento</legend>
            <?php
            $opcoes = [
                'credito' => ['Cartão de crédito', 'cartao'],
                'debito' => ['Cartão de débito', 'cartao'],
                'pix' => ['Pix', 'pix'],
                'boleto' => ['Boleto', 'boleto'],
            ];
            foreach ($opcoes as $chave => [$rotulo, $icone]):
                ?>
                <label class="pagamento-opcao">
                    <input type="radio" name="forma" value="<?= e($chave) ?>" <?= $forma === $chave ? 'checked' : '' ?>>
                    <?= icon($icone) ?>
                    <span><?= e($rotulo) ?></span>
                </label>
            <?php endforeach; ?>
        </fieldset>

        <?php $painelAtivo = ($forma === 'pix' || $forma === 'boleto') ? $forma : 'cartao'; ?>
        <div class="pagamento-painel" data-painel="cartao" <?= $painelAtivo === 'cartao' ? '' : 'hidden' ?>>
            <p class="help">Guardamos só os 4 últimos dígitos. O CVV não fica salvo. Para testar, use 4242 4242 4242
                4242, uma validade futura e um CVV de 3 dígitos.</p>
            <div class="form-grid">
                <div class="field field-full">
                    <label for="cartao_nome">Nome no cartão</label>
                    <input id="cartao_nome" name="cartao_nome" maxlength="80" autocomplete="cc-name"
                        value="<?= e($cartao['nome']) ?>" <?= $painelAtivo === 'cartao' ? '' : 'disabled' ?>>
                    <?= erro_campo($erros, 'cartao_nome') ?>
                </div>
                <div class="field field-full">
                    <label for="cartao_numero">Número do cartão</label>
                    <input id="cartao_numero" name="cartao_numero" inputmode="numeric" maxlength="23"
                        autocomplete="cc-number" placeholder="0000 0000 0000 0000" value="<?= e($cartao['numero']) ?>"
                        <?= $painelAtivo === 'cartao' ? '' : 'disabled' ?>>
                    <?= erro_campo($erros, 'cartao_numero') ?>
                </div>
                <div class="field">
                    <label for="cartao_validade">Validade</label>
                    <input id="cartao_validade" name="cartao_validade" inputmode="numeric" maxlength="5"
                        autocomplete="cc-exp" placeholder="MM/AA" value="<?= e($cartao['validade']) ?>"
                        <?= $painelAtivo === 'cartao' ? '' : 'disabled' ?>>
                    <?= erro_campo($erros, 'cartao_validade') ?>
                </div>
                <div class="field">
                    <label for="cartao_cvv">CVV</label>
                    <input id="cartao_cvv" name="cartao_cvv" inputmode="numeric" maxlength="4" autocomplete="cc-csc"
                        placeholder="123" value="" <?= $painelAtivo === 'cartao' ? '' : 'disabled' ?>>
                    <?= erro_campo($erros, 'cartao_cvv') ?>
                </div>
            </div>
        </div>

        <div class="pagamento-painel" data-painel="pix" <?= $painelAtivo === 'pix' ? '' : 'hidden' ?>>
            <p>Ao confirmar, o pedido gera um código Pix de demonstração. Ele não envia dinheiro para nenhum banco.</p>
        </div>

        <div class="pagamento-painel" data-painel="boleto" <?= $painelAtivo === 'boleto' ? '' : 'hidden' ?>>
            <p>Ao confirmar, o pedido gera uma linha digitável de demonstração, com vencimento em 3 dias. Esse boleto
                não pode ser pago em banco.</p>
        </div>

        <?php if ($erros): ?>
            <div class="alert alert-erro">Revise o pagamento antes de confirmar.</div>
        <?php endif; ?>

        <button class="btn btn-primary" type="submit">Confirmar pedido · <?= e(dinheiro($total)) ?></button>
    </form>

    <aside class="card carrinho-resumo">
        <h2>Seu pedido</h2>
        <ul class="resumo-itens">
            <?php foreach ($itens as $item): ?>
                <li>
                    <span><?= e($item['nome']) ?> <small>× <?= $item['quantidade'] ?></small></span>
                    <strong><?= e(dinheiro($item['subtotal'])) ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
        <p class="carrinho-total"><span>Total</span> <strong><?= e(dinheiro($total)) ?></strong></p>
        <a href="<?= e(base_url('carrinho.php')) ?>">Voltar ao carrinho</a>
    </aside>
</div>
<script>
    (function () {
        const form = document.querySelector('.checkout-form');
        if (!form) return;
        const paineis = {
            credito: 'cartao',
            debito: 'cartao',
            pix: 'pix',
            boleto: 'boleto'
        };
        const blocos = form.querySelectorAll('[data-painel]');
        const camposCartao = form.querySelectorAll('[data-painel="cartao"] input');

        function sincronizar() {
            const escolhido = form.querySelector('input[name="forma"]:checked');
            const painel = paineis[escolhido ? escolhido.value : 'credito'];
            blocos.forEach(function (bloco) {
                const ativo = bloco.getAttribute('data-painel') === painel;
                bloco.hidden = !ativo;
            });
            camposCartao.forEach(function (campo) {
                campo.disabled = painel !== 'cartao';
            });
        }

        form.querySelectorAll('input[name="forma"]').forEach(function (radio) {
            radio.addEventListener('change', sincronizar);
        });
        sincronizar();
    }());
</script>
<?php require __DIR__ . '/includes/loja-footer.php'; ?>