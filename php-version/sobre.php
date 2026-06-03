<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user   = get_session_user();
$tema   = get_tema();
$_uid   = get_current_unidade_id();
$pagina = db_row('SELECT * FROM pagina_sobre WHERE unidade_id = ?', [$_uid]);

$galeria = [];
if (!empty($pagina['galeria'])) {
    $decoded = json_decode($pagina['galeria'], true);
    if (is_array($decoded)) $galeria = $decoded;
}

$pastores = [];
if (!empty($pagina['pastores_json'])) {
    $decoded = json_decode($pagina['pastores_json'], true);
    if (is_array($decoded)) $pastores = $decoded;
}

$temConteudo = $pagina && (
    !empty($pagina['historia']) || !empty($pagina['missao']) || !empty($pagina['visao']) ||
    !empty($pagina['valores'])  || !empty($pagina['endereco']) || !empty($pagina['telefone'])
);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sobre — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .galeria-slide { transition: opacity 0.5s ease-in-out; }
        /* Bottom tab bar */
        .bottom-nav-link { color: var(--app-muted); transition: color .18s, background-color .18s; -webkit-tap-highlight-color: transparent; }
        .bottom-nav-link.active { color: var(--app-primary); background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); }
    </style>
</head>
<body class="min-h-screen flex flex-col" style="background-color: var(--app-bg);">

<!-- ═══ HERO com imagem de capa ══════════════════════════════════════════ -->
<div class="relative h-48 sm:h-72 overflow-hidden" style="background-color: var(--app-primary);">
    <?php if (!empty($pagina['imagem_url'])): ?>
    <img src="<?= h($pagina['imagem_url']) ?>" alt="<?= h($pagina['titulo'] ?? 'Sobre') ?>"
         class="absolute inset-0 w-full h-full object-cover" loading="eager">
    <?php endif; ?>
    <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.3) 50%, rgba(0,0,0,0.3) 100%);"></div>

    <!-- Botão voltar -->
    <div class="absolute top-0 left-0 right-0 px-3 pt-3">
        <a href="index.php"
           class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 active:scale-95 transition"
           aria-label="Voltar">
            <i data-lucide="chevron-left" class="w-5 h-5"></i>
        </a>
    </div>

    <div class="absolute bottom-0 left-0 right-0 p-4 sm:p-6">
        <h1 class="text-2xl sm:text-4xl font-bold text-white drop-shadow-lg leading-tight">
            <?= h($pagina['titulo'] ?? 'Sobre a Igreja') ?>
        </h1>
        <?php if (!empty($pagina['subtitulo'])): ?>
        <p class="text-white/85 text-sm sm:text-base mt-1 line-clamp-2">
            <?= h($pagina['subtitulo']) ?>
        </p>
        <?php endif; ?>
    </div>
</div>

