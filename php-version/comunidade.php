<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_comunidade'] ?? 0)) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comunidade — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --font-display: 'Spectral', 'Georgia', serif;
            --font-body: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        body { font-family: var(--font-body); background-color: var(--app-bg); color: var(--app-text); -webkit-font-smoothing: antialiased; }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }
        .card-link { transition: transform .2s ease, box-shadow .2s ease; }
        .card-link:active { transform: scale(.97); }
    </style>
</head>
<body class="min-h-screen">

    <!-- Header -->
    <div class="sticky top-0 z-30 shadow-sm" style="background: var(--app-header);">
        <div class="max-w-2xl mx-auto px-4 h-14 flex items-center gap-3">
            <a href="index.php" class="p-1 -ml-1 rounded-full hover:opacity-70 transition-opacity" style="color: var(--app-header-text);">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="font-display text-xl font-medium" style="color: var(--app-header-text);">Comunidade</h1>
        </div>
    </div>

    <div class="max-w-2xl mx-auto px-4 pt-8 pb-16">

        <p class="text-sm text-center mb-8" style="color: var(--app-muted);">
            Conecte-se com a comunidade da sua igreja
        </p>

        <div class="space-y-4">

            <!-- Mural de Oração -->
            <a href="oracao.php"
               class="card-link flex items-center gap-4 p-5 rounded-2xl border shadow-sm"
               style="background-color: var(--app-card); border-color: var(--app-border);">
                <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl flex-shrink-0"
                     style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black));">
                    🙏
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-lg leading-tight" style="color: var(--app-text);">Mural de Oração</h2>
                    <p class="text-sm mt-0.5" style="color: var(--app-muted);">Veja e compartilhe pedidos de oração da comunidade</p>
                </div>
                <i data-lucide="chevron-right" class="w-5 h-5 flex-shrink-0" style="color: var(--app-muted);"></i>
            </a>

            <!-- Aniversariantes -->
            <a href="aniversariantes.php"
               class="card-link flex items-center gap-4 p-5 rounded-2xl border shadow-sm"
               style="background-color: var(--app-card); border-color: var(--app-border);">
                <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-3xl flex-shrink-0"
                     style="background: linear-gradient(135deg, #f59e0b, #d97706);">
                    🎂
                </div>
                <div class="flex-1 min-w-0">
                    <h2 class="font-bold text-lg leading-tight" style="color: var(--app-text);">Aniversariantes</h2>
                    <p class="text-sm mt-0.5" style="color: var(--app-muted);">Quem faz aniversário essa semana</p>
                </div>
                <i data-lucide="chevron-right" class="w-5 h-5 flex-shrink-0" style="color: var(--app-muted);"></i>
            </a>

        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>lucide.createIcons();</script>
</body>
</html>
