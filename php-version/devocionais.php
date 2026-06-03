<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_conteudo'] ?? 0)) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Devocionais — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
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
        .line-clamp-3 { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    </style>
</head>
<body class="min-h-screen pb-10">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <div class="max-w-2xl mx-auto px-4 pt-5 pb-10">
        <div id="lista" class="space-y-3">
            <div class="flex justify-center py-16">
                <div class="w-6 h-6 border-2 rounded-full animate-spin" style="border-color: var(--app-primary); border-top-color: transparent;"></div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
    <script>
    function esc(s) {
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    async function load() {
        const el = document.getElementById('lista');
        try {
            const r = await fetch('api/devocionais.php');
            const data = await r.json();

            if (!Array.isArray(data) || data.length === 0) {
                el.innerHTML = `
                    <div class="text-center py-24">
                        <div class="text-5xl mb-4">📖</div>
                        <p class="font-semibold text-lg" style="color:var(--app-text);">Nenhum devocional disponível</p>
                        <p class="text-sm mt-1" style="color:var(--app-muted);">Volte em breve!</p>
                    </div>`;
                return;
            }

            el.innerHTML = data.map(d => {
                const exp  = new Date(d.expira_at.replace(' ', 'T'));
                const dias = Math.max(1, Math.ceil((exp - Date.now()) / 86400000));
                const preview = esc(d.conteudo).replace(/\n/g, '<br>');
                return `
                <div class="p-5 rounded-2xl border" style="background:var(--app-card); border-color:var(--app-border);">
                    <h2 class="font-bold text-base leading-snug mb-1" style="color:var(--app-text);">${esc(d.titulo)}</h2>
                    <p class="text-xs mb-3" style="color:var(--app-muted);">
                        Por ${esc(d.autor_nome)} &middot; expira em ${dias} dia${dias !== 1 ? 's' : ''}
                    </p>
                    <p class="text-sm leading-relaxed line-clamp-3" style="color:var(--app-text);">${preview}</p>
                    <div class="flex items-center gap-4 mt-4 pt-3 border-t" style="border-color:var(--app-border);">
                        <a href="devocional.php?id=${d.id}"
                           class="text-sm font-semibold" style="color:var(--app-primary);">
                            Ler completo
                        </a>
                        <a href="api/devocionais.php?id=${d.id}&download=1"
                           class="text-sm flex items-center gap-1.5" style="color:var(--app-muted);">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i> Baixar .txt
                        </a>
                    </div>
                </div>`;
            }).join('');
            lucide.createIcons();
        } catch(e) {
            el.innerHTML = `<p class="text-center py-10 text-sm" style="color:var(--app-muted);">Erro ao carregar devocionais.</p>`;
        }
    }

    load();
    lucide.createIcons();
    </script>
</body>
</html>
