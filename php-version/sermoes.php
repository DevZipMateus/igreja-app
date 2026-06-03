<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_conteudo'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$playlist_id = trim($tema['yt_playlist_id'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sermões — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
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

        <?php if ($playlist_id): ?>
        <!-- Player de playlist -->
        <div class="yt-wrap mb-5">
            <iframe
                src="https://www.youtube.com/embed/videoseries?list=<?= h($playlist_id) ?>&rel=0&modestbranding=1"
                title="Sermões — <?= h($tema['nome_igreja'] ?? APP_NAME) ?>"
                allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                allowfullscreen></iframe>
        </div>
        <div class="p-4 rounded-2xl border" style="background:var(--app-card); border-color:var(--app-border);">
            <p class="text-sm font-medium" style="color:var(--app-text);">Navegue pelos sermões usando os controles do player acima.</p>
            <p class="text-xs mt-1" style="color:var(--app-muted);">Toque no ícone de lista para ver todos os vídeos da playlist.</p>
        </div>

        <?php else: ?>
        <!-- Não configurado -->
        <div class="flex flex-col items-center justify-center py-24 text-center px-6">
            <div class="w-20 h-20 rounded-full flex items-center justify-center mb-6"
                 style="background: color-mix(in srgb, var(--app-primary) 10%, transparent);">
                <i data-lucide="video" class="w-9 h-9" style="color: var(--app-primary);"></i>
            </div>
            <h2 class="font-display text-2xl font-medium mb-2" style="color: var(--app-text);">Sermões em breve</h2>
            <p class="text-sm leading-relaxed max-w-xs" style="color: var(--app-muted);">
                A playlist de sermões ainda não foi configurada. Em breve você poderá assistir aqui.
            </p>
        </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
</body>
</html>
