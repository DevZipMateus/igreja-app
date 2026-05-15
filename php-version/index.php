<?php
if (function_exists('opcache_invalidate')) opcache_invalidate(__FILE__, true);
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user        = get_session_user();
$tema        = get_tema();

// Troca de unidade via GET
if (isset($_GET['unidade']) && (int)$_GET['unidade'] > 0) {
    $uid_req = (int)$_GET['unidade'];
    $uid_check = db_row('SELECT id FROM unidades WHERE id = ? AND ativa = 1', [$uid_req]);
    if ($uid_check) {
        if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }
        $_SESSION['unidade_id'] = $uid_req;
        if ($user) {
            db_execute('UPDATE users SET unidade_id = ? WHERE id = ?', [$uid_req, $user['id']]);
            $_SESSION['user']['unidade_id'] = $uid_req;
        }
    }
    header('Location: index.php');
    exit;
}

$_uid        = get_current_unidade_id();
$ministerios = db_query('SELECT * FROM ministerios WHERE ativo = 1 AND unidade_id = ? ORDER BY nome ASC', [$_uid]);
$banners     = db_query('SELECT * FROM banners WHERE ativo = 1 AND unidade_id = ? ORDER BY ordem ASC, created_at DESC', [$_uid]);
$_unidades   = db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC');

$nome_exibido = $tema['nome_igreja'] ?? APP_NAME;

