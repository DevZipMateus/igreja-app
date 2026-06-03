<?php
require_once __DIR__ . '/includes/functions.php';

$tema  = get_tema();
$steps = [];

try {
    db_execute('ALTER TABLE pagina_sobre ADD COLUMN IF NOT EXISTS pastores_json TEXT DEFAULT NULL');
    $steps[] = ['ok', 'pagina_sobre.pastores_json adicionado'];
} catch (Exception $e) {
    $steps[] = ['err', 'Erro: ' . $e->getMessage()];
}

$all_ok = !in_array('err', array_column($steps, 0));
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração 4 — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>:root { <?= tema_css_vars($tema) ?> }</style>
</head>
<body class="min-h-screen flex items-center justify-center p-4" style="background-color: var(--app-bg);">
    <div class="w-full max-w-lg rounded-2xl shadow-xl p-8" style="background-color: var(--app-card);">
        <h1 class="text-2xl font-bold mb-1" style="color: var(--app-text);">Migração 4</h1>
        <p class="text-sm mb-6" style="color: var(--app-muted);">Adiciona suporte a pastores/líderes na página Sobre.</p>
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
            <a href="painel/sobre.php" class="text-sm font-medium" style="color: var(--app-primary);">→ Ir para Sobre no Painel</a>
        </div>
    </div>
</body>
</html>