<!-- ═══ PASTORES ═══════════════════════════════════════════════════════════ -->
<?php if (!empty($pastores)): ?>
<div class="px-4 py-5" style="background-color: var(--app-card); border-bottom: 1px solid var(--app-border);">
    <div class="max-w-3xl mx-auto">
        <p class="text-[10px] uppercase tracking-[0.2em] font-semibold mb-3" style="color: var(--app-primary);">Liderança</p>
        <div class="flex gap-3 overflow-x-auto pb-1 scrollbar-none" style="-webkit-overflow-scrolling: touch;">
            <?php foreach ($pastores as $p):
                if (empty($p['nome']) && empty($p['telefone'])) continue;
                $inicial = mb_strtoupper(mb_substr($p['nome'] ?? '?', 0, 1));
                $tel_limpo = preg_replace('/\D/', '', $p['telefone'] ?? '');
                $wa_link = $tel_limpo ? 'https://wa.me/' . $tel_limpo : null;
            ?>
            <div class="flex-shrink-0 flex flex-col items-center gap-2 w-28">
                <div class="w-14 h-14 rounded-full flex items-center justify-center text-white text-xl font-bold shadow-sm"
                     style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 70%, black));">
                    <?= h($inicial) ?>
                </div>
                <p class="text-xs font-semibold text-center leading-tight" style="color: var(--app-text);"><?= h($p['nome'] ?? '') ?></p>
                <?php if ($wa_link): ?>
                <a href="<?= h($wa_link) ?>" target="_blank" rel="noopener noreferrer"
                   class="inline-flex items-center gap-1 text-[11px] font-semibold px-3 py-1 rounded-full text-white"
                   style="background-color: #25D366;">
                    <i data-lucide="message-circle" class="w-3 h-3"></i> WhatsApp
                </a>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ═══ CONTEÚDO ══════════════════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-5 pb-28 sm:pb-8">
    <div class="max-w-3xl mx-auto space-y-6">

        <?php if (!$temConteudo): ?>
        <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-8 text-center text-slate-400">
            <p class="font-medium text-sm">A página "Sobre" ainda não foi configurada.</p>
            <p class="text-xs mt-1">O administrador pode editar este conteúdo no painel.</p>
        </div>
        <?php endif; ?>

        <!-- História -->
        <?php if (!empty($pagina['historia'])): ?>
        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6" style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: var(--app-primary);">
                    <i data-lucide="clock" class="w-5 h-5"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-800">Nossa história</h2>
            </div>
            <div class="text-slate-600 text-sm leading-relaxed whitespace-pre-line">
                <?= h($pagina['historia']) ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- Galeria de fotos -->
        <?php if (!empty($galeria)): ?>
        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden" style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="p-4 pb-0 flex items-center gap-2">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: var(--app-primary);">
                    <i data-lucide="image" class="w-5 h-5"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-800">Galeria</h2>
            </div>
            <div class="relative mt-4" id="galeria-wrapper">
                <div class="relative aspect-video bg-slate-100 overflow-hidden">
                    <?php foreach ($galeria as $gi => $img): ?>
                    <img
                        src="<?= h($img) ?>"
                        alt="Foto <?= $gi + 1 ?>"
                        class="galeria-slide absolute inset-0 w-full h-full object-contain <?= $gi === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0' ?>"
                        data-gslide="<?= $gi ?>"
                        loading="<?= $gi === 0 ? 'eager' : 'lazy' ?>"
                    >
                    <?php endforeach; ?>

                    <?php if (count($galeria) > 1): ?>
                    <button onclick="galeriaNav(-1)" aria-label="Anterior"
                        class="absolute left-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center">
                        <i data-lucide="chevron-left" class="w-5 h-5"></i>
                    </button>
                    <button onclick="galeriaNav(1)" aria-label="Próxima"
                        class="absolute right-2 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center">
                        <i data-lucide="chevron-right" class="w-5 h-5"></i>
                    </button>
                    <div class="absolute bottom-2 left-1/2 -translate-x-1/2 z-20 text-white text-xs bg-black/40 px-2 py-0.5 rounded-full" id="galeria-counter">
                        1 / <?= count($galeria) ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Missão / Visão / Valores -->
        <?php
        $hasMVV = (!empty($pagina['missao']) || !empty($pagina['visao']) || !empty($pagina['valores']));
        if ($hasMVV):
        ?>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
            <?php
            $mvv = [
                ['key' => 'missao', 'titulo' => 'Missão',  'icon' => 'target'],
                ['key' => 'visao',  'titulo' => 'Visão',   'icon' => 'eye'],
                ['key' => 'valores','titulo' => 'Valores', 'icon' => 'heart'],
            ];
            foreach ($mvv as $item):
                if (empty($pagina[$item['key']])) continue;
            ?>
            <div class="rounded-2xl border border-slate-100 shadow-sm p-4 sm:p-5" style="background-color: var(--app-card); border-color: var(--app-border);">
                <div class="w-10 h-10 rounded-xl text-white flex items-center justify-center mb-2"
                     style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 70%, black));">
                    <i data-lucide="<?= $item['icon'] ?>" class="w-5 h-5"></i>
                </div>
                <h3 class="font-bold text-slate-800 mb-1"><?= $item['titulo'] ?></h3>
                <p class="text-slate-600 text-sm whitespace-pre-line leading-relaxed">
                    <?= h($pagina[$item['key']]) ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Contato -->
        <?php if (!empty($pagina['endereco']) || !empty($pagina['telefone']) || !empty($pagina['email'])): ?>
        <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 sm:p-6" style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-9 h-9 rounded-lg flex items-center justify-center" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: var(--app-primary);">
                    <i data-lucide="map-pin" class="w-5 h-5"></i>
                </div>
                <h2 class="text-lg font-bold text-slate-800">Contato</h2>
            </div>
            <ul class="space-y-2 text-sm text-slate-700">
                <?php if (!empty($pagina['endereco'])): ?>
                <li class="flex items-start gap-2">
                    <i data-lucide="map-pin" class="w-4 h-4 mt-0.5 flex-shrink-0" style="color: var(--app-primary);"></i>
                    <span><?= h($pagina['endereco']) ?></span>
                </li>
                <?php endif; ?>
                <?php if (!empty($pagina['telefone'])): ?>
                <li class="flex items-center gap-2">
                    <i data-lucide="phone" class="w-4 h-4 flex-shrink-0" style="color: var(--app-primary);"></i>
                    <a href="tel:<?= preg_replace('/\D/', '', h($pagina['telefone'])) ?>" class="hover:underline">
                        <?= h($pagina['telefone']) ?>
                    </a>
                </li>
                <?php endif; ?>
                <?php if (!empty($pagina['email'])): ?>
                <li class="flex items-center gap-2">
                    <i data-lucide="mail" class="w-4 h-4 flex-shrink-0" style="color: var(--app-primary);"></i>
                    <a href="mailto:<?= h($pagina['email']) ?>" class="hover:underline break-all">
                        <?= h($pagina['email']) ?>
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Redes sociais -->
            <?php if (!empty($pagina['instagram']) || !empty($pagina['facebook']) || !empty($pagina['youtube'])): ?>
            <div class="flex gap-3 mt-4 pt-4 border-t border-slate-100">
                <?php if (!empty($pagina['instagram'])): ?>
                <a href="<?= h($pagina['instagram']) ?>" target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-lg bg-slate-100 hover:bg-pink-50 active:bg-pink-100 text-slate-600 hover:text-pink-600 flex items-center justify-center transition-colors"
                   aria-label="Instagram">
                    <i data-lucide="instagram" class="w-5 h-5"></i>
                </a>
                <?php endif; ?>
                <?php if (!empty($pagina['facebook'])): ?>
                <a href="<?= h($pagina['facebook']) ?>" target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-lg bg-slate-100 hover:bg-blue-50 active:bg-blue-100 text-slate-600 hover:text-blue-700 flex items-center justify-center transition-colors"
                   aria-label="Facebook">
                    <i data-lucide="facebook" class="w-5 h-5"></i>
                </a>
                <?php endif; ?>
                <?php if (!empty($pagina['youtube'])): ?>
                <a href="<?= h($pagina['youtube']) ?>" target="_blank" rel="noopener"
                   class="w-10 h-10 rounded-lg bg-slate-100 hover:bg-red-50 active:bg-red-100 text-slate-600 hover:text-red-600 flex items-center justify-center transition-colors"
                   aria-label="YouTube">
                    <i data-lucide="youtube" class="w-5 h-5"></i>
                </a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </section>
        <?php endif; ?>

    </div>