// Flag: mostrar banner de notificação só na primeira abertura após login
$show_notif_banner = !empty($_SESSION['show_notif_prompt']);
unset($_SESSION['show_notif_prompt']);
?>
<!-- ibc-v4-refinado -->
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($nome_exibido) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script>
        window._deferredInstall = null;
        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            window._deferredInstall = e;
            var btn = document.getElementById('btn-install-app');
            if (btn) btn.style.display = 'flex';
        });
        window.addEventListener('appinstalled', function() {
            var btn = document.getElementById('btn-install-app');
            if (btn) btn.style.display = 'none';
        });
    </script>

    <!-- Tipografia editorial: serif para títulos, sans humanista para corpo -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --font-display: 'Spectral', 'Georgia', serif;
            --font-body: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        body { font-family: var(--font-body); -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }

        .section-card-overlay { background: linear-gradient(to top, rgba(0,0,0,0.78) 0%, rgba(0,0,0,0.25) 55%, transparent 100%); }
        .carousel-slide { transition: opacity .7s ease-in-out; }

        /* Carousel responsive heights */
        .carousel-wrap {
            position: relative; width: 100%; overflow: hidden;
            border-radius: 1.25rem; background: var(--app-bg);
            aspect-ratio: 4/3;
            box-shadow: 0 1px 2px rgba(15,26,20,.04), 0 12px 32px rgba(15,26,20,.08);
        }
        @media (min-width: 480px)  { .carousel-wrap { aspect-ratio: 16/9; } }
        @media (min-width: 768px)  { .carousel-wrap { aspect-ratio: 16/9; max-height: 420px; } }
        @media (min-width: 1024px) { .carousel-wrap { aspect-ratio: 16/9; max-height: 500px; } }
        @media (min-width: 1280px) { .carousel-wrap { aspect-ratio: 16/9; max-height: 540px; } }
        @media (min-width: 1536px) { .carousel-wrap { max-height: 580px; } }

        /* Accent rule */
        .accent-rule { display:block; width:32px; height:2px; background: var(--app-accent); margin-top: 8px; }

        /* Card hover */
        .card-section { transition: transform .25s ease, box-shadow .25s ease; }
        .card-section:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(15,26,20,.10); }
        .card-section:active { transform: scale(.97); }

        /* Lightbox responsive */
        #lightbox { align-items: flex-start; overflow-y: auto; padding-top: 56px; }
        @media (min-width: 640px) { #lightbox { align-items: center; padding-top: 1rem; } }
        #lightbox-img { width: 100%; max-height: 52vw; object-fit: contain; border-radius: 0.75rem; }
        @media (max-width: 479px) { #lightbox-img { max-height: 56vw; } }
        @media (min-width: 640px) { #lightbox-img { max-height: 65vh; } }
        @media (min-width: 1024px) { #lightbox-img { max-height: 70vh; } }

        /* Bottom tab bar */
        .bottom-nav-link { color: var(--app-muted); transition: color .18s, background-color .18s; -webkit-tap-highlight-color: transparent; }
        .bottom-nav-link.active { color: var(--app-primary); background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); }
        /* Fade-in on scroll */
        .js .fade-in-up { opacity: 0; transform: translateY(16px); transition: opacity .45s ease, transform .45s ease; }
        .js .fade-in-up.visible { opacity: 1; transform: translateY(0); }
    </style>
    <script>document.documentElement.classList.add('js')</script>
</head>
<body class="min-h-screen flex flex-col" style="background-color: var(--app-bg); color: var(--app-text);">

<!-- ═══ HEADER ════════════════════════════════════════════════════════════ -->
<header class="sticky top-0 z-40 border-b" style="background-color: var(--app-header); border-color: color-mix(in srgb, var(--app-header) 80%, black);">
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-16 sm:h-[68px]">
            <!-- Logo + nome -->
            <a href="index.php" class="flex items-center gap-3 min-w-0">
                <?php if (!empty($tema['logo_url'])): ?>
                    <div class="w-11 h-11 flex-shrink-0 rounded-xl overflow-hidden bg-white shadow-sm">
                        <img src="<?= h($tema['logo_url']) ?>" alt="<?= h($nome_exibido) ?>" class="w-full h-full object-contain p-0.5">
                    </div>
                <?php else: ?>
                    <div class="w-11 h-11 flex-shrink-0 rounded-xl flex items-center justify-center bg-white/95 shadow-sm">
                        <i data-lucide="church" class="w-5 h-5" style="color: var(--app-primary);"></i>
                    </div>
                <?php endif; ?>

                <?php if (!empty($tema['exibir_nome']) && $nome_exibido): ?>
                    <div class="leading-none min-w-0">
                        <div class="font-display text-lg sm:text-xl font-medium truncate" style="color: var(--app-header-text);">
                            <?= h($nome_exibido) ?>
                        </div>
                        <div class="hidden sm:block text-[10px] tracking-[0.2em] uppercase mt-1.5 opacity-70" style="color: var(--app-header-text);">
                            Igreja · Família
                        </div>
                    </div>
                <?php endif; ?>
            </a>

            <!-- Nav desktop (oculto no mobile — coberto pela bottom bar) -->
            <nav class="hidden md:flex items-center gap-0.5 mx-4">
                <a href="eventos.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color: var(--app-header-text);">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Eventos
                </a>
                <a href="pgms.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color: var(--app-header-text);">
                    <i data-lucide="users" class="w-4 h-4"></i> PGMs
                </a>
                <a href="sobre.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color: var(--app-header-text);">
                    <i data-lucide="info" class="w-4 h-4"></i> Sobre
                </a>
            </nav>

            <!-- Usuário ou botão login -->
            <?php if ($user): ?>
                <div class="relative" id="user-menu-wrapper">
                    <button
                        id="user-menu-btn"
                        class="flex items-center gap-2 bg-white/15 hover:bg-white/25 active:scale-95 px-2 py-1.5 rounded-full text-sm font-medium transition-all"
                        style="color: var(--app-header-text);"
                        aria-haspopup="true"
                        aria-expanded="false"
                    >
                        <?php if (!empty($user['foto_url'])): ?>
                            <img src="<?= h($user['foto_url']) ?>" alt="<?= h($user['nome']) ?>" class="w-8 h-8 rounded-full object-cover ring-2 ring-white/40">
                        <?php else: ?>
                            <div class="w-8 h-8 rounded-full overflow-hidden flex items-center justify-center text-xs font-bold ring-2 ring-white/40" style="background-color: var(--app-accent); color: #1a1a1a;">
                                <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
                            </div>
                        <?php endif; ?>
                        <i data-lucide="chevron-down" class="w-4 h-4"></i>
                    </button>

                    <!-- Dropdown -->
                    <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-60 rounded-2xl shadow-xl z-50 overflow-hidden border" style="background-color: var(--app-card); border-color: var(--app-border);" role="menu">
                        <div class="px-4 py-3 border-b" style="border-color: var(--app-border);">
                            <p class="text-[10px] uppercase tracking-wider leading-tight" style="color: var(--app-muted);">Logado como</p>
                            <p class="font-display text-base font-medium truncate mt-0.5" style="color: var(--app-text);"><?= h($user['nome']) ?></p>
                        </div>
                        <?php if ($user['role'] === 'admin_master'): ?>
                        <a href="painel/index.php" class="flex items-center gap-3 px-4 py-3 text-sm hover:opacity-80" style="color: var(--app-text);" role="menuitem">
                            <i data-lucide="layout-dashboard" class="w-4 h-4" style="color: var(--app-muted);"></i> Painel Admin
                        </a>
                        <?php endif; ?>
                        <?php if (in_array($user['role'], ['lider', 'admin_master'])): ?>
                        <a href="lider/index.php" class="flex items-center gap-3 px-4 py-3 text-sm hover:opacity-80" style="color: var(--app-text);" role="menuitem">
                            <i data-lucide="users" class="w-4 h-4" style="color: var(--app-muted);"></i> Área Líder
                        </a>
                        <?php endif; ?>
                        <a href="minha-foto.php" class="flex items-center gap-3 px-4 py-3 text-sm hover:opacity-80" style="color: var(--app-text);" role="menuitem">
                            <i data-lucide="camera" class="w-4 h-4" style="color: var(--app-muted);"></i> Minha Foto
                        </a>
                        <a href="trocar-senha.php" class="flex items-center gap-3 px-4 py-3 text-sm hover:opacity-80" style="color: var(--app-text);" role="menuitem">
                            <i data-lucide="key-round" class="w-4 h-4" style="color: var(--app-muted);"></i> Minha Conta
                        </a>
                        <button id="btn-install-app" onclick="triggerInstall()"
                                style="display:none; color: var(--app-text);"
                                class="flex items-center gap-3 px-4 py-3 text-sm hover:opacity-80 w-full text-left"
                                role="menuitem">
                            <i data-lucide="download" class="w-4 h-4" style="color: var(--app-muted);"></i> Baixar App
                        </button>
                        <?php if (count($_unidades) > 1): ?>
                        <div class="px-4 py-3 border-t" style="border-color: var(--app-border);">
                            <p class="text-[10px] uppercase tracking-wider mb-2" style="color: var(--app-muted);">Unidade</p>
                            <div class="flex flex-col gap-1">
                            <?php foreach ($_unidades as $_u): ?>
                                <a href="index.php?unidade=<?= (int)$_u['id'] ?>"
                                   class="text-xs px-2 py-1.5 rounded-lg <?= $_u['id'] == $_uid ? 'font-bold' : '' ?>"
                                   style="<?= $_u['id'] == $_uid ? 'background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); color: var(--app-primary);' : 'color: var(--app-text);' ?>">
                                    <?= $_u['id'] == $_uid ? '✓ ' : '' ?><?= h($_u['nome']) ?>
                                </a>
                            <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        <a href="logout.php" class="flex items-center gap-3 px-4 py-3 text-sm text-red-600 hover:bg-red-50 border-t" style="border-color: var(--app-border);" role="menuitem">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Sair
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <div class="flex items-center gap-2">
                    <?php if (count($_unidades) > 1): ?>
                    <div class="relative">
                        <button onclick="document.getElementById('unit-dd').classList.toggle('hidden')"
                                class="inline-flex items-center gap-1 text-xs font-medium px-3 py-2 rounded-full border"
                                style="color: var(--app-text); border-color: var(--app-border); background-color: var(--app-card);">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                            <?php foreach ($_unidades as $_u): if ($_u['id'] == $_uid): echo h($_u['nome']); break; endif; endforeach; ?>
                        </button>
                        <div id="unit-dd" class="hidden absolute right-0 mt-1 w-48 rounded-xl shadow-xl border z-50 overflow-hidden"
                             style="background-color: var(--app-card); border-color: var(--app-border);">
                            <?php foreach ($_unidades as $_u): ?>
                            <a href="index.php?unidade=<?= (int)$_u['id'] ?>"
                               class="flex items-center gap-2 px-3 py-2.5 text-xs hover:opacity-80"
                               style="color: <?= $_u['id'] == $_uid ? 'var(--app-primary)' : 'var(--app-text)' ?>; font-weight: <?= $_u['id'] == $_uid ? '600' : '400' ?>;">
                                <?= $_u['id'] == $_uid ? '✓ ' : '' ?><?= h($_u['nome']) ?>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    <a
                        href="login.php"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 sm:px-5 py-2 sm:py-2.5 rounded-full transition-all active:scale-95"
                        style="background-color: var(--app-accent); color: #1A1A1A;"
                    >
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        Entrar
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>

<!-- ═══ BANNER CAROUSEL ══════════════════════════════════════════════════ -->
<?php if (!empty($banners)): ?>
<section class="px-4 sm:px-6 pt-4 sm:pt-6" id="carousel-section">
    <div class="max-w-screen-2xl mx-auto">
    <div class="carousel-wrap">
        <?php foreach ($banners as $i => $banner): ?>
        <div
            class="carousel-slide absolute inset-0 <?= $i === 0 ? 'opacity-100 z-10' : 'opacity-0 z-0 pointer-events-none' ?>"
            data-slide="<?= $i ?>"
            aria-hidden="<?= $i !== 0 ? 'true' : 'false' ?>"
            onclick="openLightbox(<?= $i ?>)"
            style="cursor:pointer;"
        >
            <img
                src="<?= h($banner['imagem_url']) ?>"
                alt="<?= h($banner['titulo']) ?>"
                class="w-full h-full object-contain"
                <?= $i === 0 ? 'loading="eager"' : 'loading="lazy"' ?>
            >
        </div>
        <?php endforeach; ?>

        <?php if (count($banners) > 1): ?>
        <!-- Arrows -->
        <button onclick="event.stopPropagation(); carouselPrev();" aria-label="Banner anterior"
            class="hidden sm:flex absolute left-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 items-center justify-center rounded-full bg-black/35 hover:bg-black/55 text-white transition-colors backdrop-blur-sm">
            <i data-lucide="chevron-left" class="w-5 h-5"></i>
        </button>
        <button onclick="event.stopPropagation(); carouselNext();" aria-label="Próximo banner"
            class="hidden sm:flex absolute right-3 top-1/2 -translate-y-1/2 z-20 w-10 h-10 items-center justify-center rounded-full bg-black/35 hover:bg-black/55 text-white transition-colors backdrop-blur-sm">
            <i data-lucide="chevron-right" class="w-5 h-5"></i>
        </button>

        <!-- Dots -->
        <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex gap-1.5" id="carousel-dots">
            <?php foreach ($banners as $i => $_): ?>
            <button
                onclick="event.stopPropagation(); carouselGoTo(<?= $i ?>);"
                aria-label="Banner <?= $i + 1 ?>"
                class="h-1.5 rounded-full transition-all <?= $i === 0 ? 'w-7 bg-white' : 'w-1.5 bg-white/60' ?>"
                data-dot="<?= $i ?>"
            ></button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    </div><!-- /max-w-screen-2xl -->
</section>

<!-- Lightbox -->
<div id="lightbox" class="fixed inset-0 z-50 hidden bg-black/92 backdrop-blur-sm flex justify-center p-3 sm:p-6" onclick="closeLightbox()">
    <button onclick="closeLightbox()" aria-label="Fechar"
        class="fixed top-3 right-3 z-10 w-10 h-10 sm:w-11 sm:h-11 rounded-full bg-white/20 hover:bg-white/35 text-white flex items-center justify-center transition-colors">
        <i data-lucide="x" class="w-5 h-5 sm:w-6 sm:h-6"></i>
    </button>
    <div class="relative w-full max-w-4xl flex flex-col items-center pb-8 sm:pb-4 sm:justify-center sm:my-auto">
        <img id="lightbox-img" src="" alt="">
        <div class="text-center mt-3 sm:mt-5 px-4 py-3 sm:px-6 sm:py-4 rounded-2xl bg-black/65 backdrop-blur-sm max-w-2xl w-full mx-2"
             onclick="event.stopPropagation()">
            <h3 id="lightbox-title" class="font-display text-white text-xl sm:text-2xl lg:text-3xl font-medium leading-snug"></h3>
            <p id="lightbox-desc" class="text-white/85 text-xs sm:text-sm mt-1.5 leading-relaxed"></p>
            <a id="lightbox-inscricao" href="#" target="_blank" rel="noopener noreferrer"
               class="hidden mt-4 inline-flex items-center gap-2 px-5 py-2.5 sm:px-7 sm:py-3 rounded-full font-semibold text-sm sm:text-base transition-opacity hover:opacity-90 active:scale-95"
               style="background-color: var(--app-accent); color: #1A1A1A;">
                <i data-lucide="clipboard-list" class="w-4 h-4"></i>
                Inscrever-se
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<section class="px-4 sm:px-6 pt-4 sm:pt-6">
    <div class="max-w-screen-2xl mx-auto rounded-2xl p-8 text-center" style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 65%, black)); color: var(--app-primary-text);">
        <i data-lucide="calendar" class="w-12 h-12 mx-auto mb-3 opacity-80" style="color: var(--app-accent);"></i>
        <p class="font-display text-xl font-medium">Nenhum evento em destaque</p>
        <p class="opacity-75 text-sm mt-1">Em breve, novidades por aqui.</p>
    </div>
</section>
<?php endif; ?>

<!-- ═══ SECTION TITLE ═════════════════════════════════════════════════════ -->
<section class="px-4 sm:px-6 pt-6 sm:pt-10">
    <div class="max-w-screen-2xl mx-auto fade-in-up">
        <div class="text-[10px] sm:text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-muted);">
            Conheça
        </div>
        <h2 class="font-display text-[26px] sm:text-3xl lg:text-4xl font-medium mt-1" style="color: var(--app-text);">
            Nossos ministérios
        </h2>
        <span class="accent-rule"></span>
    </div>
</section>

<!-- ═══ GRID DE MINISTÉRIOS ══════════════════════════════════════════════ -->
<main class="flex-1 px-4 sm:px-6 pt-4 pb-28 sm:pb-16">
    <div class="max-w-screen-2xl mx-auto">
    <div class="grid grid-cols-2 gap-3 sm:gap-4 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 2xl:grid-cols-6">

        <?php
        $hasSectionBg = !empty($tema['section_bg_color']) && $tema['section_bg_color'] !== 'none' && $tema['section_bg_color'] !== 'transparent';
        $sectionStyle = $hasSectionBg
            ? 'background-color:' . $tema['section_bg_color'] . '; background-image: none;'
            : '';
        $sectionTextColor = $tema['section_text_color'] ?? '#FFFFFF';
        ?>

        <!-- MINISTÉRIOS dinâmicos -->
        <?php foreach ($ministerios as $min): ?>
        <a href="ministerio.php?slug=<?= urlencode($min['slug']) ?>"
           class="card-section fade-in-up group flex flex-col rounded-2xl overflow-hidden border"
           style="background-color: var(--app-card); border-color: var(--app-border); box-shadow: 0 1px 2px rgba(15,26,20,.04);">
            <!-- Imagem quadrada -->
            <div class="relative aspect-square overflow-hidden">
                <?php if (!empty($min['imagem_capa'])): ?>
                    <img src="<?= h($min['imagem_capa']) ?>" alt="<?= h($min['nome']) ?>"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                <?php else: ?>
                    <div class="w-full h-full"
                         style="<?= $hasSectionBg ? 'background-color:' . h($tema['section_bg_color']) . ';' : 'background: linear-gradient(160deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 55%, black));' ?>">
                    </div>
                <?php endif; ?>
            </div>
            <!-- Nome em fundo sólido — sempre legível -->
            <div class="px-3 py-2.5 border-t" style="border-color: var(--app-border);">
                <p class="font-display text-sm sm:text-base font-medium leading-tight truncate" style="color: var(--app-text);"><?= h($min['nome']) ?></p>
            </div>
        </a>
        <?php endforeach; ?>

        <!-- Placeholder se sem ministérios -->
        <?php if (empty($ministerios)): ?>
        <div class="col-span-2 sm:col-span-3 lg:col-span-4 xl:col-span-5 2xl:col-span-6 text-center py-10" style="color: var(--app-muted);">
            <i data-lucide="church" class="w-12 h-12 mx-auto mb-2 opacity-30"></i>
            <p class="text-sm">Os ministérios aparecerão aqui</p>
        </div>
        <?php endif; ?>

    </div>
    </div>
</main>


<!-- ═══ BOTTOM TAB BAR (mobile) ══════════════════════════════════════════ -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 border-t"
     style="background-color: var(--app-card); border-color: var(--app-border); padding-bottom: env(safe-area-inset-bottom, 0px);">
    <div class="grid grid-cols-4 h-16">
        <a href="index.php" class="bottom-nav-link active flex flex-col items-center justify-center gap-0.5 mx-1 my-1 rounded-xl">
            <i data-lucide="home" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium leading-none">Home</span>
        </a>
        <a href="eventos.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-1 my-1 rounded-xl">
            <i data-lucide="calendar" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium leading-none">Eventos</span>
        </a>
        <a href="pgms.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-1 my-1 rounded-xl">
            <i data-lucide="users" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium leading-none">PGMs</span>
        </a>
        <a href="sobre.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-1 my-1 rounded-xl">
            <i data-lucide="info" class="w-5 h-5"></i>
            <span class="text-[10px] font-medium leading-none">Sobre</span>
        </a>
    </div>
</nav>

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
        'imagem_url'     => $b['imagem_url'],
        'titulo'         => $b['titulo'],
        'descricao'      => $b['descricao'] ?? '',
        'link_inscricao' => $b['link_inscricao'] ?? '',
        'data_inscricao' => $b['data_inscricao'] ?? '',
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
            dots[current].className = 'h-1.5 rounded-full transition-all w-7 bg-white';
        }
    }

    function carouselNext() { carouselGoTo(current + 1); }
    function carouselPrev() { carouselGoTo(current - 1); }

    if (slides.length > 1) {
        const cs = document.getElementById('carousel-section');
        if (cs) {
            cs.addEventListener('mouseenter', () => { paused = true; });
            cs.addEventListener('mouseleave', () => { paused = false; });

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
        document.getElementById('lightbox-img').src = b.imagem_url;
        document.getElementById('lightbox-img').alt = b.titulo;
        document.getElementById('lightbox-title').textContent = b.titulo;
        document.getElementById('lightbox-desc').textContent  = b.descricao;

        const btn = document.getElementById('lightbox-inscricao');
        const inscricaoPasta = b.data_inscricao && new Date(b.data_inscricao.replace(' ','T')) < new Date();
        if (b.link_inscricao && !inscricaoPasta) {
            btn.href = b.link_inscricao;
            btn.classList.remove('hidden');
        } else {
            btn.classList.add('hidden');
        }

        const lb = document.getElementById('lightbox');
        lb.classList.remove('hidden');
        lb.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        lucide.createIcons();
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

    // Fade-in on scroll
    document.documentElement.classList.add('js');
    const fadeEls = document.querySelectorAll('.fade-in-up');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.06 });
        fadeEls.forEach((el, i) => { el.style.transitionDelay = (i * 50) + 'ms'; io.observe(el); });
    } else {
        fadeEls.forEach(el => el.classList.add('visible'));
    }
