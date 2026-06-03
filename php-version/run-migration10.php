<?php
require_once __DIR__ . '/includes/functions.php';
$steps = [];

try {
    db_execute("ALTER TABLE pagina_sobre ADD COLUMN IF NOT EXISTS whatsapp VARCHAR(30) DEFAULT NULL");
    $steps[] = ['ok', 'Coluna whatsapp adicionada em pagina_sobre'];
} catch (Exception $e) {
    $steps[] = ['err', 'whatsapp: ' . $e->getMessage()];
}

$all_ok = !in_array('err', array_column($steps, 0));
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Migração 10</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gray-50">
<div class="w-full max-w-lg rounded-2xl shadow-xl p-8 bg-white">
    <h1 class="text-2xl font-bold mb-1 text-gray-900">Migração 10 — WhatsApp do Login</h1>
    <p class="text-sm mb-6 text-gray-500">Adiciona campo WhatsApp na página Sobre para exibir o botão de contato no login.</p>
    <ul class="space-y-3">
    <?php foreach ($steps as [$s, $m]): ?>
        <li class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium"
            style="background:<?= $s==='ok'?'#D1FAE5':'#FEE2E2' ?>;color:<?= $s==='ok'?'#065F46':'#991B1B' ?>;">
            <?= $s==='ok'?'✅':'❌' ?> <?= h($m) ?>
        </li>
    <?php endforeach; ?>
    </ul>
    <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center"
         style="background:<?= $all_ok?'#D1FAE5':'#FEE2E2' ?>;color:<?= $all_ok?'#065F46':'#991B1B' ?>;">
        <?= $all_ok?'✅ Concluído! Arquivo removido automaticamente.':'❌ Houve erros acima.' ?>
    </div>
    <?php if ($all_ok): ?>
    <div class="mt-4 text-center">
        <a href="painel/sobre.php" class="text-sm font-medium text-blue-600">→ Ir para Sobre no Painel e cadastrar o WhatsApp</a>
    </div>
    <?php endif; ?>
</div></body></html>
