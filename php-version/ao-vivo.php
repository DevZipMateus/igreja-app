<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_conteudo'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$live_ativa    = (bool)($tema['live_ativa']    ?? 0);
$live_video_id = $tema['live_video_id'] ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ao Vivo — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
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
        .yt-wrap { position: relative; width: 100%; padding-bottom: 56.25%; background: #000; border-radius: 16px; overflow: hidden; }
        .yt-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; }
    </style>
</head>
<body class="min-h-screen pb-10">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <div class="max-w-2xl mx-auto px-4 pt-5 pb-10">

        <?php if ($live_ativa && $live_video_id): ?>
        <!-- Player ao vivo -->
        <div class="mb-4">
            <div class="yt-wrap">
                <iframe
                    src="https://www.youtube.com/embed/<?= h($live_video_id) ?>?autoplay=1&rel=0&modestbranding=1"
                    title="Transmissão ao Vivo"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                    allowfullscreen></iframe>
            </div>
        </div>

        <div class="p-4 rounded-2xl border" style="background:var(--app-card); border-color:var(--app-border);">
            <div class="flex items-center gap-2 mb-1">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 animate-pulse"></span>
                <span class="text-sm font-bold text-red-500">Ao vivo agora</span>
            </div>
            <p class="text-base font-semibold" style="color:var(--app-text);"><?= h($tema['nome_igreja'] ?? APP_NAME) ?></p>
            <p class="text-sm mt-1" style="color:var(--app-muted);">Transmissão em andamento. Que Deus abençoe!</p>
        </div>

        <?php else: ?>
        <!-- Offline -->
        <div class="flex flex-col items-center justify-center py-24 text-center px-6">
            <div class="w-20 h-20 rounded-full flex items-center justify-center mb-6"
                 style="background: color-mix(in srgb, var(--app-primary) 10%, transparent);">
                <i data-lucide="tv-2" class="w-9 h-9" style="color: var(--app-primary);"></i>
            </div>
            <h2 class="font-display text-2xl font-medium mb-2" style="color: var(--app-text);">Sem transmissão agora</h2>
            <p class="text-sm leading-relaxed max-w-xs" style="color: var(--app-muted);">
                Não há transmissão ao vivo no momento. Quando a culto começar, você receberá uma notificação.
            </p>
            <button onclick="location.reload()"
                    class="mt-8 flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold"
                    style="background: color-mix(in srgb, var(--app-primary) 12%, transparent); color: var(--app-primary);">
                <i data-lucide="refresh-cw" class="w-4 h-4"></i> Verificar novamente
            </button>
        </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
</body>
</html>