</script>

<!-- Banner de permissão de notificações (usuário logado) -->
<?php if ($user): ?>
<div id="push-notif-banner"
     style="display:none; position:fixed; bottom:0; left:0; right:0; z-index:9997;
            background: var(--app-card); border-top: 1px solid var(--app-border);
            box-shadow: 0 -4px 24px rgba(0,0,0,0.12); padding: 16px 20px 28px;
            border-radius: 20px 20px 0 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif;">

    <button onclick="dismissPushBanner()"
            style="position:absolute; top:12px; right:16px; background:none; border:none;
                   cursor:pointer; color:var(--app-muted); padding:4px; line-height:1;">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>

    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
        <div style="width:42px; height:42px; border-radius:12px; background:var(--app-primary);
                    display:flex; align-items:center; justify-content:center; flex-shrink:0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24"
                 stroke="white" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17H9a6 6 0 016-6V7a3 3 0 10-6 0v4a6 6 0 016 6zm0 0a3 3 0 01-6 0"/></svg>
        </div>
        <div>
            <p style="margin:0; font-weight:700; font-size:15px; color:var(--app-text);">Ativar notificações</p>
            <p style="margin:0; font-size:13px; color:var(--app-muted);">Receba avisos de eventos e cultos</p>
        </div>
    </div>

    <div style="display:flex; gap:10px;">
        <button onclick="dismissPushBanner()"
                style="flex:1; padding:10px; border-radius:12px; border:1px solid var(--app-border);
                       background:none; font-size:14px; font-weight:500; color:var(--app-muted); cursor:pointer;">
            Agora não
        </button>
        <button id="push-notif-btn" onclick="activatePushNotif()"
                style="flex:2; padding:10px; border-radius:12px; border:none;
                       background:var(--app-primary); color:var(--app-primary-text);
                       font-size:14px; font-weight:600; cursor:pointer;">
            🔔 Ativar
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Banner de instalação iOS -->
<div id="ios-install-banner"
     style="display:none; position:fixed; bottom:0; left:0; right:0; z-index:9999;
            background: var(--app-card); border-top: 1px solid var(--app-border);
            box-shadow: 0 -4px 24px rgba(0,0,0,0.12); padding: 16px 20px 28px;
            border-radius: 20px 20px 0 0; font-family: 'Plus Jakarta Sans', system-ui, sans-serif;">

    <button onclick="dismissIosBanner()"
            style="position:absolute; top:12px; right:16px; background:none; border:none;
                   cursor:pointer; color: var(--app-muted); padding:4px; line-height:1;">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
    </button>

    <div style="display:flex; align-items:center; gap:12px; margin-bottom:14px;">
        <?php if (!empty($tema['logo_url'])): ?>
        <img src="<?= h($tema['logo_url']) ?>" alt="" style="width:44px;height:44px;border-radius:10px;object-fit:contain;background:#fff;padding:2px;">
        <?php else: ?>
        <div style="width:44px;height:44px;border-radius:10px;background:var(--app-primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24"
                 stroke="white" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 2L3 9v13h6v-6h6v6h6V9L12 2z"/></svg>
        </div>
        <?php endif; ?>
        <div>
            <p style="margin:0; font-weight:700; font-size:15px; color:var(--app-text);">Instale o app</p>
            <p style="margin:0; font-size:13px; color:var(--app-muted);">Acesse direto da tela inicial</p>
        </div>
    </div>

    <div style="display:flex; flex-direction:column; gap:10px;">
        <div style="display:flex; align-items:center; gap:10px;">
            <span style="width:26px;height:26px;border-radius:50%;background:var(--app-primary);color:#fff;
                         font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;">1</span>
            <span style="font-size:14px;color:var(--app-text);">Toque em
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 50 50"
                     fill="currentColor" style="display:inline;vertical-align:middle;margin:0 2px;">
                    <path d="M30.3 13.7L25 8.4l-5.3 5.3-1.4-1.4L25 5.6l6.7 6.7z"/>
                    <path d="M24 7h2v21h-2z"/>
                    <path d="M35 40H15c-1.7 0-3-1.3-3-3V19c0-1.7 1.3-3 3-3h7v2h-7c-.6 0-1 .4-1 1v18c0 .6.4 1 1 1h20c.6 0 1-.4 1-1V19c0-.6-.4-1-1-1h-7v-2h7c1.7 0 3 1.3 3 3v18c0 1.7-1.3 3-3 3z"/>
                </svg>
                na barra inferior do Safari
            </span>
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
            <span style="width:26px;height:26px;border-radius:50%;background:var(--app-primary);color:#fff;
                         font-size:13px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;">2</span>
            <span style="font-size:14px;color:var(--app-text);">Selecione <strong>"Adicionar à Tela de Início"</strong></span>
        </div>
    </div>

    <!-- seta apontando para baixo -->
    <div style="text-align:center; margin-top:14px; color:var(--app-muted);">
        <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" fill="none" viewBox="0 0 24 24"
             stroke="currentColor" stroke-width="1.5" style="animation: bounce-down 1.2s infinite;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
        </svg>
    </div>
