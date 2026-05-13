<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

// Fetch counts
$cnt_users     = db_row('SELECT COUNT(*) AS c FROM users')['c'] ?? 0;
$cnt_min       = db_row('SELECT COUNT(*) AS c FROM ministerios')['c'] ?? 0;
$cnt_events    = db_row('SELECT COUNT(*) AS c FROM banners WHERE ativo = 1 AND (data_evento IS NULL OR data_evento >= NOW())')['c'] ?? 0;
$cnt_pgms      = db_row('SELECT COUNT(*) AS c FROM pgms')['c'] ?? 0;

// Recent users (last 5)
$recent_users  = db_query('SELECT id, nome_completo, login, role, created_at FROM users ORDER BY created_at DESC LIMIT 5');

// Upcoming events (next 5 banners with data_evento)
$upcoming      = db_query(
    'SELECT b.titulo, b.data_evento, b.local_evento, m.nome AS ministerio_nome
       FROM banners b
       LEFT JOIN (SELECT NULL AS id, NULL AS nome) m ON FALSE
      WHERE b.ativo = 1
      ORDER BY b.data_evento ASC LIMIT 5'
);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Dashboard</title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">

<div class="flex min-h-screen">

    <!-- ═══ SIDEBAR (desktop) ════════════════════════════════════════════════ -->
    <aside class="hidden md:flex md:flex-col w-64 min-h-screen flex-shrink-0" style="background-color:#1e3a8a;">
        <div class="px-6 py-5 border-b border-blue-800">
            <p class="text-white font-bold text-lg leading-tight">Painel Admin</p>
            <p class="text-blue-300 text-sm mt-0.5 truncate"><?= h($user['nome']) ?></p>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
            <?php
            $nav = [
                ['index.php',      'layout-dashboard', 'Dashboard'],
                ['usuarios.php',   'users',            'Usuários'],
                ['ministerios.php','church',           'Ministérios'],
                ['banners.php',    'image',            'Banners e Eventos'],
                ['sobre.php',      'info',             'Sobre a Igreja'],
                ['pgms.php',       'book-open',        'PGMs'],
                ['tema.php',       'palette',          'Aparência'],
                ['backup.php',     'shield',           'Backup e Segurança'],
            ];
            foreach ($nav as [$file, $icon, $label]):
                $active = $current_page === $file;
            ?>
            <a href="<?= h($file) ?>"
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                      <?= $active ? 'bg-blue-700 text-white' : 'text-blue-200 hover:bg-blue-800 hover:text-white' ?>">
                <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i>
                <?= h($label) ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <div class="px-3 py-4 border-t border-blue-800 space-y-0.5">
            <a href="../index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-blue-800 hover:text-white transition-colors">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home
            </a>
            <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-red-700 hover:text-white transition-colors">
                <i data-lucide="log-out" class="w-4 h-4"></i> Sair
            </a>
        </div>
    </aside>

    <!-- ═══ MOBILE TOP BAR ═══════════════════════════════════════════════════ -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-40 flex items-center gap-3 px-4 h-14 bg-blue-900 shadow-md">
        <button id="drawer-open" class="text-white p-1">
            <i data-lucide="menu" class="w-6 h-6"></i>
        </button>
        <span class="text-white font-semibold text-base">Dashboard</span>
    </div>

    <!-- Mobile Drawer Overlay -->
    <div id="drawer-overlay" class="md:hidden fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50" id="drawer-backdrop"></div>
        <aside class="absolute left-0 top-0 bottom-0 w-64 flex flex-col" style="background-color:#1e3a8a;">
            <div class="px-6 py-5 border-b border-blue-800 flex items-center justify-between">
                <div>
                    <p class="text-white font-bold text-lg">Painel Admin</p>
                    <p class="text-blue-300 text-sm"><?= h($user['nome']) ?></p>
                </div>
                <button id="drawer-close" class="text-blue-300 hover:text-white">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
                <?php foreach ($nav as [$file, $icon, $label]):
                    $active = $current_page === $file; ?>
                <a href="<?= h($file) ?>"
                   class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                          <?= $active ? 'bg-blue-700 text-white' : 'text-blue-200 hover:bg-blue-800 hover:text-white' ?>">
                    <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i>
                    <?= h($label) ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <div class="px-3 py-4 border-t border-blue-800 space-y-0.5">
                <a href="../index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-blue-800 hover:text-white transition-colors">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home
                </a>
                <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-red-700 hover:text-white transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Sair
                </a>
            </div>
        </aside>
    </div>

    <!-- ═══ MAIN CONTENT ═════════════════════════════════════════════════════ -->
    <main class="flex-1 overflow-x-hidden pt-14 md:pt-0">
        <div class="px-3 sm:px-4 md:px-8 py-4 sm:py-6 max-w-6xl mx-auto">

            <!-- Heading -->
            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Bem-vindo ao Painel de Administração</h1>
                <p class="text-slate-500 mt-1">Olá, <strong><?= h($user['nome']) ?></strong>! Aqui está um resumo da sua aplicação.</p>
            </div>

            <!-- Stat cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <?php
                $cards = [
                    ['Usuários',         $cnt_users,  'users',            'bg-blue-500'],
                    ['Ministérios',      $cnt_min,    'church',           'bg-emerald-500'],
                    ['Próximos Eventos', $cnt_events, 'calendar',         'bg-amber-500'],
                    ['PGMs',             $cnt_pgms,   'book-open',        'bg-violet-500'],
                ];
                foreach ($cards as [$label, $count, $icon, $color]):
                ?>
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-4 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0 <?= $color ?>">
                        <i data-lucide="<?= h($icon) ?>" class="w-6 h-6 text-white"></i>
                    </div>
                    <div>
                        <p class="text-2xl font-bold text-slate-800"><?= (int)$count ?></p>
                        <p class="text-xs text-slate-500"><?= h($label) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                <!-- Recent users -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <h2 class="font-semibold text-slate-700">Usuários Recentes</h2>
                        <a href="usuarios.php" class="text-xs text-blue-600 hover:underline">Ver todos</a>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <?php if (empty($recent_users)): ?>
                            <p class="px-5 py-4 text-sm text-slate-400">Nenhum usuário encontrado.</p>
                        <?php endif; ?>
                        <?php foreach ($recent_users as $u): ?>
                        <div class="flex items-center gap-3 px-5 py-3">
                            <div class="w-9 h-9 rounded-full bg-blue-100 flex items-center justify-center font-bold text-blue-700 text-sm flex-shrink-0">
                                <?= h(mb_strtoupper(mb_substr($u['nome_completo'], 0, 1))) ?>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800 truncate"><?= h($u['nome_completo']) ?></p>
                                <p class="text-xs text-slate-400 truncate">@<?= h($u['login']) ?></p>
                            </div>
                            <?php
                            $role_badge = match($u['role']) {
                                'admin_master' => ['bg-red-100 text-red-700',    'Admin'],
                                'lider'        => ['bg-amber-100 text-amber-700','Líder'],
                                default        => ['bg-slate-100 text-slate-600','Membro'],
                            };
                            ?>
                            <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full <?= $role_badge[0] ?>">
                                <?= $role_badge[1] ?>
                            </span>
                            <span class="text-xs text-slate-400 hidden sm:block"><?= format_date_only($u['created_at']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Upcoming events -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="flex items-center justify-between px-5 py-4 border-b border-slate-100">
                        <h2 class="font-semibold text-slate-700">Próximos Eventos</h2>
                        <a href="banners.php" class="text-xs text-blue-600 hover:underline">Ver todos</a>
                    </div>
                    <div class="divide-y divide-slate-50">
                        <?php if (empty($upcoming)): ?>
                            <p class="px-5 py-4 text-sm text-slate-400">Nenhum evento encontrado.</p>
                        <?php endif; ?>
                        <?php foreach ($upcoming as $ev): ?>
                        <div class="flex items-start gap-3 px-5 py-3">
                            <div class="w-9 h-9 rounded-lg bg-amber-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                                <i data-lucide="calendar" class="w-4 h-4 text-amber-600"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-slate-800 truncate"><?= h($ev['titulo']) ?></p>
                                <?php if (!empty($ev['data_evento'])): ?>
                                <p class="text-xs text-slate-400"><?= format_date_br($ev['data_evento']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($ev['local_evento'])): ?>
                                <p class="text-xs text-slate-500 truncate"><?= h($ev['local_evento']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

        </div>
    </main>

</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const drawerOpen    = document.getElementById('drawer-open');
    const drawerClose   = document.getElementById('drawer-close');
    const drawerOverlay = document.getElementById('drawer-overlay');
    const drawerBackdrop= document.getElementById('drawer-backdrop');
    drawerOpen?.addEventListener('click', () => drawerOverlay.classList.remove('hidden'));
    drawerClose?.addEventListener('click', () => drawerOverlay.classList.add('hidden'));
    drawerBackdrop?.addEventListener('click', () => drawerOverlay.classList.add('hidden'));
</script>
</body>
</html>
