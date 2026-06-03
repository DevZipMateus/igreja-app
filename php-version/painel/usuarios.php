<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$is_superadmin  = $user['login'] === 'HztDavi';
$_is_master     = is_master_admin($user);

$_uid = get_admin_unidade_id($user);
// Master admins vêem todos (respeitando filtro de sessão); admins de filial vêem só a sua unidade
if ($_uid === null) {
    $users = db_query("SELECT id, nome_completo, login, role, telefone, foto_url, created_at, unidade_id FROM users WHERE login != 'HztDavi' ORDER BY nome_completo ASC");
} else {
    $users = db_query("SELECT id, nome_completo, login, role, telefone, foto_url, created_at, unidade_id FROM users WHERE login != 'HztDavi' AND unidade_id = ? ORDER BY nome_completo ASC", [$_uid]);
}
if ($is_superadmin) {
    $users = db_query('SELECT id, nome_completo, login, role, telefone, foto_url, created_at, unidade_id FROM users ORDER BY nome_completo ASC');
}
$_unidades_all = $_is_master ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
// Master admins recebem todos os ministérios; JS filtra pelo unidade_id do membro
$ministerios = $_is_master
    ? db_query('SELECT id, nome, unidade_id FROM ministerios ORDER BY nome ASC')
    : db_query('SELECT id, nome, unidade_id FROM ministerios WHERE unidade_id = ? ORDER BY nome ASC', [($_uid ?? 1)]);

$csrf         = csrf_token();
$page_title   = 'Usuários — Painel Admin';
$page_label   = 'Usuários';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-6xl mx-auto">

    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-3 mb-7">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Cadastros</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Usuários</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);"><?= count($users) ?> usuário(s) cadastrado(s)</p>
        </div>
        <button onclick="openModal()" class="btn-primary">
            <i data-lucide="user-plus" class="w-4 h-4"></i> Novo usuário
        </button>
    </div>

    <!-- Toast -->
    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <!-- Table card -->
    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Usuário</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden sm:table-cell" style="color: var(--app-muted);">Login</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Perfil</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden md:table-cell" style="color: var(--app-muted);">Cadastro</th>
                        <th class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Ações</th>
                    </tr>
                </thead>
                <tbody id="users-table-body">
                <?php foreach ($users as $idx => $u): ?>
                <?php
                $role_info = ($u['login'] === 'HztDavi')
                    ? ['#1E3A8A', '#FFFFFF', 'Adm Master']
                    : match($u['role']) {
                        'admin_master' => ['#FCE8E8', '#B23A3A', 'Adm'],
                        'lider'        => ['color-mix(in srgb, var(--app-accent) 30%, transparent)', '#7A5615', 'Líder'],
                        default        => ['color-mix(in srgb, var(--app-primary) 12%, transparent)', 'var(--app-primary)', 'Membro'],
                    };
                ?>
                <tr class="transition-colors hover:bg-black/[0.015]" style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>">
                    <td class="px-4 py-3">
                        <div class="flex items-center gap-3">
                            <?php if (!empty($u['foto_url'])): ?>
                                <img src="<?= h($u['foto_url']) ?>" class="w-9 h-9 rounded-full object-cover flex-shrink-0" alt="">
                            <?php else: ?>
                                <div class="w-9 h-9 rounded-full flex items-center justify-center font-semibold text-sm flex-shrink-0"
                                     style="background: color-mix(in srgb, var(--app-primary) 90%, transparent); color: var(--app-primary-text);">
                                    <?= h(mb_strtoupper(mb_substr($u['nome_completo'], 0, 1))) ?>
                                </div>
                            <?php endif; ?>
                            <span class="font-semibold" style="color: var(--app-text);"><?= h($u['nome_completo']) ?></span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-sm hidden sm:table-cell" style="color: var(--app-muted);">@<?= h($u['login']) ?></td>
                    <td class="px-4 py-3">
                        <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                              style="background-color: <?= $role_info[0] ?>; color: <?= $role_info[1] ?>;">
                            <?= $role_info[2] ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-xs hidden md:table-cell" style="color: var(--app-muted);"><?= format_date_only($u['created_at']) ?></td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-1">
                            <button onclick="editUser(<?= (int)$u['id'] ?>)" title="Editar"
                                    class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-black/5" style="color: var(--app-muted);">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <?php if ($u['login'] !== 'HztDavi'): ?>
                            <button onclick="deleteUser(<?= (int)$u['id'] ?>, '<?= h(addslashes($u['nome_completo'])) ?>')" title="Excluir"
                                    class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-red-50 hover:text-red-600" style="color: var(--app-muted);">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($users)): ?>
                <tr><td colspan="5" class="px-4 py-10 text-center text-sm" style="color: var(--app-muted);">Nenhum usuário cadastrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- ═══ MODAL ═════════════════════════════════════════════════════════════ -->