</div>

<style>
@keyframes bounce-down {
    0%,100% { transform: translateY(0); }
    50%      { transform: translateY(5px); }
}
</style>

<script>
(function () {
    const isIOS       = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
    const isSafari    = /Safari/.test(navigator.userAgent) && !/CriOS|FxiOS|OPiOS|mercury/.test(navigator.userAgent);
    const isStandalone = window.navigator.standalone === true
                      || window.matchMedia('(display-mode: standalone)').matches;

    if (isStandalone) return; // já instalado, não mostra nada

    if (isIOS && isSafari) {
        // Mostra botão no menu
        const btn = document.getElementById('btn-install-app');
        if (btn) btn.style.display = 'flex';
        // Auto-mostra banner só na primeira visita
        if (!localStorage.getItem('pwa-ios-dismissed')) {
            setTimeout(() => {
                const b = document.getElementById('ios-install-banner');
                if (b) b.style.display = 'block';
            }, 2500);
        }
    }
    // Android: botão aparece via evento beforeinstallprompt (script no <head>)
})();

function triggerInstall() {
    // Fecha o dropdown
    const dd = document.getElementById('user-dropdown');
    if (dd) dd.classList.add('hidden');
    const mb = document.getElementById('user-menu-btn');
    if (mb) mb.setAttribute('aria-expanded', 'false');

    if (window._deferredInstall) {
        // Android Chrome — abre o prompt nativo
        window._deferredInstall.prompt();
        window._deferredInstall.userChoice.then(choice => {
            if (choice.outcome === 'accepted') {
                const btn = document.getElementById('btn-install-app');
                if (btn) btn.style.display = 'none';
            }
            window._deferredInstall = null;
        });
    } else {
        // iOS Safari — mostra instruções
        const b = document.getElementById('ios-install-banner');
        if (b) b.style.display = 'block';
    }
}

