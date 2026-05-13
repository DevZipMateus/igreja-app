<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

// Fetch backup files
$backups_dir  = __DIR__ . '/../backups';
$backup_files = [];
if (is_dir($backups_dir)) {
    $files = glob($backups_dir . '/backup_*.json');
    if ($files) {
        rsort($files);
        foreach ($files as $f) {
            $backup_files[] = [
                'filename' => basename($f),
                'size'     => filesize($f),
                'date'     => date('d/m/Y H:i:s', filemtime($f)),
            ];
        }
    }
}

// Login attempts
$login_attempts = [];
try {
    $login_attempts = db_query(
        'SELECT ip, login, sucesso, created_at FROM login_attempts ORDER BY created_at DESC LIMIT 20'
    );
} catch (Throwable $e) { /* table may not exist */ }

// Audit log
$audit_log = [];
try {
    $audit_log = db_query(
        'SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 20'
    );
} catch (Throwable $e) { /* table may not exist */ }

$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();

function fmt_bytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Backup e Segurança</title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="bg-slate-50 min-h-screen">

<div class="flex min-h-screen">

    <!-- ═══ SIDEBAR ═════════════════════════════════════════════════════════ -->
    <aside class="hidden md:flex md:flex-col w-64 min-h-screen flex-shrink-0" style="background-color:#1e3a8a;">
        <div class="px-6 py-5 border-b border-blue-800">
            <p class="text-white font-bold text-lg">Painel Admin</p>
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
            <a href="<?= h($file) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $active ? 'bg-blue-700 text-white' : 'text-blue-200 hover:bg-blue-800 hover:text-white' ?>">
                <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i><?= h($label) ?>
            </a>
            <?php endforeach; ?>
        </nav>
        <div class="px-3 py-4 border-t border-blue-800 space-y-0.5">
            <a href="../index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-blue-800 hover:text-white transition-colors"><i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home</a>
            <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-red-700 hover:text-white transition-colors"><i data-lucide="log-out" class="w-4 h-4"></i> Sair</a>
        </div>
    </aside>

    <!-- ═══ MOBILE TOP BAR ══════════════════════════════════════════════════ -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-40 flex items-center gap-3 px-4 h-14 bg-blue-900 shadow-md">
        <button id="drawer-open" class="text-white p-1"><i data-lucide="menu" class="w-6 h-6"></i></button>
        <span class="text-white font-semibold text-base">Backup e Segurança</span>
    </div>
    <div id="drawer-overlay" class="md:hidden fixed inset-0 z-50 hidden">
        <div class="absolute inset-0 bg-black/50" id="drawer-backdrop"></div>
        <aside class="absolute left-0 top-0 bottom-0 w-64 flex flex-col" style="background-color:#1e3a8a;">
            <div class="px-6 py-5 border-b border-blue-800 flex items-center justify-between">
                <div><p class="text-white font-bold text-lg">Painel Admin</p><p class="text-blue-300 text-sm"><?= h($user['nome']) ?></p></div>
                <button id="drawer-close" class="text-blue-300 hover:text-white"><i data-lucide="x" class="w-5 h-5"></i></button>
            </div>
            <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">
                <?php foreach ($nav as [$file, $icon, $label]): $active = $current_page === $file; ?>
                <a href="<?= h($file) ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors <?= $active ? 'bg-blue-700 text-white' : 'text-blue-200 hover:bg-blue-800 hover:text-white' ?>">
                    <i data-lucide="<?= h($icon) ?>" class="w-4 h-4 flex-shrink-0"></i><?= h($label) ?>
                </a>
                <?php endforeach; ?>
            </nav>
            <div class="px-3 py-4 border-t border-blue-800 space-y-0.5">
                <a href="../index.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-blue-800 hover:text-white transition-colors"><i data-lucide="arrow-left" class="w-4 h-4"></i> Ir para Home</a>
                <a href="../logout.php" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm text-blue-300 hover:bg-red-700 hover:text-white transition-colors"><i data-lucide="log-out" class="w-4 h-4"></i> Sair</a>
            </div>
        </aside>
    </div>

    <!-- ═══ MAIN ═════════════════════════════════════════════════════════════ -->
    <main class="flex-1 overflow-x-hidden pt-14 md:pt-0">
        <div class="px-3 sm:px-4 md:px-8 py-4 sm:py-6 max-w-5xl mx-auto space-y-8">

            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Backup e Segurança</h1>
                <p class="text-slate-500 text-sm mt-0.5">Gerencie backups e monitore a segurança do sistema</p>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

            <!-- ── CREATE BACKUP ─────────────────────────────────────────── -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h2 class="font-semibold text-slate-700">Criar Backup</h2>
                        <p class="text-sm text-slate-400 mt-0.5">Exporta todos os dados do banco em formato JSON</p>
                    </div>
                    <button id="backup-btn" onclick="createBackup()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors flex-shrink-0">
                        <i data-lucide="download-cloud" class="w-4 h-4"></i> Criar Backup Agora
                    </button>
                </div>
                <div id="backup-result" class="hidden mt-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-start gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5 text-emerald-600 flex-shrink-0 mt-0.5"></i>
                    <div>
                        <p class="text-sm font-medium text-emerald-700">Backup criado com sucesso!</p>
                        <a id="backup-download-link" href="#" class="text-xs text-emerald-600 hover:underline mt-0.5 inline-block" target="_blank"></a>
                    </div>
                </div>
            </div>

            <!-- ── BACKUP FILES LIST ─────────────────────────────────────── -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-700">Backups Existentes</h2>
                </div>
                <?php if (empty($backup_files)): ?>
                <p class="px-6 py-4 text-sm text-slate-400">Nenhum backup encontrado.</p>
                <?php else: ?>
                <div class="divide-y divide-slate-50">
                    <?php foreach ($backup_files as $bf): ?>
                    <div class="flex items-center gap-4 px-6 py-3">
                        <i data-lucide="file-json" class="w-5 h-5 text-blue-400 flex-shrink-0"></i>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-slate-700 truncate"><?= h($bf['filename']) ?></p>
                            <p class="text-xs text-slate-400"><?= h($bf['date']) ?> &bull; <?= h(fmt_bytes($bf['size'])) ?></p>
                        </div>
                        <a href="../backups/<?= urlencode($bf['filename']) ?>"
                           download
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                            <i data-lucide="download" class="w-3.5 h-3.5"></i> Baixar
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── LOGIN ATTEMPTS ───────────────────────────────────────── -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-700">Tentativas de Login Recentes</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Últimas 20 tentativas registradas</p>
                </div>
                <?php if (empty($login_attempts)): ?>
                <p class="px-6 py-4 text-sm text-slate-400">Nenhuma tentativa de login registrada.</p>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">IP</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Login</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase hidden md:table-cell">Data/Hora</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                        <?php foreach ($login_attempts as $la): ?>
                        <tr class="hover:bg-slate-50">
                            <td class="px-3 py-2.5 sm:px-4 text-slate-600 font-mono text-xs"><?= h($la['ip']) ?></td>
                            <td class="px-3 py-2.5 sm:px-4 text-slate-700 text-xs"><?= h($la['login']) ?></td>
                            <td class="px-3 py-2.5 sm:px-4">
                                <?php if ($la['sucesso']): ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                                        <i data-lucide="check" class="w-3 h-3"></i> Sucesso
                                    </span>
                                <?php else: ?>
                                    <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
                                        <i data-lucide="x" class="w-3 h-3"></i> Falha
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 text-xs text-slate-400 hidden md:table-cell"><?= h(format_date_br($la['created_at'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <!-- ── AUDIT LOG ────────────────────────────────────────────── -->
            <?php if (!empty($audit_log)): ?>
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-semibold text-slate-700">Log de Auditoria</h2>
                    <p class="text-xs text-slate-400 mt-0.5">Últimas 20 ações registradas</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <?php foreach (array_keys($audit_log[0]) as $col): ?>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase truncate max-w-[120px]"><?= h($col) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                        <?php foreach ($audit_log as $row): ?>
                        <tr class="hover:bg-slate-50">
                            <?php foreach ($row as $val): ?>
                            <td class="px-3 py-2 sm:px-4 sm:py-2.5 text-slate-600 text-xs max-w-[200px] truncate"><?= h((string)$val) ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
                <h2 class="font-semibold text-slate-700 mb-1">Log de Auditoria</h2>
                <p class="text-sm text-slate-400">Nenhum registro de auditoria disponível.</p>
            </div>
            <?php endif; ?>

        </div>
    </main>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const CSRF = '<?= h($csrf) ?>';

    document.getElementById('drawer-open')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.remove('hidden'));
    document.getElementById('drawer-close')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.add('hidden'));
    document.getElementById('drawer-backdrop')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.add('hidden'));

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }

    async function createBackup() {
        const btn = document.getElementById('backup-btn');
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Criando...';
        try {
            const r = await fetch('../api/backup.php', {
                method:'POST',
                headers:{'X-CSRF-TOKEN':CSRF}
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao criar backup.');
            const resultEl = document.getElementById('backup-result');
            const linkEl   = document.getElementById('backup-download-link');
            linkEl.href    = `../backups/${encodeURIComponent(data.filename)}`;
            linkEl.textContent = `Baixar: ${data.filename}`;
            linkEl.download = data.filename;
            resultEl.classList.remove('hidden');
            showToast('Backup criado com sucesso!');
            // Reload to show in list after a moment
            setTimeout(() => location.reload(), 2500);
        } catch(e) {
            showToast(e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><polyline points="8 17 12 21 16 17"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.88 18.09A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.29"/></svg> Criar Backup Agora';
            lucide.createIcons();
        }
    }
</script>
</body>
</html>
