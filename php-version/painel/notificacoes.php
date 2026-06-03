<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$csrf         = csrf_token();
$page_title   = 'Notificações — Painel Admin';
$page_label   = 'Notificações';
$current_page = basename($_SERVER['PHP_SELF']);

$ministerios = db_query('SELECT id, nome FROM ministerios WHERE ativo = 1 ORDER BY nome ASC');

// Últimas notificações agendadas/enviadas
$historico = db_query(
    'SELECT * FROM push_scheduled_notifications ORDER BY created_at DESC LIMIT 30'
);

// Total de subscribers
$total_subs = db_row('SELECT COUNT(*) AS c FROM push_subscriptions')['c'] ?? 0;

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-4xl mx-auto">

    <div class="mb-7">
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Push</div>
        <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Notificações</h1>
        <p class="text-sm mt-1" style="color: var(--app-muted);">
            <span class="font-semibold" style="color: var(--app-text);"><?= $total_subs ?></span>
            dispositivo(s) inscrito(s) para receber notificações
        </p>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <!-- ── Formulário de aviso ───────────────────────────────────────────── -->
    <div class="admin-card p-6 mb-8">
        <h2 class="font-bold text-base mb-5" style="color: var(--app-text);">Enviar aviso</h2>

        <div class="space-y-4">
            <div>
                <label class="admin-label">Título <span class="text-red-500">*</span></label>
                <input id="n-titulo" type="text" maxlength="80" placeholder="Ex: Culto especial domingo!"
                       class="admin-input">
            </div>
            <div>
                <label class="admin-label">Mensagem <span class="text-red-500">*</span></label>
                <textarea id="n-mensagem" rows="2" maxlength="200" placeholder="Ex: Não perca! Domingo às 19h no templo."
                          class="admin-input resize-none"></textarea>
            </div>
            <div>
                <label class="admin-label">Enviar para</label>
                <select id="n-ministerio" class="admin-input">
                    <option value="">Todos os membros</option>
                    <?php foreach ($ministerios as $m): ?>
                    <option value="<?= (int)$m['id'] ?>"><?= h($m['nome']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Quando enviar -->
            <div>
                <label class="admin-label">Quando enviar</label>
                <div class="flex gap-3 mt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-sm" style="color: var(--app-text);">
                        <input type="radio" name="quando" value="now" checked
                               class="accent-[var(--app-primary)]" onchange="toggleAgendamento()">
                        Agora
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer text-sm" style="color: var(--app-text);">
                        <input type="radio" name="quando" value="agendar"
                               class="accent-[var(--app-primary)]" onchange="toggleAgendamento()">
                        Agendar para uma data
                    </label>
                </div>
                <div id="agendamento-wrap" class="hidden mt-3">
                    <input id="n-data" type="datetime-local" class="admin-input">
                </div>
            </div>

            <div id="notif-error" class="hidden text-sm px-3 py-2 rounded-lg"
                 style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>

            <div class="flex justify-end pt-2">
                <button id="send-btn" onclick="enviarAviso()"
                        class="btn-primary">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span id="send-label">Enviar notificação</span>
                </button>
            </div>
        </div>
    </div>

    <!-- ── Histórico ─────────────────────────────────────────────────────── -->
    <div class="admin-card overflow-hidden">
        <div class="px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 class="font-bold text-base" style="color: var(--app-text);">Histórico de notificações</h2>
        </div>
        <?php if (empty($historico)): ?>
        <p class="px-6 py-8 text-sm text-center" style="color: var(--app-muted);">Nenhuma notificação enviada ainda.</p>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-wider" style="color: var(--app-muted);">Título</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-wider hidden sm:table-cell" style="color: var(--app-muted);">Agendado para</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-wider" style="color: var(--app-muted);">Status</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($historico as $i => $n): ?>
                <tr style="<?= $i > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>">
                    <td class="px-4 py-3">
                        <p class="font-medium truncate max-w-[200px]" style="color: var(--app-text);"><?= h($n['title']) ?></p>
                        <p class="text-xs truncate max-w-[200px]" style="color: var(--app-muted);"><?= h($n['body']) ?></p>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell text-xs" style="color: var(--app-muted);">
                        <?= format_date_br($n['send_at']) ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($n['sent']): ?>
                        <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full bg-green-100 text-green-700">
                            <i data-lucide="check" class="w-3 h-3"></i> Enviada
                        </span>
                        <?php elseif (strtotime($n['send_at']) > time()): ?>
                        <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full bg-yellow-100 text-yellow-700">
                            <i data-lucide="clock" class="w-3 h-3"></i> Agendada
                        </span>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full bg-slate-100 text-slate-600">
                            Pendente
                        </span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<script>
    const CSRF = '<?= h($csrf) ?>';

    function showToast(msg, type = 'success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 4000);
    }

    function toggleAgendamento() {
        const val  = document.querySelector('input[name="quando"]:checked').value;
        const wrap = document.getElementById('agendamento-wrap');
        wrap.classList.toggle('hidden', val !== 'agendar');
        document.getElementById('send-label').textContent =
            val === 'agendar' ? 'Agendar notificação' : 'Enviar notificação';
    }

    async function enviarAviso() {
        const btn    = document.getElementById('send-btn');
        const errEl  = document.getElementById('notif-error');
        const titulo = document.getElementById('n-titulo').value.trim();
        const msg    = document.getElementById('n-mensagem').value.trim();
        const minId  = document.getElementById('n-ministerio').value;
        const quando = document.querySelector('input[name="quando"]:checked').value;
        const data   = document.getElementById('n-data').value;

        errEl.classList.add('hidden');

        if (!titulo) { errEl.textContent = 'Título obrigatório.'; errEl.classList.remove('hidden'); return; }
        if (!msg)    { errEl.textContent = 'Mensagem obrigatória.'; errEl.classList.remove('hidden'); return; }
        if (quando === 'agendar' && !data) {
            errEl.textContent = 'Escolha a data para o agendamento.';
            errEl.classList.remove('hidden');
            return;
        }

        btn.disabled = true;

        try {
            if (quando === 'now') {
                // Envia agora via push-notify
                const res  = await fetch('../api/push-notify.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                    body: JSON.stringify({
                        ministerio_id: minId ? parseInt(minId) : null,
                        title: titulo,
                        body:  msg,
                        url:   '/index.php',
                    }),
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.error || 'Erro ao enviar.');
                showToast(`Notificação enviada para ${json.sent} dispositivo(s)!`);
            } else {
                // Agenda via push-schedule
                const res  = await fetch('../api/push-schedule.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                    body: JSON.stringify({
                        banner_id:    null,
                        titulo,
                        local_evento: '',
                        data_evento:  data.replace('T', ' '),
                        timings:      ['now'],
                        custom_send_at: data.replace('T', ' '),
                        custom_body:  msg,
                    }),
                });
                const json = await res.json();
                if (!res.ok) throw new Error(json.error || 'Erro ao agendar.');
                showToast('Notificação agendada com sucesso!');
                setTimeout(() => location.reload(), 1200);
            }
        } catch (e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