</main>

<!-- ═══ BOTTOM TAB BAR (mobile) ══════════════════════════════════════════ -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 border-t"
     style="background-color: var(--app-card); border-color: var(--app-border); padding-bottom: env(safe-area-inset-bottom, 0px);">
    <div class="grid grid-cols-5 h-16">
        <a href="index.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="home" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Home</span>
        </a>
        <a href="eventos.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="calendar" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Eventos</span>
        </a>
        <a href="calendario-geral.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Calendário</span>
        </a>
        <a href="pgms.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="users" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">PGMs</span>
        </a>
        <a href="sobre.php" class="bottom-nav-link active flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="info" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Sobre</span>
        </a>
    </div>
</nav>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();

    // ── Galeria carousel ───────────────────────────────────────────────────
    const gSlides  = document.querySelectorAll('[data-gslide]');
    const gCounter = document.getElementById('galeria-counter');
    let gCurrent   = 0;

    function galeriaGoTo(idx) {
        if (!gSlides.length) return;
        gSlides[gCurrent].className = gSlides[gCurrent].className
            .replace('opacity-100 z-10', 'opacity-0 z-0');
        gCurrent = ((idx % gSlides.length) + gSlides.length) % gSlides.length;
        gSlides[gCurrent].className = gSlides[gCurrent].className
            .replace('opacity-0 z-0', 'opacity-100 z-10');
        if (gCounter) gCounter.textContent = (gCurrent + 1) + ' / ' + gSlides.length;
    }

    function galeriaNav(dir) { galeriaGoTo(gCurrent + dir); }
</script>
</body>
</html>
