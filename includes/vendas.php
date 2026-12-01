<?php

declare(strict_types=1);

/**
 * Carrinho e pedidos da loja.
 * O pagamento é uma simulação do projeto: nenhum valor é cobrado
 * e o número completo do cartão nem o CVV são gravados.
 */

function garantir_tabelas_vendas(): void
{
    static $pronto = false;

    if ($pronto) {
        return;
    }

    $pdo = db();
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS carrinho_itens (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cliente_id INT NOT NULL,
            produto_id INT UNSIGNED NOT NULL,
            quantidade INT UNSIGNED NOT NULL,
            atualizado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uk_carrinho_cliente_produto (cliente_id, produto_id),
            KEY idx_carrinho_cliente (cliente_id),
            CONSTRAINT fk_carrinho_produto
                FOREIGN KEY (produto_id) REFERENCES produtos (id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT chk_carrinho_quantidade CHECK (quantidade > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS pedidos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            cliente_id INT NOT NULL,
            status ENUM('aguardando_pagamento', 'pago', 'cancelado') NOT NULL,
            forma_pagamento ENUM('credito', 'debito', 'pix', 'boleto') NOT NULL,
            total DECIMAL(10,2) NOT NULL,
            resumo_pagamento VARCHAR(160) NULL,
            codigo_pagamento VARCHAR(180) NULL,
            vencimento DATE NULL,
            criado_em DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_pedidos_cliente (cliente_id, criado_em),
            KEY idx_pedidos_status (status),
            CONSTRAINT chk_pedidos_total CHECK (total > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS pedido_itens (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            pedido_id INT UNSIGNED NOT NULL,
            produto_id INT UNSIGNED NOT NULL,
            nome VARCHAR(180) NOT NULL,
            preco_unitario DECIMAL(10,2) NOT NULL,
            quantidade INT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            KEY idx_pedido_itens_pedido (pedido_id),
            CONSTRAINT fk_pedido_itens_pedido
                FOREIGN KEY (pedido_id) REFERENCES pedidos (id)
                ON UPDATE CASCADE ON DELETE CASCADE,
            CONSTRAINT fk_pedido_itens_produto
                FOREIGN KEY (produto_id) REFERENCES produtos (id)
                ON UPDATE CASCADE ON DELETE RESTRICT,
            CONSTRAINT chk_pedido_item_quantidade CHECK (quantidade > 0)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pronto = true;
}

function formas_pagamento(): array
{
    return [
        'credito' => 'Cartão de crédito',
        'debito' => 'Cartão de débito',
        'pix' => 'Pix',
        'boleto' => 'Boleto',
    ];
}

function rotulo_pagamento(string $forma): string
{
    return formas_pagamento()[$forma] ?? $forma;
}

function rotulo_status_pedido(string $status): string
{
    return match ($status) {
        'pago' => 'Pago',
        'aguardando_pagamento' => 'Aguardando pagamento',
        'cancelado' => 'Cancelado',
        default => $status,
    };
}

function badge_pedido(string $status): string
{
    $classe = match ($status) {
        'pago' => 'badge-sucesso',
        'aguardando_pagamento' => 'badge-aviso',
        default => 'badge-neutro',
    };

    return '<span class="badge ' . $classe . '">' . e(rotulo_status_pedido($status)) . '</span>';
}

function destino_depois_login(): string
{
    $destino = (string) ($_SESSION['depois_login'] ?? 'loja.php');
    unset($_SESSION['depois_login']);

    if (preg_match('#^(loja|carrinho|checkout|meus-pedidos)\.php$#', $destino) === 1) {
        return $destino;
    }

    if (preg_match('#^produto\.php\?id=\d+$#', $destino) === 1) {
        return $destino;
    }

    return 'loja.php';
}

function carrinho_quantidade(int $clienteId): int
{
    if ($clienteId < 1) {
        return 0;
    }

    garantir_tabelas_vendas();
    $stmt = db()->prepare('SELECT COALESCE(SUM(quantidade), 0) FROM carrinho_itens WHERE cliente_id = :id');
    $stmt->execute(['id' => $clienteId]);

    return (int) $stmt->fetchColumn();
}

function listar_carrinho(int $clienteId): array
{
    garantir_tabelas_vendas();
    $stmt = db()->prepare(
        "SELECT ci.produto_id, ci.quantidade, p.nome, p.preco, p.estoque, p.status,
                (
                    SELECT i.caminho
                    FROM produto_imagens i
                    WHERE i.produto_id = p.id
                    ORDER BY i.principal DESC, i.id ASC
                    LIMIT 1
                ) AS imagem
         FROM carrinho_itens ci
         INNER JOIN produtos p ON p.id = ci.produto_id
         WHERE ci.cliente_id = :cliente
         ORDER BY ci.id DESC"
    );
    $stmt->execute(['cliente' => $clienteId]);
    $itens = $stmt->fetchAll();

    foreach ($itens as &$item) {
        $item['produto_id'] = (int) $item['produto_id'];
        $item['quantidade'] = (int) $item['quantidade'];
        $item['estoque'] = (int) $item['estoque'];
        $item['preco'] = (float) $item['preco'];
        $item['disponivel'] = $item['status'] === 'ativo' && $item['estoque'] >= $item['quantidade'] && $item['estoque'] > 0;
        $item['subtotal'] = $item['preco'] * $item['quantidade'];
    }
    unset($item);

    return $itens;
}

function total_carrinho(array $itens): float
{
    $total = 0.0;
    foreach ($itens as $item) {
        if ($item['disponivel']) {
            $total += (float) $item['subtotal'];
        }
    }

    return $total;
}

function carrinho_tem_pendencia(array $itens): bool
{
    foreach ($itens as $item) {
        if (!$item['disponivel']) {
            return true;
        }
    }

    return false;
}

function produto_compravel(int $produtoId): ?array
{
    $stmt = db()->prepare(
        "SELECT p.id, p.nome, p.preco, p.estoque, p.status
         FROM produtos p
         INNER JOIN categorias c ON c.id = p.categoria_id
         WHERE p.id = :id AND p.status = 'ativo' AND c.status = 'ativo'
         LIMIT 1"
    );
    $stmt->execute(['id' => $produtoId]);
    $produto = $stmt->fetch();

    return $produto ?: null;
}

function adicionar_ao_carrinho(int $clienteId, int $produtoId, int $quantidade): string
{
    garantir_tabelas_vendas();

    if ($quantidade < 1) {
        return 'Informe uma quantidade válida.';
    }

    $produto = produto_compravel($produtoId);
    if (!$produto) {
        return 'Esse brinquedo não está disponível.';
    }

    $estoque = (int) $produto['estoque'];
    if ($estoque < 1) {
        return 'Esse brinquedo está esgotado.';
    }

    $pdo = db();
    $atual = $pdo->prepare(
        'SELECT quantidade FROM carrinho_itens WHERE cliente_id = :cliente AND produto_id = :produto LIMIT 1'
    );
    $atual->execute(['cliente' => $clienteId, 'produto' => $produtoId]);
    $quantidadeAtual = (int) $atual->fetchColumn();
    $nova = min($estoque, $quantidadeAtual + $quantidade);

    if ($quantidadeAtual > 0) {
        $stmt = $pdo->prepare(
            'UPDATE carrinho_itens SET quantidade = :quantidade WHERE cliente_id = :cliente AND produto_id = :produto'
        );
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO carrinho_itens (cliente_id, produto_id, quantidade) VALUES (:cliente, :produto, :quantidade)'
        );
    }

    $stmt->execute([
        'cliente' => $clienteId,
        'produto' => $produtoId,
        'quantidade' => $nova,
    ]);

    if ($nova < $quantidadeAtual + $quantidade) {
        return 'ajustado';
    }

    return 'ok';
}

function atualizar_item_carrinho(int $clienteId, int $produtoId, int $quantidade): string
{
    garantir_tabelas_vendas();
    $produto = produto_compravel($produtoId);

    if (!$produto) {
        $stmt = db()->prepare('DELETE FROM carrinho_itens WHERE cliente_id = :cliente AND produto_id = :produto');
        $stmt->execute(['cliente' => $clienteId, 'produto' => $produtoId]);

        return 'Esse brinquedo saiu do carrinho porque não está mais disponível.';
    }

    $estoque = (int) $produto['estoque'];
    if ($quantidade < 1 || $estoque < 1) {
        $stmt = db()->prepare('DELETE FROM carrinho_itens WHERE cliente_id = :cliente AND produto_id = :produto');
        $stmt->execute(['cliente' => $clienteId, 'produto' => $produtoId]);

        return 'Item removido do carrinho.';
    }

    $nova = min($estoque, $quantidade);
    $stmt = db()->prepare(
        'UPDATE carrinho_itens SET quantidade = :quantidade WHERE cliente_id = :cliente AND produto_id = :produto'
    );
    $stmt->execute([
        'quantidade' => $nova,
        'cliente' => $clienteId,
        'produto' => $produtoId,
    ]);

    if ($nova < $quantidade) {
        return 'A quantidade foi ajustada ao estoque disponível.';
    }

    return '';
}

function remover_item_carrinho(int $clienteId, int $produtoId): void
{
    garantir_tabelas_vendas();
    $stmt = db()->prepare('DELETE FROM carrinho_itens WHERE cliente_id = :cliente AND produto_id = :produto');
    $stmt->execute(['cliente' => $clienteId, 'produto' => $produtoId]);
}

function cartao_luhn_valido(string $numero): bool
{
    $digitos = preg_replace('/\D/', '', $numero) ?? '';
    $tamanho = strlen($digitos);
    if ($tamanho < 13 || $tamanho > 19) {
        return false;
    }

    $soma = 0;
    $alternar = false;
    for ($i = $tamanho - 1; $i >= 0; $i--) {
        $n = (int) $digitos[$i];
        if ($alternar) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $soma += $n;
        $alternar = !$alternar;
    }

    return $soma % 10 === 0;
}

function validade_cartao_ok(string $validade): bool
{
    if (preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', $validade, $partes) !== 1) {
        return false;
    }

    $mes = (int) $partes[1];
    $ano = 2000 + (int) $partes[2];
    $fim = DateTime::createFromFormat('Y-n-j', $ano . '-' . $mes . '-1');
    if (!$fim) {
        return false;
    }

    $fim->modify('last day of this month')->setTime(23, 59, 59);

    return $fim >= new DateTime('today');
}

function validar_dados_cartao(array $origem): array
{
    $erros = [];
    $nome = trim((string) ($origem['cartao_nome'] ?? ''));
    $numero = preg_replace('/\D/', '', (string) ($origem['cartao_numero'] ?? '')) ?? '';
    $validade = trim((string) ($origem['cartao_validade'] ?? ''));
    $cvv = trim((string) ($origem['cartao_cvv'] ?? ''));

    if (mb_strlen($nome) < 3 || mb_strlen($nome) > 80) {
        $erros['cartao_nome'] = 'Informe o nome impresso no cartão.';
    }
    if (!cartao_luhn_valido($numero)) {
        $erros['cartao_numero'] = 'Informe um número de cartão válido.';
    }
    if (!validade_cartao_ok($validade)) {
        $erros['cartao_validade'] = 'Informe uma validade futura no formato MM/AA.';
    }
    if (preg_match('/^\d{3,4}$/', $cvv) !== 1) {
        $erros['cartao_cvv'] = 'Informe o CVV com 3 ou 4 dígitos.';
    }

    return [
        'erros' => $erros,
        'nome' => $nome,
        'numero' => $numero,
        'validade' => $validade,
        'final' => $erros ? '' : substr($numero, -4),
    ];
}

function linha_boleto_demonstracao(int $pedidoId, float $total): string
{
    $id = str_pad((string) $pedidoId, 10, '0', STR_PAD_LEFT);
    $centavos = str_pad((string) max(0, (int) round($total * 100)), 10, '0', STR_PAD_LEFT);
    $digitos = str_pad('00000' . $id . $centavos, 47, '0', STR_PAD_LEFT);
    $digitos = substr($digitos, 0, 47);

    return substr($digitos, 0, 5) . '.' . substr($digitos, 5, 5) . ' '
        . substr($digitos, 10, 5) . '.' . substr($digitos, 15, 6) . ' '
        . substr($digitos, 21, 5) . '.' . substr($digitos, 26, 6) . ' '
        . substr($digitos, 32, 1) . ' '
        . substr($digitos, 33, 14);
}

function finalizar_pedido(int $clienteId, string $forma, string $finalCartao = ''): int
{
    if (!isset(formas_pagamento()[$forma])) {
        throw new RuntimeException('Escolha uma forma de pagamento.');
    }

    garantir_tabelas_vendas();
    $pdo = db();
    $pdo->beginTransaction();

    try {
        $stmt = $pdo->prepare(
            "SELECT ci.produto_id, ci.quantidade, p.nome, p.preco, p.estoque, p.status
             FROM carrinho_itens ci
             INNER JOIN produtos p ON p.id = ci.produto_id
             WHERE ci.cliente_id = :cliente
             FOR UPDATE"
        );
        $stmt->execute(['cliente' => $clienteId]);
        $itens = $stmt->fetchAll();

        if (!$itens) {
            throw new RuntimeException('Seu carrinho está vazio.');
        }

        $total = 0.0;
        foreach ($itens as $item) {
            if ($item['status'] !== 'ativo' || (int) $item['estoque'] < (int) $item['quantidade']) {
                throw new RuntimeException('Há um brinquedo sem estoque no carrinho. Ajuste as quantidades para continuar.');
            }
            $total += (float) $item['preco'] * (int) $item['quantidade'];
        }

        if ($total <= 0) {
            throw new RuntimeException('Não foi possível calcular o total da compra.');
        }

        $usaCartao = $forma === 'credito' || $forma === 'debito';
        $status = $usaCartao ? 'pago' : 'aguardando_pagamento';
        $resumo = match ($forma) {
            'credito' => 'Crédito final ' . $finalCartao,
            'debito' => 'Débito final ' . $finalCartao,
            'pix' => 'Pix',
            'boleto' => 'Boleto',
            default => '',
        };

        $inserir = $pdo->prepare(
            'INSERT INTO pedidos (cliente_id, status, forma_pagamento, total, resumo_pagamento)
             VALUES (:cliente, :status, :forma, :total, :resumo)'
        );
        $inserir->execute([
            'cliente' => $clienteId,
            'status' => $status,
            'forma' => $forma,
            'total' => number_format($total, 2, '.', ''),
            'resumo' => $resumo,
        ]);
        $pedidoId = (int) $pdo->lastInsertId();

        if ($forma === 'pix') {
            $codigo = 'TM' . str_pad((string) $pedidoId, 6, '0', STR_PAD_LEFT) . strtoupper(bin2hex(random_bytes(5)));
            $atualizar = $pdo->prepare('UPDATE pedidos SET codigo_pagamento = :codigo WHERE id = :id');
            $atualizar->execute(['codigo' => $codigo, 'id' => $pedidoId]);
        }

        if ($forma === 'boleto') {
            $vencimento = (new DateTime('+3 days'))->format('Y-m-d');
            $codigo = linha_boleto_demonstracao($pedidoId, $total);
            $atualizar = $pdo->prepare(
                'UPDATE pedidos SET codigo_pagamento = :codigo, vencimento = :vencimento WHERE id = :id'
            );
            $atualizar->execute([
                'codigo' => $codigo,
                'vencimento' => $vencimento,
                'id' => $pedidoId,
            ]);
        }

        $itemStmt = $pdo->prepare(
            'INSERT INTO pedido_itens (pedido_id, produto_id, nome, preco_unitario, quantidade)
             VALUES (:pedido, :produto, :nome, :preco, :quantidade)'
        );
        $baixa = $pdo->prepare(
            'UPDATE produtos SET estoque = estoque - :quantidade WHERE id = :produto AND estoque >= :minimo'
        );

        foreach ($itens as $item) {
            $itemStmt->execute([
                'pedido' => $pedidoId,
                'produto' => (int) $item['produto_id'],
                'nome' => (string) $item['nome'],
                'preco' => $item['preco'],
                'quantidade' => (int) $item['quantidade'],
            ]);
            $baixa->execute([
                'quantidade' => (int) $item['quantidade'],
                'minimo' => (int) $item['quantidade'],
                'produto' => (int) $item['produto_id'],
            ]);
            if ($baixa->rowCount() !== 1) {
                throw new RuntimeException('O estoque mudou durante a compra. Tente novamente.');
            }
        }

        $limpar = $pdo->prepare('DELETE FROM carrinho_itens WHERE cliente_id = :cliente');
        $limpar->execute(['cliente' => $clienteId]);
        $pdo->commit();

        return $pedidoId;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function buscar_pedido(int $pedidoId, ?int $clienteId = null): ?array
{
    garantir_tabelas_vendas();
    $sql = 'SELECT p.id, p.cliente_id, p.status, p.forma_pagamento, p.total, p.resumo_pagamento,
                   p.codigo_pagamento, p.vencimento, p.criado_em, c.nome AS cliente_nome, c.email AS cliente_email
            FROM pedidos p
            INNER JOIN clientes c ON c.id = p.cliente_id
            WHERE p.id = :id';
    $params = ['id' => $pedidoId];
    if ($clienteId !== null) {
        $sql .= ' AND p.cliente_id = :cliente';
        $params['cliente'] = $clienteId;
    }
    $sql .= ' LIMIT 1';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $pedido = $stmt->fetch();
    if (!$pedido) {
        return null;
    }

    $itens = db()->prepare(
        'SELECT nome, preco_unitario, quantidade FROM pedido_itens WHERE pedido_id = :pedido ORDER BY id ASC'
    );
    $itens->execute(['pedido' => $pedidoId]);
    $pedido['itens'] = $itens->fetchAll();

    return $pedido;
}

function marcar_pedido_pago(int $pedidoId, ?int $clienteId = null): bool
{
    garantir_tabelas_vendas();
    $sql = "UPDATE pedidos SET status = 'pago' WHERE id = :id AND status = 'aguardando_pagamento'";
    $params = ['id' => $pedidoId];
    if ($clienteId !== null) {
        $sql .= ' AND cliente_id = :cliente';
        $params['cliente'] = $clienteId;
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->rowCount() === 1;
}
