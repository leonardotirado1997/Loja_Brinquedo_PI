<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

if (!banco_tem_tabelas()) {
    exibir_instalacao();
}

$clienteLogado = cliente_autenticado();

if ($clienteLogado === null) {
    flash('aviso', 'Faça login para acessar seu carrinho.');
    redirect('clientes/login.php');
}

$pageTitle = 'Meu carrinho';

require __DIR__ . '/includes/loja-header.php';
?>

<section class="card">
    <h1>Meu carrinho</h1>

    <p>Seus produtos adicionados aparecerão aqui.</p>

    <p class="muted">Seu carrinho ainda está vazio.</p>

    <a class="btn btn-primary" href="<?= e(base_url('loja.php')) ?>">
        Continuar comprando
    </a>
</section>

<?php require __DIR__ . '/includes/loja-footer.php'; ?>