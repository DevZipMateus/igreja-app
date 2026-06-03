<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_is_master  = is_master_admin($user);
$_tab_units  = $_is_master ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
$_tab_filter = $_is_master ? (int)($_SESSION['admin_unidade_filter'] ?? 0) : 0;
$_fuid       = $_tab_filter > 0 ? $_tab_filter : null; // null = todas as unidades

if ($_fuid !== null) {
    $cnt_users   = db_row('SELECT COUNT(*) AS c FROM users WHERE unidade_id = ?', [$_fuid])['c'] ?? 0;
    $cnt_min     = db_row('SELECT COUNT(*) AS c FROM ministerios WHERE unidade_id = ?', [$_fuid])['c'] ?? 0;
    $cnt_events  = db_row('SELECT COUNT(*) AS c FROM banners WHERE ativo = 1 AND unidade_id = ? AND (data_evento IS NULL OR data_evento >= NOW())', [$_fuid])['c'] ?? 0;
    $cnt_pgms    = db_row('SELECT COUNT(*) AS c FROM pgms WHERE unidade_id = ?', [$_fuid])['c'] ?? 0;
} else {
    $cnt_users   = db_row('SELECT COUNT(*) AS c FROM users')['c'] ?? 0;
    $cnt_min     = db_row('SELECT COUNT(*) AS c FROM ministerios')['c'] ?? 0;
    $cnt_events  = db_row('SELECT COUNT(*) AS c FROM banners WHERE ativo = 1 AND (data_evento IS NULL OR data_evento >= NOW())')['c'] ?? 0;
    $cnt_pgms    = db_row('SELECT COUNT(*) AS c FROM pgms')['c'] ?? 0;
}
$cnt_app_users   = db_row('SELECT COUNT(DISTINCT user_id) AS c FROM push_subscriptions')['c'] ?? 0;
$cnt_app_devices = db_row('SELECT COUNT(*) AS c FROM push_subscriptions')['c'] ?? 0;

$is_superadmin = $user['login'] === 'HztDavi';
if ($_fuid !== null) {
    $recent_users = db_query("SELECT id, nome_completo, login, role, created_at FROM users WHERE unidade_id = ? ORDER BY created_at DESC LIMIT 5", [$_fuid]);
} elseif ($is_superadmin) {
    $recent_users = db_query('SELECT id, nome_completo, login, role, created_at FROM users ORDER BY created_at DESC LIMIT 5');
} else {
    $recent_users = db_query("SELECT id, nome_completo, login, role, created_at FROM users WHERE login != 'HztDavi' ORDER BY created_at DESC LIMIT 5");
}

if ($_fuid !== null) {
    $upcoming = db_query('SELECT titulo, data_evento, local_evento FROM banners WHERE ativo = 1 AND unidade_id = ? ORDER BY data_evento ASC LIMIT 5', [$_fuid]);
} else {
    $upcoming = db_query('SELECT titulo, data_evento, local_evento FROM banners WHERE ativo = 1 ORDER BY data_evento ASC LIMIT 5');
}

$page_title   = 'Dashboard — Painel Admin';
$page_label   = 'Dashboard';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-10 max-w-6xl mx-auto">

    <!-- Heading -->
    <div class="mb-6">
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

    <?php if ($_is_master && count($_tab_units) > 1): ?>
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="?admin_unit=0" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition-colors"
           style="<?= $_tab_filter === 0 ? 'background-color:var(--app-primary);color:var(--app-primary-text);' : 'background-color:var(--app-border);color:var(--app-muted);' ?>">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i> Todas
        </a>
        <?php foreach ($_tab_units as $_au): ?>
        <a href="?admin_unit=<?= (int)$_au['id'] ?>" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition-colors"
           style="<?= $_tab_filter === (int)$_au['id'] ? 'background-color:var(--app-primary);color:var(--app-primary-text);' : 'background-color:var(--app-border);color:var(--app-muted);' ?>">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> <?= h($_au['nome']) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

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

    <!-- App install metrics -->
    <?php
    $app_pct = $cnt_users > 0 ? round(($cnt_app_users / $cnt_users) * 100) : 0;
    ?>
    <div class="admin-card p-5 mb-8">
        <div class="flex items-center gap-3 mb-4">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0"
                 style="background-color: #0F766E; color: #FFFFFF;">
                <i data-lucide="smartphone" class="w-5 h-5"></i>
            </div>
            <div>
                <p class="font-display text-base font-semibold" style="color: var(--app-text);">App Instalado</p>
                <p class="text-xs" style="color: var(--app-muted);">Membros com notificações ativas</p>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 mb-4">
            <div>
                <p class="font-display text-3xl font-medium" style="color: var(--app-text);"><?= $cnt_app_users ?></p>
                <p class="text-[11px] mt-1 tracking-wide" style="color: var(--app-muted);">Membros com app</p>
            </div>
            <div>
                <p class="font-display text-3xl font-medium" style="color: var(--app-text);"><?= $cnt_app_devices ?></p>
                <p class="text-[11px] mt-1 tracking-wide" style="color: var(--app-muted);">Dispositivos</p>
            </div>
            <div class="col-span-2 sm:col-span-1 flex flex-col justify-center">
                <div class="flex justify-between text-xs mb-1.5" style="color: var(--app-muted);">
                    <span><?= $cnt_app_users ?> de <?= $cnt_users ?> membros</span>
                    <span class="font-semibold" style="color: var(--app-text);"><?= $app_pct ?>%</span>
                </div>
                <div class="w-full h-2 rounded-full" style="background-color: var(--app-border);">
                    <div class="h-2 rounded-full transition-all" style="width: <?= $app_pct ?>%; background-color: #0F766E;"></div>
                </div>
            </div>
        </div>
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 pt-1">
            <div>
                <p class="text-xs font-semibold" style="color: var(--app-text);">Link de instalação</p>
                <p class="text-xs mt-0.5" style="color: var(--app-muted);">Envie para membros instalarem o app no celular</p>
            </div>
            <button onclick="copyInstallLink(this)"
                    class="flex items-center gap-2 px-4 py-2.5 rounded-xl text-sm font-semibold flex-shrink-0 transition-colors"
                    style="background: color-mix(in srgb, #0F766E 12%, transparent); color: #0F766E;">
                <i data-lucide="link" class="w-4 h-4"></i>
                <span>Copiar link</span>
            </button>
        </div>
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
                    $role_badge = ($u['login'] === 'HztDavi')
                        ? ['#1E3A8A', '#FFFFFF', 'Adm Master']
                        : match($u['role']) {
                        'admin_master' => ['#FCE8E8', '#B23A3A', 'Adm'],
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

<script>
function copyInstallLink(btn) {
    const url = '<?= (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] ?>/instalar.php';
    navigator.clipboard.writeText(url).then(function() {
        const span = btn.querySelector('span');
        const icon = btn.querySelector('i');
        const orig = span.textContent;
        span.textContent = 'Copiado!';
        icon.setAttribute('data-lucide', 'check');
        lucide.createIcons();
        setTimeout(function() {
            span.textContent = orig;
            icon.setAttribute('data-lucide', 'link');
            lucide.createIcons();
        }, 2000);
    });
}
</script>
<?php include __DIR__ . '/_admin_close.php'; ?>