function dismissIosBanner() {
    localStorage.setItem('pwa-ios-dismissed', '1');
    const b = document.getElementById('ios-install-banner');
    if (b) b.style.display = 'none';
}

<?php if ($user): ?>
// ── Notificações globais ──────────────────────────────────────────────────────
const _VPUB = '<?= VAPID_PUBLIC_KEY ?>';

function _b64uArr(b) {
    const pad = '='.repeat((4 - b.length % 4) % 4);
    const raw = atob((b + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
}

async function registerPushGlobal() {
    if (!('serviceWorker' in navigator && 'PushManager' in window)) return false;
    if (Notification.permission !== 'granted') return false;
    const reg = await navigator.serviceWorker.ready;
    let sub   = await reg.pushManager.getSubscription();
    if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: _b64uArr(_VPUB) });
    const j = sub.toJSON();
    await fetch('/api/push-subscribe.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth }),
    });
    localStorage.setItem('push-registered', '1');
    return true;
}

async function activatePushNotif() {
    const btn = document.getElementById('push-notif-btn');
    btn.textContent = 'Ativando…';
    btn.disabled = true;
    const perm = await Notification.requestPermission();
    if (perm === 'granted') {
        await registerPushGlobal();
        document.getElementById('push-notif-banner').style.display = 'none';
    } else {
        localStorage.setItem('push-dismissed', '1');
        document.getElementById('push-notif-banner').style.display = 'none';
    }
}

function dismissPushBanner() {
    localStorage.setItem('push-dismissed', '1');
    document.getElementById('push-notif-banner').style.display = 'none';
}

(async function () {
    if (!('Notification' in window)) return;
    // Já tem permissão — registra silenciosamente se ainda não registrou neste dispositivo
    if (Notification.permission === 'granted' && !localStorage.getItem('push-registered')) {
        await registerPushGlobal();
        return;
    }
    // Primeira abertura após login — mostra banner se ainda não perguntou
    const firstLogin = <?= $show_notif_banner ? 'true' : 'false' ?>;
    if (firstLogin && Notification.permission === 'default') {
        setTimeout(() => {
            const b = document.getElementById('push-notif-banner');
            if (b) b.style.display = 'block';
        }, 1500);
    }
})();
<?php endif; ?>
</script>
</body>
</html>
