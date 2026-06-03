<?php
/**
 * Partial — abertura do layout do painel admin.
 * Espera as variáveis no escopo:
 *   $tema         (array)
 *   $user         (array)
 *   $page_title   (string, opcional — default "Painel Admin")
 *   $page_label   (string, opcional — mostrado no topbar mobile)
 *   $current_page (string, ex. basename($_SERVER['PHP_SELF']))
 *
 * Uso:
 *   require_once __DIR__ . '/../includes/auth.php';
 *   require_once __DIR__ . '/../includes/functions.php';
 *   $user = require_admin();
 *   $tema = get_tema();
 *   $page_title = 'Usuários — Painel Admin';
 *   $page_label = 'Usuários';
 *   $current_page = basename($_SERVER['PHP_SELF']);
 *   include __DIR__ . '/_admin_open.php';
 *   // ...conteúdo da página...
 *   include __DIR__ . '/_admin_close.php';
 */

$page_title = $page_title ?? 'Painel Admin';
$page_label = $page_label ?? 'Painel';
$current_page = $current_page ?? basename($_SERVER['PHP_SELF']);

$_is_superadmin   = isset($user['login']) && $user['login'] === 'HztDavi';
$_is_master_admin = is_master_admin($user); // HztDavi OU admin da sede (unidade 1)

// Filtro de unidade para master admins — troca via GET ?admin_unit=X
if ($_is_master_admin && isset($_GET['admin_unit'])) {
    start_session();
    $af = (int)$_GET['admin_unit'];
    if ($af > 0) {
        $_SESSION['admin_unidade_filter'] = $af;
    } else {
        unset($_SESSION['admin_unidade_filter']);
    }
    header('Location: ' . basename($_SERVER['PHP_SELF']));
    exit;
}
$_admin_unidades       = $_is_master_admin ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
$_admin_unit_filter_id = $_is_master_admin ? (int)($_SESSION['admin_unidade_filter'] ?? 0) : 0;

