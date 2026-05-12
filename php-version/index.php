<?php
if (function_exists('opcache_invalidate')) opcache_invalidate(__FILE__, true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user       = get_session_user();
$tema       = get_tema();
$ministerios = db_query('SELECT * FROM ministerios WHERE ativo = 1 ORDER BY nome ASC');
$banners     = db_query('SELECT * FROM banners WHERE ativo = 1 ORDER BY ordem ASC, created_at DESC');

$nome_exibido = $tema['nome_igreja'] ?? APP_NAME;
?>
<!-- ibc-v3 -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($nome_exibido) ?></title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        .section-card-overlay { background: linear-gradient(to top, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.15) 60%, transparent 100%); }
        .carousel-slide { transition: opacity 0.7s ease-in-out; }
    </style>
</head>
<body class="min-h-screen flex flex-col" style="background-color: var(--app-bg);">

<!-- ═══ HEADER ════════════════════════════════════════════════════════════ -->
<header class="sticky top-0 z-40 border-b shadow-sm" style="background-color: var(--app-header); border-color: var(--app-border);">
    <div class="px-4">
        <div class="flex items-center justify-between h-16">
            <!-- Logo + nome -->
            <a href="index.php" class="flex items-center gap-2.5 min-w-0">
                <?php if (!empty($tema['logo_url'])): ?>
                    <div class="w-11 h-11 flex-shrink-0 rounded-xl overflow-hidden bg-white">
                        <img src="<?= h($tema['logo_url']) ?>" alt="<?= h($nome_exibido) ?>" class="w-full h-full object-contain p-0.5">
                    </div>
                <?php else: ?>
                    <div class="w-10 h-10 flex-shrink-0 rounded-full flex items-center justify-center" style="background-color: var(--app-bg);">
                        <i data-lucide="church" class="w-5 h-5" style="color: var(--app-primary);"></i>
                    </div>
                <?php endif; ?>

                <?php if (!empty($tema['exibir_nome']) && $nome_exibido): ?>
                    <span class="font-bold text-base truncate" style="color: var(--app-header-text);">
                        <?= h($nome_exibido) ?>
                    </span>
                <?php endif; ?>
            </a>

            <!-- Usuário ou botão login -->
            <?php if ($user): ?>
                <div class="relative" id="user-menu-wrapper">
                    <button
                        id="user-menu-btn"
                        class="flex items-center gap-2 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-700 px-2 py-1.5 rounded-full text-sm font-medium transition-all"
                        aria-haspopup="true"
                        aria-expanded="false"
                    >
                        <?php if (!empty($user['foto_url'])): ?>
                            <img src="<?= h($user['foto_url']) ?>" alt="<?= h($user['nome']) ?>" class="w-8 h-8 rounded-full object-cover ring-2 ring-white">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full overflow-hidden flex items-center justify-center bg-blue-700 text-white text-xs font-bold ring-2 ring-white">
                                <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
                            </div>
                        <?php endif; ?>
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </button>

                    <!-- Dropdown -->
                    <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-xl shadow-lg border border-slate-100 z-50 overflow-hidden" role="menu">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <p class="text-[11px] text-slate-400 leading-tight">Logado como</p>
                            <p class="text-sm font-semibold text-slate-700 truncate"><?= h($user['nome']) ?></p>
                        </div>
                        <?php if ($user['role'] === 'admin_master'): ?>
                        <a href="painel/index.php" class="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Painel Admin
                        </a>
                        <?php endif; ?>
                        <?php if (in_array($user['role'], ['lider', 'admin_master'])): ?>
                        <a href="lider/index.php" class="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">
                            <i data-lucide="users" class="w-4 h-4"></i> Área Líder
                        </a>
                        <?php endif; ?>
                        <a href="minha-foto.php" class="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">
                            <i data-lucide="camera" class="w-4 h-4"></i> Minha Foto
                        </a>
                        <a href="trocar-senha.php" class="flex items-center gap-2 px-4 py-3 text-sm text-slate-700 hover:bg-slate-50" role="menuitem">
                            <i data-lucide="key-round" class="w-4 h-4"></i> Minha Conta
                        </a>
                        <a href="logout.php" class="flex items-center gap-2 px-4 py-3 text-sm text-red-600 hover:bg-red-50 border-t border-slate-100" role="menuitem">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Sair
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <a
                    href="login.php"
                    class="inline-flex items-center gap-1.5 text-white text-sm font-semibold px-4 py-2 rounded-full transition-all active:scale-95"
                    style="background-color: var(--app-primary);"
                >
                    <i data-lucide="log-in" class="w-4 h-4"></i>
                    Entrar
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- ═══ BANNER CAROUSEL ══════════════════════════════════════════════════ -->
<?php if (!empty($banners)): ?>
<section class="px-4 pt-4" id="carousel-section">
    <div class="relative w-full overflow-hidden rounded-2xl bg-slate-900 shadow-sm" style="aspect-ratio: 16/9;">
        <?php foreach ($banners as $i => $banner): ?>
        <div
            class="carousel-slide absolute inset-0 <?= $i === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none' ?>"
            data-slide="<?= $i ?>"
            aria-hidden="<?= $i !== 0 ? 'true' : 'false' ?>"
        >
            <?php if (!empty($banner['link_url'])): ?>
                <a href="<?= h($banner['link_url']) ?>" class="block w-full h-full">
            <?php else: ?>
                <div class="w-full h-full cursor-pointer" onclick="openLightbox(<?= $i ?>)">
            <?php endif; ?>
                <img
                    src="<?= h($banner['imagem_url']) ?>"
                    alt="<?= h($banner['titulo']) ?>"
                    class="w-full h-full object-cover"
                    <?= $i === 0 ? 'loading="eager"' : 'loading="lazy"' ?>
                >
                <div class="absolute inset-0 section-card-overlay"></div>
                <div class="absolute inset-x-0 bottom-0 px-4 pb-5 pointer-events-none">
                    <h2 class="text-white text-lg sm:text-2xl font-bold drop-shadow-lg leading-tight line-clamp-2">
                        <?= h($banner['titulo']) ?>
                    </h2>
                    <?php if (!empty($banner['descricao'])): ?>
                    <p class="text-white/80 text-xs sm:text-sm mt-1 line-clamp-1">
                        <?= h($banner['descricao']) ?>
                    </p>
                    <?php endif; ?>
                </div>
            <?php if (!empty($banner['link_url'])): ?>
                </a>
            <?php else: ?>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>

        <?php if (count($banners) > 1): ?>
        <!-- Arrows -->
        <button onclick="carouselPrev()" aria-label="Banner anterior"
            class="hidden sm:block absolute left-3 top-1/2 -translate-y-1/2 z-20 p-2 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm">
            <i data-lucide="chevron-left" class="w-5 h-5"></i>
        </button>
        <button onclick="carouselNext()" aria-label="Próximo banner"
            class="hidden sm:block absolute right-3 top-1/2 -translate-y-1/2 z-20 p-2 rounded-full bg-black/40 hover:bg-black/60 text-white transition-colors backdrop-blur-sm">
            <i data-lucide="chevron-right" class="w-5 h-5"></i>
        </button>

        <!-- Dots -->
        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 z-20 flex gap-1.5" id="carousel-dots">
            <?php foreach ($banners as $i => $_): ?>
            <button
                onclick="carouselGoTo(<?= $i ?>)"
                aria-label="Banner <?= $i + 1 ?>"
                class="h-1.5 rounded-full transition-all <?= $i === 0 ? 'w-6 bg-white' : 'w-1.5 bg-white/60' ?>"
                data-dot="<?= $i ?>"
            ></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Lightbox -->
