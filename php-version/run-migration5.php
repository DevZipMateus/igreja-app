<?php
require_once __DIR__ . '/includes/functions.php';

$tema  = get_tema();
$steps = [];

// 1. Tabela unidades
try {
    db_execute("
        CREATE TABLE IF NOT EXISTS unidades (
            id         INT AUTO_INCREMENT PRIMARY KEY,
            nome       VARCHAR(100) NOT NULL,
            whatsapp   VARCHAR(30)  DEFAULT NULL,
            endereco   VARCHAR(255) DEFAULT NULL,
            ativa      TINYINT(1)   NOT NULL DEFAULT 1,
            created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    $steps[] = ['ok', 'Tabela unidades criada'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro ao criar tabela unidades: ' . $e->getMessage()];
}

// 2. Unidade padrão
try {
    $ex = db_row('SELECT id FROM unidades WHERE id = 1');
    if (!$ex) {
        db_execute("INSERT INTO unidades (id, nome, ativa) VALUES (1, 'Sede Principal', 1)");
        $steps[] = ['ok', "Unidade padrão 'Sede Principal' inserida com id=1"];
    } else {
        $steps[] = ['ok', 'Unidade padrão já existe (id=1)'];
    }
} catch (Exception $e) {
    $steps[] = ['err', 'Erro ao inserir unidade padrão: ' . $e->getMessage()];
}

// 3. Adiciona unidade_id em cada tabela
foreach (['users', 'pgms', 'ministerios', 'banners', 'pagina_sobre'] as $table) {
    try {
        db_execute("ALTER TABLE `{$table}` ADD COLUMN IF NOT EXISTS unidade_id INT NOT NULL DEFAULT 1");
        db_execute("UPDATE `{$table}` SET unidade_id = 1 WHERE unidade_id = 0 OR unidade_id IS NULL");
        $steps[] = ['ok', "unidade_id adicionado e preenchido em {$table}"];
    } catch (Exception $e) {
        $steps[] = ['err', "Erro em {$table}: " . $e->getMessage()];
    }
}

$all_ok = !in_array('err', array_column($steps, 0));
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração 5 — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>:root { <?= tema_css_vars($tema) ?> }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background-color: var(--app-bg);">
    <div class="w-full max-w-lg rounded-2xl shadow-xl p-8" style="background-color: var(--app-card);">
        <h1 class="text-2xl font-bold mb-1" style="color: var(--app-text);">Migração 5</h1>
        <p class="text-sm mb-6" style="color: var(--app-muted);">Adiciona suporte a múltiplas unidades/filiais.</p>
        <ul class="space-y-3">
        <?php foreach ($steps as [$status, $msg]): ?>
            <?php $icon = $status === 'ok' ? '✅' : '❌'; $bg = $status === 'ok' ? '#D1FAE5' : '#FEE2E2'; $color = $status === 'ok' ? '#065F46' : '#991B1B'; ?>
            <li class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium"
                style="background-color: <?= $bg ?>; color: <?= $color ?>;">
                <span><?= $icon ?></span><span><?= h($msg) ?></span>
            </li>
        <?php endforeach; ?>
        </ul>
        <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center"
             style="background-color: <?= $all_ok ? '#D1FAE5' : '#FEE2E2' ?>; color: <?= $all_ok ? '#065F46' : '#991B1B' ?>;">
            <?= $all_ok ? '✅ Concluído! Arquivo removido automaticamente.' : '❌ Houve erros acima.' ?>
        </div>
        <div class="mt-4 text-center">
            <a href="painel/unidades.php" class="text-sm font-medium" style="color: var(--app-primary);">→ Ir para Unidades no Painel</a>
        </div>
    </div>
</body>
</html>
