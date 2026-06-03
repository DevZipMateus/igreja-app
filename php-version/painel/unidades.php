<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
if ($user['login'] !== 'HztDavi') {
    header('Location: index.php');
    exit;
}
$tema = get_tema();

$unidades    = db_query('SELECT * FROM unidades ORDER BY id ASC');
$admins      = db_query("SELECT id, nome_completo, login FROM users WHERE role = 'admin_master' ORDER BY nome_completo");

$csrf         = csrf_token();
$page_title   = 'Unidades — Painel Admin';
$page_label   = 'Unidades';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-5xl mx-auto">

    <div class="flex flex-wrap items-end justify-between gap-3 mb-7">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Adm Master</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Unidades / Filiais</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);">Gerencie as unidades da igreja. Cada unidade tem seu próprio conteúdo e admin.</p>
        </div>
        <button onclick="openModal()" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i> Nova unidade
        </button>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] w-8" style="color: var(--app-muted);">ID</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Nome</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden sm:table-cell" style="color: var(--app-muted);">WhatsApp</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden md:table-cell" style="color: var(--app-muted);">Endereço</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Status</th>
                        <th class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($unidades as $idx => $u): ?>
                <tr class="transition-colors hover:bg-black/[0.015]" style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>" id="row-<?= (int)$u['id'] ?>">
                    <td class="px-4 py-3 text-xs font-mono" style="color: var(--app-muted);"><?= (int)$u['id'] ?></td>
                    <td class="px-4 py-3">
                        <p class="font-semibold" style="color: var(--app-text);"><?= h($u['nome']) ?></p>
                        <?php if ($u['id'] == 1): ?>
                        <span class="text-[10px] font-bold tracking-wide px-1.5 py-0.5 rounded"
                              style="background-color: #1E3A8A; color: #fff;">Principal</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell text-xs" style="color: var(--app-muted);"><?= h($u['whatsapp'] ?? '—') ?></td>
                    <td class="px-4 py-3 hidden md:table-cell text-xs max-w-[200px] truncate" style="color: var(--app-muted);"><?= h($u['endereco'] ?? '—') ?></td>
                    <td class="px-4 py-3">
                        <?php if ($u['ativa']): ?>
                        <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                              style="background-color: color-mix(in srgb, #10B981 22%, transparent); color: #065F46;">Ativa</span>
                        <?php else: ?>
                        <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                              style="background-color: color-mix(in srgb, var(--app-muted) 20%, transparent); color: var(--app-muted);">Inativa</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <button onclick="editUnidade(<?= (int)$u['id'] ?>)" class="btn-ghost !py-1 !px-2.5 text-xs">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Editar
                            </button>
                            <?php if ($u['id'] != 1): ?>
                            <button onclick="toggleUnidade(<?= (int)$u['id'] ?>, <?= $u['ativa'] ? 'false' : 'true' ?>)"
                                    class="btn-ghost !py-1 !px-2.5 text-xs">
                                <i data-lucide="<?= $u['ativa'] ? 'eye-off' : 'eye' ?>" class="w-3.5 h-3.5"></i>
                                <?= $u['ativa'] ? 'Desativar' : 'Ativar' ?>
                            </button>
                            <button onclick="deleteUnidade(<?= (int)$u['id'] ?>, '<?= h(addslashes($u['nome'])) ?>')"
                                    class="btn-danger !py-1 !px-2.5 text-xs">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Excluir
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Atribuição de admins por unidade -->
    <div class="admin-card p-6 mt-5">
        <h2 class="font-display text-lg font-medium mb-1" style="color: var(--app-text);">Admins por unidade</h2>
        <p class="text-xs mb-4" style="color: var(--app-muted);">Cada admin só vê e gerencia o conteúdo da sua unidade.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="border-bottom: 1px solid var(--app-border);">
                        <th class="pb-2 text-left text-[10px] font-bold uppercase tracking-wide" style="color: var(--app-muted);">Admin</th>
                        <th class="pb-2 text-left text-[10px] font-bold uppercase tracking-wide" style="color: var(--app-muted);">Login</th>
                        <th class="pb-2 text-left text-[10px] font-bold uppercase tracking-wide" style="color: var(--app-muted);">Unidade atual</th>
                        <th class="pb-2 text-left text-[10px] font-bold uppercase tracking-wide" style="color: var(--app-muted);">Alterar para</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($admins as $idx => $adm):
                    if ($adm['login'] === 'HztDavi') continue;
                    $adm_unit = db_row('SELECT u.id, u.nome FROM unidades u INNER JOIN users usr ON usr.unidade_id = u.id WHERE usr.id = ?', [$adm['id']]);
                ?>
                <tr style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>" class="py-2">
                    <td class="py-2.5 pr-4 font-medium" style="color: var(--app-text);"><?= h($adm['nome_completo']) ?></td>
                    <td class="py-2.5 pr-4 text-xs font-mono" style="color: var(--app-muted);"><?= h($adm['login']) ?></td>
                    <td class="py-2.5 pr-4 text-xs" style="color: var(--app-muted);"><?= h($adm_unit['nome'] ?? 'Sede Principal') ?></td>
                    <td class="py-2.5">
                        <div class="flex items-center gap-2">
                            <select id="unit-adm-<?= (int)$adm['id'] ?>" class="admin-input !py-1 !px-2 text-xs w-44">
                                <?php foreach ($unidades as $u): ?>
                                <option value="<?= (int)$u['id'] ?>" <?= ($adm_unit['id'] ?? 1) == $u['id'] ? 'selected' : '' ?>><?= h($u['nome']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button onclick="assignUnit(<?= (int)$adm['id'] ?>)" class="btn-primary !py-1 !px-3 text-xs">Salvar</button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal criar/editar unidade -->
<div id="modal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeModal()"></div>
    <div class="relative w-full max-w-md admin-card p-6 space-y-4 z-10">
        <h2 id="modal-title" class="font-display text-xl font-medium" style="color: var(--app-text);">Nova unidade</h2>

        <div id="save-error" class="hidden text-sm px-3 py-2 rounded-lg"
             style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C;"></div>

        <input type="hidden" id="f-id">
        <div>
            <label class="admin-label">Nome da unidade *</label>
            <input id="f-nome" type="text" placeholder="Ex: IBC Cariacica" class="admin-input">
        </div>
        <div>
            <label class="admin-label">WhatsApp</label>
            <input id="f-whatsapp" type="text" placeholder="55 27 99999-9999" class="admin-input">
        </div>
        <div>
            <label class="admin-label">Endereço</label>
            <input id="f-endereco" type="text" placeholder="Rua, número, bairro, cidade" class="admin-input">
        </div>

        <div class="flex gap-3 pt-2">
            <button onclick="closeModal()" class="btn-ghost flex-1 justify-center">Cancelar</button>
            <button id="save-btn" onclick="saveUnidade()" class="btn-primary flex-1 justify-center">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar
            </button>
        </div>
    </div>
</div>

<!-- Modal confirmar exclusão -->
<div id="delete-modal" class="hidden fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4">
    <div class="rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center" style="background-color: var(--app-card);">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-display text-xl font-medium mb-1" style="color: var(--app-text);">Excluir unidade</h3>
        <p class="text-sm mb-1" style="color: var(--app-muted);">Tem certeza que deseja excluir <strong id="delete-unit-name" style="color: var(--app-text);"></strong>?</p>
        <p class="text-xs mb-5" style="color: var(--app-muted);">Todo o conteúdo desta unidade (membros, ministérios, banners) será reatribuído à Sede Principal.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="btn-ghost flex-1 justify-center">Cancelar</button>
            <button onclick="confirmDelete()" class="btn-primary flex-1 justify-center" style="background-color:#DC2626;">Excluir</button>
        </div>
    </div>
</div>

<script>
const CSRF = '<?= h($csrf) ?>';
let deleteUnitId = null;
let editingId = null;

function openModal(id = null) {
    editingId = id;
    document.getElementById('modal-title').textContent = id ? 'Editar unidade' : 'Nova unidade';
    document.getElementById('f-id').value = id || '';
    if (!id) {
        document.getElementById('f-nome').value = '';
        document.getElementById('f-whatsapp').value = '';
        document.getElementById('f-endereco').value = '';
    }
    document.getElementById('save-error').classList.add('hidden');
    document.getElementById('modal').classList.remove('hidden');
    setTimeout(() => document.getElementById('f-nome').focus(), 50);
}

function closeModal() {
    document.getElementById('modal').classList.add('hidden');
    editingId = null;
}

function editUnidade(id) {
    const row = document.getElementById('row-' + id);
    const cells = row.querySelectorAll('td');
    document.getElementById('f-nome').value     = cells[1].querySelector('p').textContent.trim();
    document.getElementById('f-whatsapp').value = cells[2]?.textContent.trim() === '—' ? '' : (cells[2]?.textContent.trim() || '');
    document.getElementById('f-endereco').value = cells[3]?.textContent.trim() === '—' ? '' : (cells[3]?.textContent.trim() || '');
    openModal(id);
}

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
    t.classList.remove('hidden');
    setTimeout(() => t.classList.add('hidden'), 3500);
}