// Navegação da sidebar — mesmo array em todos os arquivos do painel
$ADMIN_NAV = [
    ['index.php',       'layout-dashboard', 'Dashboard'],
    ['usuarios.php',    'users',            'Usuários'],
    ['ministerios.php', 'church',           'Ministérios'],
    ['banners.php',     'image',            'Banners e Eventos'],
    ['sobre.php',       'info',             'Sobre a Igreja'],
    ['pgms.php',        'book-open',        'PGMs'],
    ['tema.php',        'palette',          'Aparência'],
    ['notificacoes.php','bell',             'Notificações'],
    ['backup.php',      'shield',           'Backup e Segurança'],
];
$ADMIN_NAV[] = ['comunidade.php', 'users-round', 'Comunidade'];
$ADMIN_NAV[] = ['conteudo.php',  'library',     'Conteúdo'];
if ($_is_superadmin) {
    $ADMIN_NAV[] = ['unidades.php', 'building-2', 'Unidades']; // só HztDavi cria/gerencia unidades
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($page_title) ?></title>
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
            --sidebar-bg:        var(--app-primary);
            --sidebar-text:      var(--app-primary-text);
            --sidebar-text-dim:  color-mix(in srgb, var(--app-primary-text) 65%, transparent);
            --sidebar-hover:     color-mix(in srgb, var(--app-primary-text) 10%, transparent);
            --sidebar-border:    color-mix(in srgb, var(--app-primary-text) 15%, transparent);
            --sidebar-active-bg: var(--app-accent);
            --sidebar-active-fg: #1A1A1A;
            /* Painel admin: fundo e texto fixos para melhor legibilidade */
            --app-bg:        #ffffff;
            --app-card:      #ffffff;
            --app-text:      #111827;
            --app-muted:     #6b7280;
            --app-border:    #e5e7eb;
            --admin-page-bg: #f1f5f9;
        }
        body { font-family: var(--font-body); -webkit-font-smoothing: antialiased; background-color: var(--admin-page-bg); }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }

        .nav-link { color: var(--sidebar-text-dim); transition: background-color .15s, color .15s; }
        .nav-link:hover { background-color: var(--sidebar-hover); color: var(--sidebar-text); }
        .nav-link.active { background-color: var(--sidebar-active-bg); color: var(--sidebar-active-fg); font-weight: 600; }

        .admin-card { background: var(--app-card); border: 1px solid var(--app-border); border-radius: 14px; }
        .admin-input { background: color-mix(in srgb, var(--app-bg) 40%, var(--app-card) 60%); border: 1px solid var(--app-border); color: var(--app-text); border-radius: 10px; padding: 10px 12px; font-size: 14px; width: 100%; transition: border-color .15s, box-shadow .15s; box-sizing: border-box; }
        .admin-input:focus { outline: none; border-color: var(--app-primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--app-primary) 18%, transparent); }
        .admin-input::placeholder { color: var(--app-muted); opacity: 0.7; }
        .admin-label { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: 0.1em; font-weight: 600; color: var(--app-muted); margin-bottom: 6px; }

        .btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; background: var(--app-primary); color: var(--app-primary-text); font-size: 14px; font-weight: 600; border: none; cursor: pointer; transition: opacity .15s, transform .12s; }
        .btn-primary:hover { opacity: 0.92; }
        .btn-primary:active { transform: scale(.98); }
        .btn-ghost { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background: transparent; color: var(--app-text); border: 1px solid var(--app-border); font-size: 13px; font-weight: 500; cursor: pointer; transition: background-color .15s; }
        .btn-ghost:hover { background-color: var(--app-bg); }
        .btn-danger { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 10px; background: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent); font-size: 13px; font-weight: 600; cursor: pointer; transition: background-color .15s; }
        .btn-danger:hover { background-color: color-mix(in srgb, #DC2626 18%, transparent); }
    </style>
</head>
<body class="min-h-screen">

<div class="flex min-h-screen">

    <!-- ═══ SIDEBAR (desktop) ════════════════════════════════════════════════ -->
    <aside class="hidden md:flex md:flex-col w-64 min-h-screen flex-shrink-0" style="background-color: var(--sidebar-bg); color: var(--sidebar-text);">
        <div class="px-6 py-5 border-b" style="border-color: var(--sidebar-border);">
            <div class="flex items-center gap-3">
                <?php if (!empty($tema['logo_url'])): ?>
                    <img src="<?= h($tema['logo_url']) ?>" alt="logo" class="w-10 h-10 rounded-lg bg-white p-0.5 object-contain flex-shrink-0">
                <?php else: ?>
                    <div class="w-10 h-10 rounded-lg bg-white flex items-center justify-center flex-shrink-0">
                        <i data-lucide="church" class="w-5 h-5" style="color: var(--app-primary);"></i>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <p class="font-display text-lg leading-tight font-medium">Painel Admin</p>
                    <p class="text-xs truncate mt-0.5" style="color: var(--sidebar-text-dim);"><?= h($user['nome']) ?></p>
                    <?php if ($user['login'] === 'HztDavi'): ?>
                    <span class="inline-block text-[9px] font-bold tracking-widest uppercase px-1.5 py-0.5 rounded mt-1"
                          style="background-color: #1E3A8A; color: #fff;">Adm Master</span>
                    <?php else: ?>
                    <span class="inline-block text-[9px] font-bold tracking-widest uppercase px-1.5 py-0.5 rounded mt-1"
                          style="background-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);">Adm</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
            <?php foreach ($ADMIN_NAV as [$file, $icon, $label]):
                $active = $current_page === $file; ?>
            <a href="<?= h($file) ?>"
               class="nav-link <?= $active ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium">
                <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i>
                <?= h($label) ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($_is_master_admin && count($_admin_unidades) > 1): ?>
        <div class="px-3 py-3 border-t" style="border-color: var(--sidebar-border);">
            <p class="text-[10px] uppercase tracking-widest font-semibold px-2 mb-1.5" style="color: var(--sidebar-text-dim);">Gerenciando</p>
            <a href="?admin_unit=0"
               class="nav-link flex items-center gap-2 px-3 py-2 rounded-lg text-xs <?= $_admin_unit_filter_id === 0 ? 'active' : '' ?>">
                <i data-lucide="layers" class="w-3.5 h-3.5 flex-shrink-0"></i> Todas as unidades
            </a>
            <?php foreach ($_admin_unidades as $_au): ?>
            <a href="?admin_unit=<?= (int)$_au['id'] ?>"
               class="nav-link flex items-center gap-2 px-3 py-2 rounded-lg text-xs <?= $_admin_unit_filter_id === (int)$_au['id'] ? 'active' : '' ?>">
                <i data-lucide="building-2" class="w-3.5 h-3.5 flex-shrink-0"></i>
                <?= h($_au['nome']) ?>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="px-3 py-4 border-t space-y-1" style="border-color: var(--sidebar-border);">
            <a href="../index.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home
            </a>
            <a href="../logout.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm">
                <i data-lucide="log-out" class="w-4 h-4"></i> Sair
            </a>
        </div>
    </aside>

    <!-- ═══ MOBILE TOP BAR ═══════════════════════════════════════════════════ -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-40 flex items-center gap-3 px-4 h-14 shadow-md"
         style="background-color: var(--sidebar-bg); color: var(--sidebar-text);">
        <button id="drawer-open" class="p-1">
            <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
        <span class="font-display text-lg font-medium"><?= h($page_label) ?></span>
    </div>

    <!-- Mobile Drawer -->
    <div id="drawer-overlay" class="md:hidden fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50" id="drawer-backdrop"></div>
        <aside class="absolute left-0 top-0 bottom-0 w-72 flex flex-col" style="background-color: var(--sidebar-bg); color: var(--sidebar-text);">
            <div class="px-6 py-5 border-b flex items-center justify-between" style="border-color: var(--sidebar-border);">
                <div class="flex items-center gap-3">
                    <?php if (!empty($tema['logo_url'])): ?>
                        <img src="<?= h($tema['logo_url']) ?>" alt="logo" class="w-9 h-9 rounded-lg bg-white p-0.5 object-contain">
                    <?php else: ?>
                        <div class="w-9 h-9 rounded-lg bg-white flex items-center justify-center">
                            <i data-lucide="church" class="w-4 h-4" style="color: var(--app-primary);"></i>
                        </div>
                    <?php endif; ?>
                    <div>
                        <p class="font-display text-lg font-medium leading-none">Painel Admin</p>
                        <p class="text-xs mt-1" style="color: var(--sidebar-text-dim);"><?= h($user['nome']) ?></p>
                        <?php if ($user['login'] === 'HztDavi'): ?>
                        <span class="inline-block text-[9px] font-bold tracking-widest uppercase px-1.5 py-0.5 rounded mt-1"
                              style="background-color: #1E3A8A; color: #fff;">Adm Master</span>
                        <?php else: ?>
                        <span class="inline-block text-[9px] font-bold tracking-widest uppercase px-1.5 py-0.5 rounded mt-1"
                              style="background-color: rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);">Adm</span>
                        <?php endif; ?>
                    </div>
                </div>
                <button id="drawer-close" style="color: var(--sidebar-text-dim);" class="hover:opacity-80">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
                <?php foreach ($ADMIN_NAV as [$file, $icon, $label]):
                    $active = $current_page === $file; ?>
                <a href="<?= h($file) ?>"
                   class="nav-link <?= $active ? 'active' : '' ?> flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium">
                    <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i>
                    <?= h($label) ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <?php if ($_is_master_admin && count($_admin_unidades) > 1): ?>
            <div class="px-3 py-3 border-t" style="border-color: var(--sidebar-border);">
                <p class="text-[10px] uppercase tracking-widest font-semibold px-2 mb-1.5" style="color: var(--sidebar-text-dim);">Gerenciando</p>
                <a href="?admin_unit=0" class="nav-link flex items-center gap-2 px-3 py-2 rounded-lg text-xs <?= $_admin_unit_filter_id === 0 ? 'active' : '' ?>">
                    <i data-lucide="layers" class="w-3.5 h-3.5 flex-shrink-0"></i> Todas as unidades
                </a>
                <?php foreach ($_admin_unidades as $_au): ?>
                <a href="?admin_unit=<?= (int)$_au['id'] ?>" class="nav-link flex items-center gap-2 px-3 py-2 rounded-lg text-xs <?= $_admin_unit_filter_id === (int)$_au['id'] ? 'active' : '' ?>">
                    <i data-lucide="building-2" class="w-3.5 h-3.5 flex-shrink-0"></i> <?= h($_au['nome']) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            <div class="px-3 py-4 border-t space-y-1" style="border-color: var(--sidebar-border);">
                <a href="../index.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home
                </a>
                <a href="../logout.php" class="nav-link flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Sair
                </a>
            </div>
        </aside>
    </div>

    <!-- ═══ MAIN CONTENT ═════════════════════════════════════════════════════ -->
    <main class="flex-1 overflow-x-hidden pt-14 md:pt-0">
