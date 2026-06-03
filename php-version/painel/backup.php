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

$login_attempts = [];
try {
    $login_attempts = db_query('SELECT ip, login, sucesso, created_at FROM login_attempts ORDER BY created_at DESC LIMIT 20');
} catch (Throwable $e) { /* table may not exist */ }

$audit_log = [];
try {
    $audit_log = db_query('SELECT * FROM audit_log ORDER BY created_at DESC LIMIT 20');
} catch (Throwable $e) { /* table may not exist */ }

$csrf         = csrf_token();
$page_title   = 'Backup e Segurança — Painel Admin';
$page_label   = 'Backup e Segurança';
$current_page = basename($_SERVER['PHP_SELF']);

function fmt_bytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-5xl mx-auto space-y-6">

    <div>
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Sistema</div>
        <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Backup e segurança</h1>
        <p class="text-sm mt-1" style="color: var(--app-muted);">Gerencie backups e monitore o acesso ao sistema.</p>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <!-- Create backup -->
    <div class="admin-card p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Criar backup</h2>
                <p class="text-sm mt-0.5" style="color: var(--app-muted);">Exporta todos os dados do banco em formato JSON.</p>
            </div>
            <button id="backup-btn" onclick="createBackup()" class="btn-primary flex-shrink-0">
                <i data-lucide="download-cloud" class="w-4 h-4"></i> Criar backup agora
            </button>
        </div>
        <div id="backup-result" class="hidden mt-4 p-3 rounded-xl flex items-start gap-3"
             style="background-color: color-mix(in srgb, #10B981 12%, transparent); border: 1px solid color-mix(in srgb, #10B981 30%, transparent);">
            <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5" style="color: #047857;"></i>
            <div>
                <p class="text-sm font-semibold" style="color: #065F46;">Backup criado com sucesso!</p>
                <a id="backup-download-link" href="#" class="text-xs hover:underline mt-0.5 inline-block" style="color: #047857;" target="_blank"></a>
            </div>
        </div>
    </div>

    <!-- Backup files -->
    <div class="admin-card overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Backups existentes</h2>
        </div>
        <?php if (empty($backup_files)): ?>
        <p class="px-6 py-6 text-sm text-center" style="color: var(--app-muted);">Nenhum backup encontrado.</p>
        <?php else: ?>
        <div>
            <?php foreach ($backup_files as $idx => $bf): ?>
            <div class="flex items-center gap-4 px-6 py-3 <?= $idx > 0 ? 'border-t' : '' ?>" style="border-color: var(--app-border);">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center flex-shrink-0"
                     style="background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); color: var(--app-primary);">
                    <i data-lucide="file-json" class="w-5 h-5"></i>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold truncate" style="color: var(--app-text);"><?= h($bf['filename']) ?></p>
                    <p class="text-xs mt-0.5" style="color: var(--app-muted);"><?= h($bf['date']) ?> · <?= h(fmt_bytes($bf['size'])) ?></p>
                </div>
                <a href="../backups/<?= urlencode($bf['filename']) ?>" download class="btn-ghost">
                    <i data-lucide="download" class="w-3.5 h-3.5"></i> Baixar
                </a>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Login attempts -->
    <div class="admin-card overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Tentativas de login recentes</h2>
            <p class="text-xs mt-0.5" style="color: var(--app-muted);">Últimas 20 tentativas registradas.</p>
        </div>
        <?php if (empty($login_attempts)): ?>
        <p class="px-6 py-6 text-sm text-center" style="color: var(--app-muted);">Nenhuma tentativa registrada.</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">IP</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Login</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Status</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden md:table-cell" style="color: var(--app-muted);">Data/Hora</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($login_attempts as $idx => $la): ?>
                <tr style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>">
                    <td class="px-4 py-3 font-mono text-xs" style="color: var(--app-text);"><?= h($la['ip']) ?></td>
                    <td class="px-4 py-3 text-xs" style="color: var(--app-text);"><?= h($la['login']) ?></td>
                    <td class="px-4 py-3">
                        <?php if ($la['sucesso']): ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full"
                                  style="background-color: color-mix(in srgb, #10B981 22%, transparent); color: #065F46;">
                                <i data-lucide="check" class="w-3 h-3"></i> Sucesso
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-red-100 text-red-700">
                                <i data-lucide="x" class="w-3 h-3"></i> Falha
                            </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-xs hidden md:table-cell" style="color: var(--app-muted);"><?= h(format_date_br($la['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>

    <!-- Audit log -->
    <?php if (!empty($audit_log)): ?>
    <div class="admin-card overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Log de auditoria</h2>
            <p class="text-xs mt-0.5" style="color: var(--app-muted);">Últimas 20 ações registradas.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <?php foreach (array_keys($audit_log[0]) as $col): ?>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] truncate max-w-[140px]" style="color: var(--app-muted);"><?= h($col) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($audit_log as $idx => $row): ?>
                <tr style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>">
                    <?php foreach ($row as $val): ?>
                    <td class="px-4 py-2.5 text-xs max-w-[220px] truncate" style="color: var(--app-text);"><?= h((string)$val) ?></td>
                    <?php endforeach; ?>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else: ?>
    <div class="admin-card p-6">
        <h2 class="font-display text-lg font-medium mb-1" style="color: var(--app-text);">Log de auditoria</h2>
        <p class="text-sm" style="color: var(--app-muted);">Nenhum registro de auditoria disponível.</p>
    </div>
    <?php endif; ?>

</div>

<script>
    const CSRF = '<?= h($csrf) ?>';

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }

    async function createBackup() {
        const btn = document.getElementById('backup-btn');
        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Criando...';
        try {
            const r = await fetch('../api/backup.php', {method:'POST',headers:{'X-CSRF-TOKEN':CSRF}});
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao criar backup.');
            const resultEl = document.getElementById('backup-result');
            const linkEl   = document.getElementById('backup-download-link');
            linkEl.href    = `../backups/${encodeURIComponent(data.filename)}`;
            linkEl.textContent = `Baixar: ${data.filename}`;
            linkEl.download = data.filename;
            resultEl.classList.remove('hidden');
            showToast('Backup criado com sucesso!');
            setTimeout(() => location.reload(), 2500);
        } catch(e) {
            showToast(e.message, 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = original;
            lucide.createIcons();
        }
    }
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
