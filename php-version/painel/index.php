<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$cnt_users  = db_row('SELECT COUNT(*) AS c FROM users')['c'] ?? 0;
$cnt_min    = db_row('SELECT COUNT(*) AS c FROM ministerios')['c'] ?? 0;
$cnt_events = db_row('SELECT COUNT(*) AS c FROM banners WHERE ativo = 1 AND (data_evento IS NULL OR data_evento >= NOW())')['c'] ?? 0;
$cnt_pgms   = db_row('SELECT COUNT(*) AS c FROM pgms')['c'] ?? 0;

$recent_users = db_query('SELECT id, nome_completo, login, role, created_at FROM users ORDER BY created_at DESC LIMIT 5');
$upcoming     = db_query(
    'SELECT b.titulo, b.data_evento, b.local_evento, m.nome AS ministerio_nome
       FROM banners b
       LEFT JOIN (SELECT NULL AS id, NULL AS nome) m ON FALSE
      WHERE b.ativo = 1
      ORDER BY b.data_evento ASC LIMIT 5'
);

$page_title   = 'Dashboard — Painel Admin';
$page_label   = 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-10 max-w-6xl mx-auto">

    <!-- Heading -->
    <div class="mb-7">
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">
            Dashboard
        </div>
        <h1 class="font-display text-3xl sm:text-[34px] font-medium mt-1" style="color: var(--app-text);">
            Olá, <?= h($user['nome']) ?>
        </h1>
        <p class="text-sm mt-1.5" style="color: var(--app-muted);">
            Aqui está um resumo da sua aplicação.
        </p>
    </div>

    <!-- Stat cards -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-8">
        <?php
        $cards = [
            ['Usuários',         $cnt_users,  'users',     'var(--app-primary)', 'var(--app-primary-text)'],
            ['Ministérios',      $cnt_min,    'church',    'var(--app-accent)',  '#1A1A1A'],
            ['Próximos Eventos', $cnt_events, 'calendar',  '#2F7D5B',            '#FFFFFF'],
            ['PGMs',             $cnt_pgms,   'book-open', '#7C5DC9',            '#FFFFFF'],
        ];
        foreach ($cards as [$label, $count, $icon, $bg, $fg]):
        ?>
        <div class="admin-card p-4 flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background-color: <?= $bg ?>; color: <?= $fg ?>;">
                <i data-lucide="<?= h($icon) ?>" class="w-6 h-6"></i>
            </div>
            <div>
                <p class="font-display text-3xl font-medium leading-none" style="color: var(--app-text);"><?= (int)$count ?></p>
                <p class="text-[11px] mt-1.5 tracking-wide" style="color: var(--app-muted);"><?= h($label) ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- Recent users -->
        <div class="admin-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--app-border);">
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Usuários recentes</h2>
                <a href="usuarios.php" class="text-xs font-semibold hover:underline" style="color: var(--app-primary);">Ver todos →</a>
            </div>
            <?php if (empty($recent_users)): ?>
                <p class="px-5 py-6 text-sm text-center" style="color: var(--app-muted);">Nenhum usuário encontrado.</p>
            <?php else: ?>
            <div>
                <?php foreach ($recent_users as $idx => $u): ?>
                <div class="flex items-center gap-3 px-5 py-3 <?= $idx > 0 ? 'border-t' : '' ?>" style="border-color: var(--app-border);">
                    <?php if (!empty($u['foto_url'])): ?>
                        <img src="<?= h($u['foto_url']) ?>" alt="" class="w-9 h-9 rounded-full object-cover flex-shrink-0">
                    <?php else: ?>
                        <div class="w-9 h-9 rounded-full flex items-center justify-center font-semibold text-sm flex-shrink-0"
                             style="background: color-mix(in srgb, var(--app-primary) 90%, transparent); color: var(--app-primary-text);">
                            <?= h(mb_strtoupper(mb_substr($u['nome_completo'], 0, 1))) ?>
                        </div>
                    <?php endif; ?>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold truncate" style="color: var(--app-text);"><?= h($u['nome_completo']) ?></p>
                        <p class="text-xs truncate" style="color: var(--app-muted);">@<?= h($u['login']) ?></p>
                    </div>
                    <?php
                    $role_badge = match($u['role']) {
                        'admin_master' => ['#FCE8E8', '#B23A3A', 'Admin'],
                        'lider'        => ['color-mix(in srgb, var(--app-accent) 30%, transparent)', '#7A5615', 'Líder'],
                        default        => ['color-mix(in srgb, var(--app-primary) 12%, transparent)', 'var(--app-primary)', 'Membro'],
                    };
                    ?>
                    <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                          style="background-color: <?= $role_badge[0] ?>; color: <?= $role_badge[1] ?>;">
                        <?= $role_badge[2] ?>
                    </span>
                    <span class="text-xs hidden sm:block" style="color: var(--app-muted);"><?= format_date_only($u['created_at']) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Upcoming events -->
        <div class="admin-card overflow-hidden">
            <div class="flex items-center justify-between px-5 py-4 border-b" style="border-color: var(--app-border);">
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Próximos eventos</h2>
                <a href="banners.php" class="text-xs font-semibold hover:underline" style="color: var(--app-primary);">Ver todos →</a>
            </div>
            <?php if (empty($upcoming)): ?>
                <p class="px-5 py-6 text-sm text-center" style="color: var(--app-muted);">Nenhum evento encontrado.</p>
            <?php else: ?>
            <div>
                <?php foreach ($upcoming as $idx => $ev): ?>
                <div class="flex items-start gap-3 px-5 py-3.5 <?= $idx > 0 ? 'border-t' : '' ?>" style="border-color: var(--app-border);">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5"
                         style="background-color: color-mix(in srgb, var(--app-accent) 28%, transparent); color: #7A5615;">
                        <i data-lucide="calendar" class="w-4 h-4"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold truncate" style="color: var(--app-text);"><?= h($ev['titulo']) ?></p>
                        <?php if (!empty($ev['data_evento'])): ?>
                        <p class="text-xs mt-0.5" style="color: var(--app-muted);"><?= format_date_br($ev['data_evento']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($ev['local_evento'])): ?>
                        <p class="text-xs truncate mt-0.5" style="color: var(--app-muted);"><?= h($ev['local_evento']) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<?php include __DIR__ . '/_admin_close.php'; ?>