<div id="lightbox" class="fixed inset-0 z-50 hidden bg-black/90 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeLightbox()">
    <button onclick="closeLightbox()" aria-label="Fechar" class="absolute top-4 right-4 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
        <i data-lucide="x" class="w-6 h-6"></i>
    </button>
    <div class="relative w-full max-w-5xl flex flex-col items-center" onclick="event.stopPropagation()">
        <img id="lightbox-img" src="" alt="" class="max-w-full max-h-[80vh] object-contain rounded-xl">
        <div class="text-center mt-4">
            <h3 id="lightbox-title" class="text-white text-xl font-bold drop-shadow"></h3>
            <p id="lightbox-desc" class="text-white/85 text-sm mt-1 max-w-2xl mx-auto"></p>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Placeholder when no banners -->
<section class="px-4 pt-4">
    <div class="rounded-2xl text-white p-6 text-center" style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 70%, black));">
        <i data-lucide="calendar" class="w-10 h-10 mx-auto mb-2 opacity-80" style="color: var(--app-accent);"></i>
        <p class="font-semibold">Nenhum evento em destaque</p>
        <p class="text-white/70 text-xs mt-1">Em breve novidades aparecerão por aqui.</p>
    </div>
</section>
<?php endif; ?>

<!-- ═══ GRID DE MINISTÉRIOS ══════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-5">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-4">

        <!-- EVENTOS (fixo) -->
        <?php
        $hasSectionBg = !empty($tema['section_bg_color']) && $tema['section_bg_color'] !== 'none' && $tema['section_bg_color'] !== 'transparent';
        $sectionStyle = $hasSectionBg
            ? 'background-color:' . $tema['section_bg_color'] . '; background-image: none;'
            : '';
        $sectionTextColor = $tema['section_text_color'] ?? '#FFFFFF';
        ?>
        <a href="eventos.php"
           class="group block rounded-2xl overflow-hidden shadow-sm border active:scale-[0.97] transition-transform"
           style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="relative aspect-square overflow-hidden flex flex-col items-center justify-center p-3 text-white <?= $hasSectionBg ? '' : 'bg-gradient-to-br from-amber-500 via-orange-500 to-rose-600' ?>"
                 style="<?= $sectionStyle ?>; color: <?= h($sectionTextColor) ?>;">
                <i data-lucide="calendar" class="w-10 h-10 mb-2 drop-shadow group-hover:scale-110 transition-transform"></i>
                <p class="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">Eventos</p>
                <p class="text-[10px] uppercase tracking-wide opacity-90 mt-0.5">Próximos &amp; destaques</p>
            </div>
        </a>

        <!-- SOBRE (fixo) -->
        <a href="sobre.php"
           class="group block rounded-2xl overflow-hidden shadow-sm border active:scale-[0.97] transition-transform"
           style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="relative aspect-square overflow-hidden flex flex-col items-center justify-center p-3 text-white <?= $hasSectionBg ? '' : 'bg-gradient-to-br from-emerald-600 via-teal-700 to-cyan-800' ?>"
                 style="<?= $sectionStyle ?>; color: <?= h($sectionTextColor) ?>;">
                <i data-lucide="info" class="w-10 h-10 mb-2 drop-shadow group-hover:scale-110 transition-transform"></i>
                <p class="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">Sobre</p>
                <p class="text-[10px] uppercase tracking-wide opacity-90 mt-0.5">Conheça a igreja</p>
            </div>
        </a>

        <!-- MINISTÉRIOS dinâmicos -->
        <?php foreach ($ministerios as $min): ?>
        <a href="ministerio.php?slug=<?= urlencode($min['slug']) ?>"
           class="group block rounded-2xl overflow-hidden shadow-sm border active:scale-[0.97] transition-transform"
           style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="relative aspect-square overflow-hidden flex flex-col items-center justify-center p-3">
                <?php if (!empty($min['imagem_capa'])): ?>
                    <img src="<?= h($min['imagem_capa']) ?>" alt="<?= h($min['nome']) ?>"
                         class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 section-card-overlay"></div>
                <?php else: ?>
                    <div class="absolute inset-0 <?= $hasSectionBg ? '' : 'bg-gradient-to-br from-slate-600 to-slate-800' ?>"
                         style="<?= $hasSectionBg ? 'background-color:' . h($tema['section_bg_color']) . ';' : '' ?>"></div>
                <?php endif; ?>
                <div class="relative z-10 flex flex-col items-center text-center" style="color: <?= h($sectionTextColor) ?>;">
                    <i data-lucide="users" class="w-10 h-10 mb-2 drop-shadow group-hover:scale-110 transition-transform"></i>
                    <p class="font-bold text-base sm:text-lg leading-tight drop-shadow"><?= h($min['nome']) ?></p>
                </div>
            </div>
        </a>
        <?php endforeach; ?>

        <!-- PGMs (fixo, sempre por último) -->
        <a href="pgms.php"
           class="group block rounded-2xl overflow-hidden shadow-sm border active:scale-[0.97] transition-transform"
           style="background-color: var(--app-card); border-color: var(--app-border);">
            <div class="relative aspect-square overflow-hidden flex flex-col items-center justify-center p-3 text-white <?= $hasSectionBg ? '' : 'bg-gradient-to-br from-blue-800 via-blue-900 to-indigo-900' ?>"
                 style="<?= $sectionStyle ?>; color: <?= h($sectionTextColor) ?>;">
                <i data-lucide="book-open" class="w-10 h-10 mb-2 group-hover:scale-110 transition-transform" style="color: var(--app-accent);"></i>
                <p class="font-bold text-base sm:text-lg leading-tight text-center drop-shadow">PGMs</p>
                <p class="text-[10px] uppercase tracking-wide mt-0.5 opacity-90">Pequenos Grupos</p>
                <span class="absolute top-2 right-2 inline-flex items-center px-2 py-0.5 rounded-full bg-yellow-400/90 text-[10px] font-bold text-slate-900">
                    Membros
                </span>
            </div>
        </a>

        <!-- Placeholder se sem ministérios -->
        <?php if (empty($ministerios)): ?>
        <div class="col-span-2 sm:col-span-3 lg:col-span-4 text-center py-8 text-slate-400">
            <i data-lucide="church" class="w-12 h-12 mx-auto mb-2 opacity-30"></i>
            <p class="text-sm">Os ministérios aparecerão aqui</p>
        </div>
        <?php endif; ?>

    </div>
