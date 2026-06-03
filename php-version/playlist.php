<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_conteudo'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$spotify_url   = trim($tema['spotify_url'] ?? '');
$spotify_embed = '';
if ($spotify_url && preg_match('|open\.spotify\.com/(playlist|album|track)/([A-Za-z0-9]+)|', $spotify_url, $m)) {
    $spotify_embed = 'https://open.spotify.com/embed/' . $m[1] . '/' . $m[2] . '?utm_source=generator&theme=0';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Playlist — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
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
    </style>
</head>
<body class="min-h-screen pb-10">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <div class="max-w-2xl mx-auto px-4 pt-5 pb-10">

        <?php if ($spotify_embed): ?>
        <!-- Spotify embed -->
        <div class="rounded-2xl overflow-hidden" style="background:#000;">
            <iframe
                src="<?= h($spotify_embed) ?>"
                width="100%"
                height="450"
                frameborder="0"
                allow="autoplay; clipboard-write; encrypted-media; fullscreen; picture-in-picture"
                loading="lazy"
                title="Playlist — <?= h($tema['nome_igreja'] ?? APP_NAME) ?>"></iframe>
        </div>
        <p class="text-xs text-center mt-3" style="color:var(--app-muted);">
            Ouça usando o Spotify. Para ouvir sem o app do Spotify, toque em "Abrir no Spotify".
        </p>

        <?php else: ?>
        <!-- Não configurado -->
        <div class="flex flex-col items-center justify-center py-24 text-center px-6">
            <div class="w-20 h-20 rounded-full flex items-center justify-center mb-6"
                 style="background: color-mix(in srgb, var(--app-primary) 10%, transparent);">
                <i data-lucide="music-2" class="w-9 h-9" style="color: var(--app-primary);"></i>
            </div>
            <h2 class="font-display text-2xl font-medium mb-2" style="color: var(--app-text);">Playlist em breve</h2>
            <p class="text-sm leading-relaxed max-w-xs" style="color: var(--app-muted);">
                A playlist do Spotify ainda não foi configurada. Em breve você poderá ouvir aqui.
            </p>
        </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
</body>
</html>
