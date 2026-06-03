<?php
require_once __DIR__ . '/includes/functions.php';
$tema = get_tema();
$nome = $tema['nome_igreja'] ?? 'Igreja';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sem conexão — <?= h($nome) ?></title>
    <?= favicon_tag($tema) ?>
    <meta name="theme-color" content="<?= h($tema['primary_color'] ?? '#166534') ?>">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center text-center px-6"
      style="background-color: var(--app-bg); color: var(--app-text);">

    <div class="max-w-xs w-full">

        <!-- Logo ou ícone -->
        <?php if (!empty($tema['logo_url'])): ?>
        <div class="w-20 h-20 mx-auto mb-6 rounded-2xl overflow-hidden flex items-center justify-center bg-white shadow-sm">
            <img src="<?= h($tema['logo_url']) ?>" alt="<?= h($nome) ?>" class="w-full h-full object-contain p-1">
        </div>
        <?php else: ?>
        <div class="w-20 h-20 rounded-2xl mx-auto mb-6 flex items-center justify-center shadow-sm"
             style="background-color: var(--app-primary);">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="white" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2L3 9v13h6v-6h6v6h6V9L12 2z"/>
            </svg>
        </div>
        <?php endif; ?>

        <h1 class="text-xl font-bold mb-1"><?= h($nome) ?></h1>

        <!-- Ícone sem wi-fi -->
        <div class="my-8 flex justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-16 h-16 opacity-30" fill="none" viewBox="0 0 24 24"
                 stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0M12 20.25h.008v.008H12v-.008z"/>
                <line x1="4" y1="4" x2="20" y2="20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
        </div>

        <p class="text-lg font-semibold mb-1">Sem conexão</p>
        <p class="text-sm mb-8" style="color: var(--app-muted);">
            Verifique sua internet e tente novamente.
        </p>

        <button onclick="location.reload()"
                class="w-full py-3 px-6 rounded-xl font-semibold text-sm transition-opacity hover:opacity-90 active:scale-95"
                style="background-color: var(--app-primary); color: var(--app-primary-text);">
            Tentar novamente
        </button>
    </div>

</body>
</html>