async function saveUnidade() {
    const btn = document.getElementById('save-btn');
    const errEl = document.getElementById('save-error');
    errEl.classList.add('hidden');
    btn.disabled = true;

    const payload = {
        nome:     document.getElementById('f-nome').value.trim(),
        whatsapp: document.getElementById('f-whatsapp').value.trim() || null,
        endereco: document.getElementById('f-endereco').value.trim() || null,
    };

    if (!payload.nome) {
        errEl.textContent = 'Nome é obrigatório.';
        errEl.classList.remove('hidden');
        btn.disabled = false;
        return;
    }

    try {
        const method = editingId ? 'PUT' : 'POST';
        const url    = editingId ? `../api/unidades.php?id=${editingId}` : '../api/unidades.php';
        const r = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify(payload),
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
        showToast(editingId ? 'Unidade atualizada!' : 'Unidade criada!');
        closeModal();
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        errEl.textContent = e.message;
        errEl.classList.remove('hidden');
    } finally {
        btn.disabled = false;
    }
}

async function toggleUnidade(id, ativar) {
    if (!confirm(ativar ? 'Ativar esta unidade?' : 'Desativar esta unidade?')) return;
    try {
        const r = await fetch(`../api/unidades.php?id=${id}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ ativa: ativar }),
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.error || 'Erro.');
        showToast(ativar ? 'Unidade ativada!' : 'Unidade desativada!');
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        showToast(e.message, 'error');
    }
}

function deleteUnidade(id, nome) {
    deleteUnitId = id;
    document.getElementById('delete-unit-name').textContent = nome;
    document.getElementById('delete-modal').classList.remove('hidden');
}
function closeDeleteModal() {
    document.getElementById('delete-modal').classList.add('hidden');
    deleteUnitId = null;
}
async function confirmDelete() {
    if (!deleteUnitId) return;
    try {
        const r = await fetch(`../api/unidades.php?id=${deleteUnitId}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF },
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.error || 'Erro ao excluir.');
        showToast('Unidade excluída!');
        closeDeleteModal();
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        showToast(e.message, 'error');
        closeDeleteModal();
    }
}

async function assignUnit(adminId) {
    const uid = document.getElementById('unit-adm-' + adminId).value;
    try {
        const r = await fetch(`../api/users.php?id=${adminId}`, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body: JSON.stringify({ unidade_id: parseInt(uid) }),
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.error || 'Erro ao atribuir unidade.');
        showToast('Unidade do admin atualizada!');
    } catch (e) {
        showToast(e.message, 'error');
    }
}
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
