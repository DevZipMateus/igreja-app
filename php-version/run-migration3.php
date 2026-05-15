<?php
require_once __DIR__ . '/includes/functions.php';

$tema = get_tema();

$steps = [];

// Adiciona lider_user_id na tabela pgms
try {
    db_execute('ALTER TABLE pgms ADD COLUMN IF NOT EXISTS lider_user_id INT NULL DEFAULT NULL');
    $steps[] = ['ok', 'pgms.lider_user_id adicionado'];
} catch (Exception $e) {
    $steps[] = ['err', 'pgms.lider_user_id: ' . $e->getMessage()];
}

// FK com ON DELETE SET NULL (se o usuário for excluído, o campo vira NULL)
try {
    db_execute('ALTER TABLE pgms ADD CONSTRAINT fk_pgm_lider_user FOREIGN KEY (lider_user_id) REFERENCES users(id) ON DELETE SET NULL');
    $steps[] = ['ok', 'Chave estrangeira fk_pgm_lider_user criada'];
} catch (Exception $e) {
    $steps[] = ['warn', 'FK (pode já existir): ' . $e->getMessage()];
}

$all_ok = !in_array('err', array_column($steps, 0));

if ($all_ok) {
    @unlink(__FILE__);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração 3 — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>:root { <?= tema_css_vars($tema) ?> }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background-color: var(--app-bg);">
    <div class="w-full max-w-lg rounded-2xl shadow-xl p-8" style="background-color: var(--app-card);">
        <h1 class="text-2xl font-bold mb-1" style="color: var(--app-text);">Migração 3</h1>
        <p class="text-sm mb-6" style="color: var(--app-muted);">Adiciona suporte a Líder de PGM vinculado ao usuário do app.</p>
        <ul class="space-y-3">
        <?php foreach ($steps as [$status, $msg]): ?>
            <?php
            $icon  = $status === 'ok' ? '✅' : ($status === 'warn' ? '⚠️' : '❌');
            $color = $status === 'ok' ? '#065F46' : ($status === 'warn' ? '#92400E' : '#991B1B');
            $bg    = $status === 'ok' ? '#D1FAE5' : ($status === 'warn' ? '#FEF3C7' : '#FEE2E2');
            ?>
            <li class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium"
                style="background-color: <?= $bg ?>; color: <?= $color ?>;">
                <span><?= $icon ?></span>
                <span><?= h($msg) ?></span>
            </li>
        <?php endforeach; ?>
        </ul>
        <?php if ($all_ok): ?>
        <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center" style="background-color: #D1FAE5; color: #065F46;">
            ✅ Migração concluída! Este arquivo foi removido automaticamente.
        </div>
        <?php else: ?>
        <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center" style="background-color: #FEE2E2; color: #991B1B;">
            ❌ Houve erros. Verifique as mensagens acima.
        </div>
        <?php endif; ?>
        <div class="mt-6 text-center">
            <a href="painel/pgms.php" class="text-sm font-medium" style="color: var(--app-primary);">
                → Ir para PGMs no Painel
            </a>
        </div>
    </div>
</body>
</html>
