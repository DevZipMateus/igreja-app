<?php
require_once __DIR__ . '/includes/functions.php';

$tema  = get_tema();
$steps = [];

// 1. Tabela pedidos_oracao
try {
    db_execute("
        CREATE TABLE IF NOT EXISTS pedidos_oracao (
            id             INT AUTO_INCREMENT PRIMARY KEY,
            user_id        INT NOT NULL,
            unidade_id     INT NOT NULL DEFAULT 1,
            ministerio_id  INT NULL DEFAULT NULL,
            texto          TEXT NOT NULL,
            created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            expira_at      DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $steps[] = ['ok', 'Tabela pedidos_oracao criada'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro pedidos_oracao: ' . $e->getMessage()];
}

// 2. Tabela pedidos_orando (reações)
try {
    db_execute("
        CREATE TABLE IF NOT EXISTS pedidos_orando (
            pedido_id  INT NOT NULL,
            user_id    INT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (pedido_id, user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $steps[] = ['ok', 'Tabela pedidos_orando criada'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro pedidos_orando: ' . $e->getMessage()];
}

// 3. Coluna data_aniversario em users
try {
    db_execute("ALTER TABLE users ADD COLUMN IF NOT EXISTS data_aniversario DATE NULL");
    $steps[] = ['ok', 'Coluna data_aniversario adicionada em users'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro data_aniversario: ' . $e->getMessage()];
}

// 4. Coluna mod_comunidade em tema_visual
try {
    db_execute("ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS mod_comunidade TINYINT NOT NULL DEFAULT 0");
    $steps[] = ['ok', 'Coluna mod_comunidade adicionada em tema_visual'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro mod_comunidade: ' . $e->getMessage()];
}

$all_ok = !in_array('err', array_column($steps, 0));
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração 6</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gray-50">
    <div class="w-full max-w-lg rounded-2xl shadow-xl p-8 bg-white">
        <h1 class="text-2xl font-bold mb-1 text-gray-900">Migração 6 — Módulo Comunidade</h1>
        <p class="text-sm mb-6 text-gray-500">Mural de oração e aniversariantes.</p>
        <ul class="space-y-3">
        <?php foreach ($steps as [$status, $msg]): ?>
            <li class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium"
                style="background-color: <?= $status === 'ok' ? '#D1FAE5' : '#FEE2E2' ?>; color: <?= $status === 'ok' ? '#065F46' : '#991B1B' ?>;">
                <?= $status === 'ok' ? '✅' : '❌' ?> <?= h($msg) ?>
            </li>
        <?php endforeach; ?>
        </ul>
        <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center"
             style="background-color: <?= $all_ok ? '#D1FAE5' : '#FEE2E2' ?>; color: <?= $all_ok ? '#065F46' : '#991B1B' ?>;">
            <?= $all_ok ? '✅ Concluído! Arquivo removido automaticamente.' : '❌ Houve erros acima.' ?>
        </div>
    </div>
</body>
</html>