</main>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();

    // ── Dropdown menu ──────────────────────────────────────────────────────
    const menuBtn  = document.getElementById('user-menu-btn');
    const dropdown = document.getElementById('user-dropdown');
    if (menuBtn && dropdown) {
        menuBtn.addEventListener('click', () => {
            const open = dropdown.classList.toggle('hidden');
            menuBtn.setAttribute('aria-expanded', !open);
        });
        document.addEventListener('click', (e) => {
            if (!document.getElementById('user-menu-wrapper')?.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    }

    // ── Banner carousel ────────────────────────────────────────────────────
    const slides = document.querySelectorAll('[data-slide]');
    const dots   = document.querySelectorAll('[data-dot]');
    let current  = 0;
    let paused   = false;

    const bannerData = <?= json_encode(array_map(fn($b) => [
        'imagem_url' => $b['imagem_url'],
        'titulo'     => $b['titulo'],
        'descricao'  => $b['descricao'] ?? '',
    ], $banners), JSON_UNESCAPED_UNICODE) ?>;

    function carouselGoTo(idx) {
        if (!slides.length) return;
        slides[current].classList.replace('opacity-100', 'opacity-0');
        slides[current].classList.replace('z-10', 'z-0');
        slides[current].classList.add('pointer-events-none');
        slides[current].setAttribute('aria-hidden', 'true');
        if (dots[current]) {
            dots[current].className = 'h-1.5 rounded-full transition-all w-1.5 bg-white/60';
        }

        current = ((idx % slides.length) + slides.length) % slides.length;

        slides[current].classList.replace('opacity-0', 'opacity-100');
        slides[current].classList.replace('z-0', 'z-10');
        slides[current].classList.remove('pointer-events-none');
        slides[current].setAttribute('aria-hidden', 'false');
        if (dots[current]) {
            dots[current].className = 'h-1.5 rounded-full transition-all w-6 bg-white';
        }
    }

    function carouselNext() { carouselGoTo(current + 1); }
    function carouselPrev() { carouselGoTo(current - 1); }

    if (slides.length > 1) {
        const cs = document.getElementById('carousel-section');
        if (cs) {
            cs.addEventListener('mouseenter', () => { paused = true; });
            cs.addEventListener('mouseleave', () => { paused = false; });

            // Touch swipe support
            let touchStartX = 0;
            cs.addEventListener('touchstart', (e) => { touchStartX = e.touches[0].clientX; paused = true; }, { passive: true });
            cs.addEventListener('touchend', (e) => {
                const diff = touchStartX - e.changedTouches[0].clientX;
                if (Math.abs(diff) > 40) diff > 0 ? carouselNext() : carouselPrev();
                paused = false;
            }, { passive: true });
        }
        setInterval(() => { if (!paused) carouselNext(); }, 6000);
    }

    // ── Lightbox ───────────────────────────────────────────────────────────
    function openLightbox(idx) {
        const b = bannerData[idx];
        if (!b) return;
        document.getElementById('lightbox-img').src   = b.imagem_url;
        document.getElementById('lightbox-img').alt   = b.titulo;
        document.getElementById('lightbox-title').textContent = b.titulo;
        document.getElementById('lightbox-desc').textContent  = b.descricao;
        const lb = document.getElementById('lightbox');
        lb.classList.remove('hidden');
        lb.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        const lb = document.getElementById('lightbox');
        lb.classList.add('hidden');
        lb.style.display = '';
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeLightbox();
    });
</script>
</body>
</html>
