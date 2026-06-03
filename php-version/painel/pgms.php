<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_uid = get_admin_unidade_id($user);
$pgms = $_uid === null
    ? db_query('SELECT p.*, u.nome_completo AS lider_usuario_nome, u.login AS lider_usuario_login FROM pgms p LEFT JOIN users u ON p.lider_user_id = u.id ORDER BY p.nome_grupo ASC')
    : db_query('SELECT p.*, u.nome_completo AS lider_usuario_nome, u.login AS lider_usuario_login FROM pgms p LEFT JOIN users u ON p.lider_user_id = u.id WHERE p.unidade_id = ? ORDER BY p.nome_grupo ASC', [$_uid]);
$dias_semana = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
$usuarios    = $_uid === null
    ? db_query("SELECT id, nome_completo, login, role FROM users WHERE role != 'admin_master' ORDER BY nome_completo")
    : db_query("SELECT id, nome_completo, login, role FROM users WHERE role != 'admin_master' AND unidade_id = ? ORDER BY nome_completo", [$_uid]);

$csrf         = csrf_token();
$page_title   = 'PGMs — Painel Admin';
$page_label   = 'PGMs';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-5xl mx-auto">

    <div class="flex flex-wrap items-end justify-between gap-3 mb-7">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Comunidade</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">PGMs</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);">Pequenos Grupos de Missão — <?= count($pgms) ?> cadastrado(s)</p>
        </div>
        <button onclick="openModal()" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i> Novo PGM
        </button>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Grupo</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden sm:table-cell" style="color: var(--app-muted);">Líder / Usuário</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden md:table-cell" style="color: var(--app-muted);">Dia / Horário</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Status</th>
                        <th class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pgms as $idx => $p): ?>
                <tr class="transition-colors hover:bg-black/[0.015]" style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>">
                    <td class="px-4 py-3">
                        <p class="font-semibold" style="color: var(--app-text);"><?= h($p['nome_grupo']) ?></p>
                        <?php if (!empty($p['endereco'])): ?>
                        <p class="text-xs truncate max-w-[200px] mt-0.5" style="color: var(--app-muted);"><?= h($p['endereco']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm hidden sm:table-cell" style="color: var(--app-muted);">
                        <p><?= h($p['lider_pgm'] ?? '—') ?></p>
                        <?php if (!empty($p['lider_usuario_login'])): ?>
                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-1.5 py-0.5 rounded mt-0.5"
                              style="background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); color: var(--app-primary);">
                            <i data-lucide="user-check" class="w-3 h-3"></i>
                            <?= h($p['lider_usuario_login']) ?>
                        </span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-sm hidden md:table-cell" style="color: var(--app-muted);">
                        <?= h($p['dia_semana'] ?? '') ?>
                        <?php if (!empty($p['horario'])): ?>às <?= h(substr($p['horario'],0,5)) ?><?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($p['ativo']): ?>
                            <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                                  style="background-color: color-mix(in srgb, #10B981 22%, transparent); color: #065F46;">Ativo</span>
                        <?php else: ?>
                            <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                                  style="background-color: color-mix(in srgb, var(--app-muted) 20%, transparent); color: var(--app-muted);">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-1">
                            <button onclick="editPgm(<?= (int)$p['id'] ?>)" class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-black/5" style="color: var(--app-muted);">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deletePgm(<?= (int)$p['id'] ?>, '<?= h(addslashes($p['nome_grupo'])) ?>')" class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-red-50 hover:text-red-600" style="color: var(--app-muted);">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($pgms)): ?>
                <tr><td colspan="5" class="px-4 py-10 text-center text-sm" style="color: var(--app-muted);">Nenhum PGM cadastrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal -->
<div id="pgm-modal" class="hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4"
         style="background-color: var(--app-card); color: var(--app-text);">
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 id="modal-title" class="font-display text-xl font-medium">Novo PGM</h2>
            <button onclick="closeModal()" class="p-1 hover:opacity-70" style="color: var(--app-muted);">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="admin-label">Nome do grupo *</label>
                    <input id="f-nome" type="text" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Nome do Líder (exibição)</label>
                    <input id="f-lider" type="text" class="admin-input" placeholder="Ex: João Silva">
                </div>
                <div>
                    <label class="admin-label">Telefone do Líder</label>
                    <input id="f-telefone" type="tel" maxlength="20" class="admin-input" placeholder="(11) 99999-9999">
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label">Usuário Líder (acesso ao app)</label>
                    <select id="f-lider-user" class="admin-input bg-white">
                        <option value="">— Sem vínculo com usuário —</option>
                        <?php foreach ($usuarios as $u): ?>
                        <option value="<?= (int)$u['id'] ?>">
                            <?= h($u['nome_completo']) ?> (<?= h($u['login']) ?>)
                            <?= $u['role'] === 'lider' ? ' ★' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs mt-1" style="color: var(--app-muted);">Ao vincular, o usuário ganha acesso ao painel de líder e pode editar os dados do PGM dele.</p>
                </div>
                <div>
                    <label class="admin-label">Dia da semana</label>
                    <select id="f-dia" class="admin-input bg-white">
                        <option value="">Selecione...</option>
                        <?php foreach ($dias_semana as $d): ?>
                        <option value="<?= h($d) ?>"><?= h($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="admin-label">Horário</label>
                    <input id="f-horario" type="time" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Endereço</label>
                    <input id="f-endereco" type="text" class="admin-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label">Link do Maps</label>
                    <input id="f-maps" type="url" placeholder="https://maps.google.com/..." class="admin-input">
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded" style="accent-color: var(--app-primary);" checked>
                    <label for="f-ativo" class="text-sm" style="color: var(--app-text);">Ativo (visível no app)</label>
                </div>
            </div>
            <div id="form-error" class="hidden text-sm px-3 py-2 rounded-lg"
                 style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t" style="border-color: var(--app-border);">
            <button onclick="closeModal()" class="btn-ghost">Cancelar</button>
            <button id="save-btn" onclick="savePgm()" class="btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar
            </button>
        </div>
    </div>
</div>

<!-- Delete confirm -->
<div id="delete-modal" class="hidden fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4">
    <div class="rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center" style="background-color: var(--app-card);">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-display text-xl font-medium mb-1" style="color: var(--app-text);">Excluir PGM</h3>
        <p class="text-sm mb-5" style="color: var(--app-muted);">Excluir <strong style="color: var(--app-text);" id="delete-name"></strong>?</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="btn-ghost flex-1 justify-center">Cancelar</button>
            <button onclick="confirmDelete()" class="btn-primary flex-1 justify-center" style="background-color: #DC2626;">Excluir</button>
        </div>
    </div>
</div>

<script>
    const CSRF = '<?= h($csrf) ?>';
    let deleteId = null;

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }

    function openModal() {
        document.getElementById('pgm-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = 'Novo PGM';
        document.getElementById('f-ativo').checked = true;
        document.getElementById('form-error').classList.add('hidden');
    }
    function closeModal() {
        document.getElementById('pgm-modal').classList.add('hidden');
        ['f-nome','f-lider','f-endereco','f-maps'].forEach(id => document.getElementById(id).value = '');
        document.getElementById('f-dia').value = '';
        document.getElementById('f-horario').value = '';
        document.getElementById('f-lider-user').value = '';
        document.getElementById('edit-id').value = '';
    }

    async function editPgm(id) {
        document.getElementById('modal-title').textContent = 'Editar PGM';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('pgm-modal').classList.remove('hidden');
        try {
            const r = await fetch(`../api/pgms.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const p = await r.json();
            document.getElementById('edit-id').value      = id;
            document.getElementById('f-nome').value       = p.nome_grupo      || '';
            document.getElementById('f-lider').value      = p.lider_pgm       || '';
            document.getElementById('f-telefone').value   = p.telefone_lider  || '';
            document.getElementById('f-endereco').value   = p.endereco        || '';
            document.getElementById('f-maps').value       = p.link_maps       || '';
            document.getElementById('f-dia').value        = p.dia_semana      || '';
            document.getElementById('f-horario').value    = p.horario         ? p.horario.substring(0,5) : '';
            document.getElementById('f-ativo').checked    = !!parseInt(p.ativo);
            document.getElementById('f-lider-user').value = p.lider_user_id   ? p.lider_user_id : '';
        } catch(e) { showToast('Erro ao carregar dados.','error'); }
    }

    async function savePgm() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('form-error');
        errEl.classList.add('hidden');
        const id = document.getElementById('edit-id').value;
        const liderUserId = document.getElementById('f-lider-user').value;
        const payload = {
            nome_grupo:     document.getElementById('f-nome').value.trim(),
            lider_pgm:      document.getElementById('f-lider').value.trim(),
            telefone_lider: document.getElementById('f-telefone').value.trim() || null,
            endereco:       document.getElementById('f-endereco').value.trim(),
            link_maps:      document.getElementById('f-maps').value.trim(),
            dia_semana:     document.getElementById('f-dia').value,
            horario:        document.getElementById('f-horario').value,
            ativo:          document.getElementById('f-ativo').checked ? 1 : 0,
            lider_user_id:  liderUserId ? parseInt(liderUserId) : null,
        };
        try {
            const method = id ? 'PUT' : 'POST';
            const url    = id ? `../api/pgms.php?id=${id}` : '../api/pgms.php';
            const r = await fetch(url, {method, headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF}, body:JSON.stringify(payload)});
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast(id ? 'PGM atualizado!' : 'PGM criado!');
            closeModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }

    function deletePgm(id, nome) {
        deleteId = id;
        document.getElementById('delete-name').textContent = nome;
        document.getElementById('delete-modal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('delete-modal').classList.add('hidden'); deleteId = null; }
    async function confirmDelete() {
        if (!deleteId) return;
        try {
            const r = await fetch(`../api/pgms.php?id=${deleteId}`, {method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF}});
            if (!r.ok) throw new Error('Erro ao excluir.');
            showToast('PGM excluído!');
            closeDeleteModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) { showToast(e.message,'error'); }
    }
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
