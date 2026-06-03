<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_conteudo'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$uid = get_current_unidade_id();

if (!$id) {
    header('Location: devocionais.php');
    exit;
}

$dev = db_row(
    "SELECT d.id, d.titulo, d.conteudo, d.created_at, d.expira_at, u.nome_completo AS autor
       FROM devocionais d
       INNER JOIN users u ON u.id = d.user_id
      WHERE d.id = ? AND d.unidade_id = ? AND d.expira_at > NOW()",
    [$id, $uid]
);

if (!$dev) {
    header('Location: devocionais.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($dev['titulo']) ?> — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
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
        .prose { line-height: 1.8; white-space: pre-wrap; word-break: break-word; }
    </style>
</head>
<body class="min-h-screen pb-16">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <div class="max-w-2xl mx-auto px-4 pt-6 pb-12">

        <!-- Título e meta -->
        <h1 class="font-display text-3xl font-medium leading-tight mb-3" style="color: var(--app-text);">
            <?= h($dev['titulo']) ?>
        </h1>
        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mb-8 pb-6 border-b" style="border-color: var(--app-border);">
            <span class="text-sm font-medium" style="color: var(--app-muted);"><?= h($dev['autor']) ?></span>
            <span class="text-xs" style="color: var(--app-border);">·</span>
            <span class="text-sm" style="color: var(--app-muted);">
                <?= date('d/m/Y', strtotime($dev['created_at'])) ?>
            </span>
            <span class="text-xs" style="color: var(--app-border);">·</span>
            <?php
                $exp  = new DateTime($dev['expira_at']);
                $dias = max(1, (int)(new DateTime())->diff($exp)->days);
            ?>
            <span class="text-xs px-2 py-0.5 rounded-full" style="background: color-mix(in srgb, var(--app-primary) 10%, transparent); color: var(--app-primary);">
                Expira em <?= $dias ?> dia<?= $dias !== 1 ? 's' : '' ?>
            </span>
        </div>

        <!-- Conteúdo -->
        <div class="prose text-base" style="color: var(--app-text);"><?= h($dev['conteudo']) ?></div>

        <!-- Botão download rodapé -->
        <div class="mt-10 pt-6 border-t" style="border-color: var(--app-border);">
            <a href="api/devocionais.php?id=<?= (int)$dev['id'] ?>&download=1"
               class="inline-flex items-center gap-2 px-5 py-3 rounded-xl text-sm font-semibold"
               style="background: color-mix(in srgb, var(--app-primary) 10%, transparent); color: var(--app-primary);">
                <i data-lucide="download" class="w-4 h-4"></i> Baixar como .txt
            </a>
        </div>

    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
</body>
</html>