<div id="user-modal" class="hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4"
         style="background-color: var(--app-card); color: var(--app-text);">
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 id="modal-title" class="font-display text-xl font-medium">Novo Usuário</h2>
            <button onclick="closeModal()" class="p-1 hover:opacity-70" style="color: var(--app-muted);">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="user-form" class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="admin-label">Nome completo *</label>
                    <input id="f-nome" type="text" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Login *</label>
                    <input id="f-login" type="text" required class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Telefone</label>
                    <input id="f-telefone" type="text" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Perfil *</label>
                    <select id="f-role" required class="admin-input bg-white">
                        <option value="">Selecione...</option>
                        <option value="admin_master">Adm</option>
                        <option value="lider">Líder</option>
                        <option value="membro">Membro</option>
                    </select>
                </div>
                <?php if ($_is_master && count($_unidades_all) > 1): ?>
                <div>
                    <label class="admin-label">Unidade</label>
                    <select id="f-unidade" class="admin-input bg-white">
                        <?php foreach ($_unidades_all as $_u): ?>
                        <option value="<?= (int)$_u['id'] ?>"><?= h($_u['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                <div id="senha-field">
                    <label class="admin-label">Senha inicial</label>
                    <input id="f-senha" type="text" placeholder="Igreja2026 (padrão)" class="admin-input">
                    <p class="text-[11px] mt-1" style="color: var(--app-muted);">Em branco usa "Igreja2026"</p>
                </div>
                <div id="senha-atual-field" class="hidden sm:col-span-2">
                    <label class="admin-label">Senha definida pelo usuário</label>
                    <div class="flex items-center gap-2 rounded-lg px-3 py-2" style="background: color-mix(in srgb, var(--app-bg) 50%, var(--app-card) 50%); border: 1px solid var(--app-border);">
                        <i data-lucide="key" class="w-4 h-4 flex-shrink-0" style="color: var(--app-muted);"></i>
                        <span id="senha-atual-value" class="flex-1 text-base font-mono tracking-widest select-all" style="color: var(--app-text);">••••••••</span>
                        <button type="button" onclick="toggleSenhaAtual()" class="hover:opacity-70" style="color: var(--app-muted);">
                            <i data-lucide="eye" id="icon-senha-eye" class="w-4 h-4"></i>
                            <i data-lucide="eye-off" id="icon-senha-eye-off" class="w-4 h-4 hidden"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Foto upload -->
            <div>
                <label class="admin-label">Foto (opcional)</label>
                <div class="flex items-center gap-3">
                    <div id="foto-preview-wrap" class="w-12 h-12 rounded-full overflow-hidden flex-shrink-0 hidden" style="background-color: var(--app-bg);">
                        <img id="foto-preview" class="w-full h-full object-cover" src="" alt="">
                    </div>
                    <input id="f-foto-file" type="file" accept="image/*"
                           class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold"
                           style="color: var(--app-muted);">
                </div>
                <input type="hidden" id="f-foto-url">
            </div>

            <!-- Ministérios (lider only) -->
            <div id="ministerios-section" class="hidden border-t pt-4" style="border-color: var(--app-border);">
                <p class="admin-label">Ministérios vinculados</p>
                <div id="ministerios-list" class="flex flex-wrap gap-2 mb-3"></div>
                <div class="flex gap-2">
                    <select id="min-add-select" class="admin-input bg-white flex-1">
                        <option value="">Adicionar ministério...</option>
                        <?php if (!$_is_master): foreach ($ministerios as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"><?= h($m['nome']) ?></option>
                        <?php endforeach; endif; ?>
                    </select>
                    <button type="button" onclick="addMinisterio()" class="btn-primary !px-3">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div id="form-error" class="hidden text-sm px-3 py-2 rounded-lg"
                 style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>
        </form>
        <div class="flex justify-end gap-3 px-6 py-4 border-t" style="border-color: var(--app-border);">
            <button type="button" onclick="closeModal()" class="btn-ghost">Cancelar</button>
            <button id="save-btn" onclick="saveUser()" class="btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar
            </button>
        </div>
    </div>
</div>

<!-- Delete Confirm -->
<div id="delete-modal" class="hidden fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4">
    <div class="rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center" style="background-color: var(--app-card);">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-display text-xl font-medium mb-1" style="color: var(--app-text);">Excluir usuário</h3>
        <p class="text-sm mb-5" style="color: var(--app-muted);">Tem certeza que deseja excluir <strong style="color: var(--app-text);" id="delete-name"></strong>? Esta ação não pode ser desfeita.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="btn-ghost flex-1 justify-center">Cancelar</button>
            <button onclick="confirmDelete()" class="btn-primary flex-1 justify-center" style="background-color: #DC2626;">Excluir</button>
        </div>
    </div>
</div>

<script>
    const CSRF = '<?= h($csrf) ?>';
    let deleteId = null;
    let editId   = null;
    let userMinisterios = [];
    const IS_MASTER = <?= $_is_master ? 'true' : 'false' ?>;
    const allMinisterios = <?= json_encode(array_map(fn($m) => ['id'=>(int)$m['id'],'nome'=>$m['nome'],'unidade_id'=>(int)($m['unidade_id']??0)], $ministerios), JSON_UNESCAPED_UNICODE) ?>;

    function filterMinisteriosByUnit(unidadeId) {
        if (!IS_MASTER) return;
        const sel = document.getElementById('min-add-select');
        sel.innerHTML = '<option value="">Adicionar ministério...</option>';
        const uid = parseInt(unidadeId) || 0;
        const filtered = uid ? allMinisterios.filter(m => m.unidade_id === uid) : allMinisterios;
        filtered.forEach(m => {
            const opt = document.createElement('option');
            opt.value = m.id;
            opt.textContent = m.nome;
            sel.appendChild(opt);
        });
    }

    const _unidadeSelect = document.getElementById('f-unidade');
    if (_unidadeSelect) {
        _unidadeSelect.addEventListener('change', function() {
            filterMinisteriosByUnit(this.value);
        });
    }

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }

    function openModal(isEdit=false) {
        document.getElementById('user-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = isEdit ? 'Editar usuário' : 'Novo usuário';
        document.getElementById('senha-field').style.display = isEdit ? 'none' : '';
        document.getElementById('form-error').classList.add('hidden');
        if (!isEdit) {
            const unidadeEl = document.getElementById('f-unidade');
            filterMinisteriosByUnit(unidadeEl ? unidadeEl.value : 0);
        }
    }
    function closeModal() {
        document.getElementById('user-modal').classList.add('hidden');
        document.getElementById('user-form').reset();
        document.getElementById('edit-id').value = '';
        document.getElementById('foto-preview-wrap').classList.add('hidden');
        document.getElementById('f-foto-url').value = '';
        document.getElementById('ministerios-section').classList.add('hidden');
        document.getElementById('senha-atual-field').classList.add('hidden');
        userMinisterios = [];
        editId = null;
    }
    function toggleSenhaAtual() {
        const el  = document.getElementById('senha-atual-value');
        const eye = document.getElementById('icon-senha-eye');
        const eyeOff = document.getElementById('icon-senha-eye-off');
        if (el.dataset.visible === '0') {
            el.textContent = el.dataset.plain;
            el.dataset.visible = '1';
            eye.classList.add('hidden'); eyeOff.classList.remove('hidden');
        } else {
            el.textContent = '••••••••';
            el.dataset.visible = '0';
            eye.classList.remove('hidden'); eyeOff.classList.add('hidden');
        }
    }

    async function editUser(id) {
        editId = id;
        openModal(true);
        try {
            const r = await fetch(`../api/users.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const u = await r.json();
            document.getElementById('edit-id').value = id;
            document.getElementById('f-nome').value     = u.nome_completo || '';
            document.getElementById('f-login').value    = u.login         || '';
            document.getElementById('f-telefone').value = u.telefone      || '';
            document.getElementById('f-role').value     = u.role          || '';
            const unidadeEl = document.getElementById('f-unidade');
            if (unidadeEl && u.unidade_id) {
                unidadeEl.value = u.unidade_id;
            }
            filterMinisteriosByUnit(unidadeEl ? unidadeEl.value : (u.unidade_id || 0));
            if (u.foto_url) {
                document.getElementById('foto-preview').src = u.foto_url;
                document.getElementById('foto-preview-wrap').classList.remove('hidden');
                document.getElementById('f-foto-url').value = u.foto_url;
            }
            const senhaAtualField = document.getElementById('senha-atual-field');
            const senhaAtualValue = document.getElementById('senha-atual-value');
            if (u.senha_plain) {
                senhaAtualField.classList.remove('hidden');
                senhaAtualValue.textContent = '••••••••';
                senhaAtualValue.dataset.plain = u.senha_plain;
                senhaAtualValue.dataset.visible = '0';
                document.getElementById('icon-senha-eye').classList.remove('hidden');
                document.getElementById('icon-senha-eye-off').classList.add('hidden');
            } else {
                senhaAtualField.classList.add('hidden');
            }
            if (u.role === 'lider' || u.role === 'admin_master') {
                await loadMinisterios(id);
                document.getElementById('ministerios-section').classList.remove('hidden');
            }
            lucide.createIcons();
        } catch(e) { showToast('Erro ao carregar dados.','error'); }
    }

    async function loadMinisterios(userId) {
        const r = await fetch(`../api/users_ministerios.php?user_id=${userId}`, {headers:{'X-CSRF-TOKEN':CSRF}});
        userMinisterios = await r.json();
        renderMinisteriosList();
    }
    function renderMinisteriosList() {
        const list = document.getElementById('ministerios-list');
        list.innerHTML = '';
        if (!userMinisterios.length) {
            list.innerHTML = '<span class="text-xs" style="color: var(--app-muted);">Nenhum ministério vinculado.</span>';
            return;
        }
        userMinisterios.forEach(m => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold';
            chip.style.cssText = 'background-color: color-mix(in srgb, var(--app-primary) 15%, transparent); color: var(--app-primary);';
            chip.innerHTML = `${escHtml(m.nome)} <button type="button" onclick="removeMinisterio(${m.id})" class="ml-0.5 hover:text-red-600"><svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></button>`;
            list.appendChild(chip);
        });
    }
    async function addMinisterio() {
        const sel = document.getElementById('min-add-select');
        const mid = parseInt(sel.value);
        if (!mid || !editId) return;
        try {
            await fetch('../api/users_ministerios.php', {
                method:'POST',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify({user_id: editId, ministerio_id: mid})
            });
            await loadMinisterios(editId);
            sel.value = '';
        } catch(e) { showToast('Erro ao vincular ministério.','error'); }
    }
    async function removeMinisterio(mid) {
        if (!editId) return;
        try {
            await fetch(`../api/users_ministerios.php?user_id=${editId}&ministerio_id=${mid}`, {
                method:'DELETE', headers:{'X-CSRF-TOKEN':CSRF}
            });
            await loadMinisterios(editId);
        } catch(e) { showToast('Erro ao remover ministério.','error'); }
    }

    document.getElementById('f-role').addEventListener('change', function() {
        const sec = document.getElementById('ministerios-section');
        if ((this.value === 'lider' || this.value === 'admin_master') && editId) {
            sec.classList.remove('hidden');
            const unidadeEl = document.getElementById('f-unidade');
            filterMinisteriosByUnit(unidadeEl ? unidadeEl.value : 0);
        } else {
            sec.classList.add('hidden');
        }
    });

    document.getElementById('f-foto-file').addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('f-foto-url').value = e.target.result;
            document.getElementById('foto-preview').src = e.target.result;
            document.getElementById('foto-preview-wrap').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    async function saveUser() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('form-error');
        errEl.classList.add('hidden');

        const id      = document.getElementById('edit-id').value;
        const payload = {
            nome_completo: document.getElementById('f-nome').value.trim(),
            login:         document.getElementById('f-login').value.trim(),
            telefone:      document.getElementById('f-telefone').value.trim(),
            role:          document.getElementById('f-role').value,
            foto_url:      document.getElementById('f-foto-url').value || null,
        };
        const unidadeEl = document.getElementById('f-unidade');
        if (unidadeEl) payload.unidade_id = parseInt(unidadeEl.value);
        if (!id) {
            const senha = document.getElementById('f-senha').value.trim();
            if (senha) payload.senha = senha;
        }
        try {
            const method = id ? 'PUT' : 'POST';
            const url    = id ? `../api/users.php?id=${id}` : '../api/users.php';
            const r = await fetch(url, {
                method,
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify(payload)
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast(id ? 'Usuário atualizado!' : 'Usuário criado!');
            closeModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }

    function deleteUser(id, nome) {
        deleteId = id;
        document.getElementById('delete-name').textContent = nome;
        document.getElementById('delete-modal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('delete-modal').classList.add('hidden'); deleteId = null; }
    async function confirmDelete() {
        if (!deleteId) return;
        try {
            const r = await fetch(`../api/users.php?id=${deleteId}`, {method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF}});
            if (!r.ok) throw new Error('Erro ao excluir.');
            showToast('Usuário excluído!');
            closeDeleteModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) { showToast(e.message,'error'); }
    }

    function escHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
