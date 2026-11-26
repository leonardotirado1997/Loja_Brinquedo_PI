<?php

declare(strict_types=1);

/**
 * Autenticação dos clientes da Toy Mania.
 * Separada da autenticação dos funcionários.
 */

function cliente_autenticado(): ?array
{
    if (empty($_SESSION['cliente_id'])) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, nome, email, telefone
         FROM clientes
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        'id' => (int) $_SESSION['cliente_id']
    ]);

    $cliente = $stmt->fetch();

    if (!$cliente) {
        unset($_SESSION['cliente_id']);
        return null;
    }

    return $cliente;
}

function exigir_cliente_login(): array
{
    $cliente = cliente_autenticado();

    if ($cliente === null) {
        flash('aviso', 'Faça login para adicionar produtos ao carrinho.');
        redirect('clientes/login.php');
    }

    return $cliente;
}
