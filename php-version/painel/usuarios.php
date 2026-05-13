<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$users       = db_query('SELECT id, nome_completo, login, role, telefone, foto_url, created_at FROM users ORDER BY nome_completo ASC');
$ministerios = db_query('SELECT id, nome FROM ministerios ORDER BY nome ASC');

$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Usuários</title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        .modal-backdrop { animation: fadeIn .15s ease; }
        @keyframes fadeIn { from { opacity:0 } to { opacity:1 } }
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

    <!-- ═══ MOBILE TOP BAR ══════════════════════════════════════════════════ -->
    <div class="md:hidden fixed top-0 left-0 right-0 z-40 flex items-center gap-3 px-4 h-14 bg-blue-900 shadow-md">
        <button id="drawer-open" class="text-white p-1"><i data-lucide="menu" class="w-6 h-6"></i></button>
        <span class="text-white font-semibold text-base">Usuários</span>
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
        <div class="px-3 sm:px-4 md:px-8 py-4 sm:py-6 max-w-6xl mx-auto">

            <!-- Header -->
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Usuários</h1>
                    <p class="text-slate-500 text-sm mt-0.5"><?= count($users) ?> usuário(s) cadastrado(s)</p>
                </div>
                <button onclick="openModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors">
                    <i data-lucide="user-plus" class="w-4 h-4"></i> Novo Usuário
                </button>
            </div>

            <!-- Toast -->
            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

            <!-- Table -->
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Usuário</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide hidden sm:table-cell">Login</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide">Perfil</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase tracking-wide hidden md:table-cell">Cadastro</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right text-xs font-semibold text-slate-500 uppercase tracking-wide">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50" id="users-table-body">
                        <?php foreach ($users as $u): ?>
                        <?php
                        $role_badge = match($u['role']) {
                            'admin_master' => 'bg-red-100 text-red-700',
                            'lider'        => 'bg-amber-100 text-amber-700',
                            default        => 'bg-slate-100 text-slate-600',
                        };
                        $role_label = match($u['role']) {
                            'admin_master' => 'Admin',
                            'lider'        => 'Líder',
                            default        => 'Membro',
                        };
                        ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <div class="flex items-center gap-3">
                                    <?php if (!empty($u['foto_url'])): ?>
                                        <img src="<?= h($u['foto_url']) ?>" class="w-8 h-8 rounded-full object-cover flex-shrink-0" alt="">
                                    <?php else: ?>
                                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-sm flex-shrink-0">
                                            <?= h(mb_strtoupper(mb_substr($u['nome_completo'], 0, 1))) ?>
                                        </div>
                                    <?php endif; ?>
                                    <span class="font-medium text-slate-800"><?= h($u['nome_completo']) ?></span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-slate-500 hidden sm:table-cell">@<?= h($u['login']) ?></td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?= $role_badge ?>"><?= $role_label ?></span>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-slate-400 text-xs hidden md:table-cell"><?= format_date_only($u['created_at']) ?></td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick="editUser(<?= (int)$u['id'] ?>)"
                                            class="p-2 sm:p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"
                                            title="Editar">
                                        <i data-lucide="pencil" class="w-4 h-4"></i>
                                    </button>
                                    <button onclick="deleteUser(<?= (int)$u['id'] ?>, '<?= h(addslashes($u['nome_completo'])) ?>')"
                                            class="p-2 sm:p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                                            title="Excluir">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($users)): ?>
                        <tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">Nenhum usuário cadastrado.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- ═══ MODAL ═════════════════════════════════════════════════════════════ -->
<div id="user-modal" class="modal-backdrop hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h2 id="modal-title" class="font-bold text-slate-800 text-lg">Novo Usuário</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 p-1">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form id="user-form" class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nome Completo *</label>
                    <input id="f-nome" type="text" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Login *</label>
                    <input id="f-login" type="text" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Telefone</label>
                    <input id="f-telefone" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Perfil *</label>
                    <select id="f-role" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        <option value="">Selecione...</option>
                        <option value="admin_master">Admin Master</option>
                        <option value="lider">Líder</option>
                        <option value="membro">Membro</option>
                    </select>
                </div>
                <div id="senha-field">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Senha inicial</label>
                    <input id="f-senha" type="text" placeholder="Igreja2026 (padrão)" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <p class="text-xs text-slate-400 mt-0.5">Deixe em branco para usar "Igreja2026"</p>
                </div>
                <!-- Senha atual do usuário (modo edição) -->
                <div id="senha-atual-field" class="hidden sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Senha cadastrada pelo usuário</label>
                    <div class="flex items-center gap-2 border border-slate-200 rounded-lg px-3 py-2 bg-slate-50">
                        <i data-lucide="key" class="w-4 h-4 text-slate-400 flex-shrink-0"></i>
                        <span id="senha-atual-value" class="flex-1 text-base text-slate-800 font-mono tracking-widest select-all">••••••••</span>
                        <button type="button" onclick="toggleSenhaAtual()" class="text-slate-400 hover:text-slate-700">
                            <i data-lucide="eye" id="icon-senha-eye" class="w-4 h-4"></i>
                            <i data-lucide="eye-off" id="icon-senha-eye-off" class="w-4 h-4 hidden"></i>
                        </button>
                    </div>
                    <p class="text-xs text-slate-400 mt-0.5">Senha definida pelo próprio usuário.</p>
                </div>
            </div>

            <!-- Foto upload -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Foto (opcional)</label>
                <div class="flex items-center gap-3">
                    <div id="foto-preview-wrap" class="w-12 h-12 rounded-full bg-slate-100 overflow-hidden flex-shrink-0 hidden">
                        <img id="foto-preview" class="w-full h-full object-cover" src="" alt="">
                    </div>
                    <input id="f-foto-file" type="file" accept="image/*" class="text-xs text-slate-500 file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                </div>
                <input type="hidden" id="f-foto-url">
            </div>

            <!-- Ministérios (lider only) -->
            <div id="ministerios-section" class="hidden border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold text-slate-600 mb-2">Ministérios Vinculados</p>
                <div id="ministerios-list" class="flex flex-wrap gap-2 mb-2"></div>
                <div class="flex gap-2">
                    <select id="min-add-select" class="flex-1 border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        <option value="">Adicionar ministério...</option>
                        <?php foreach ($ministerios as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"><?= h($m['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" onclick="addMinisterio()" class="px-3 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">
                        <i data-lucide="plus" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>

            <div id="form-error" class="hidden text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg"></div>
        </form>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button type="button" onclick="closeModal()" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Cancelar</button>
            <button id="save-btn" onclick="saveUser()" class="px-4 py-2 text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 rounded-lg transition-colors flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar
            </button>
        </div>
    </div>
</div>

<!-- Delete Confirm -->
<div id="delete-modal" class="modal-backdrop hidden fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-bold text-slate-800 mb-1">Excluir Usuário</h3>
        <p class="text-sm text-slate-500 mb-4">Tem certeza que deseja excluir <strong id="delete-name"></strong>? Esta ação não pode ser desfeita.</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg transition-colors">Cancelar</button>
            <button onclick="confirmDelete()" class="flex-1 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">Excluir</button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const CSRF = '<?= h($csrf) ?>';
    let deleteId = null;
    let editId   = null;
    let userMinisterios = []; // [{id, nome}]
    const allMinisterios = <?= json_encode(array_map(fn($m) => ['id'=>(int)$m['id'],'nome'=>$m['nome']], $ministerios), JSON_UNESCAPED_UNICODE) ?>;

    // Drawer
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

    function openModal(isEdit=false) {
        document.getElementById('user-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = isEdit ? 'Editar Usuário' : 'Novo Usuário';
        document.getElementById('senha-field').style.display = isEdit ? 'none' : '';
        document.getElementById('form-error').classList.add('hidden');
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
            eye.classList.add('hidden');
            eyeOff.classList.remove('hidden');
        } else {
            el.textContent = '••••••••';
            el.dataset.visible = '0';
            eye.classList.remove('hidden');
            eyeOff.classList.add('hidden');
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
            if (u.foto_url) {
                document.getElementById('foto-preview').src = u.foto_url;
                document.getElementById('foto-preview-wrap').classList.remove('hidden');
                document.getElementById('f-foto-url').value = u.foto_url;
            }
            // Senha cadastrada pelo usuário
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
            // Load ministerios if lider
            if (u.role === 'lider' || u.role === 'admin_master') {
                await loadMinisterios(id);
                document.getElementById('ministerios-section').classList.remove('hidden');
            }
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
            list.innerHTML = '<span class="text-xs text-slate-400">Nenhum ministério vinculado.</span>';
            return;
        }
        userMinisterios.forEach(m => {
            const chip = document.createElement('span');
            chip.className = 'inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-medium';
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

    // Show ministérios section when role changes to lider/admin_master
    document.getElementById('f-role').addEventListener('change', function() {
        const sec = document.getElementById('ministerios-section');
        if ((this.value === 'lider' || this.value === 'admin_master') && editId) {
            sec.classList.remove('hidden');
        } else {
            sec.classList.add('hidden');
        }
    });

    // Photo file -> base64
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

        const id       = document.getElementById('edit-id').value;
        const payload  = {
            nome_completo: document.getElementById('f-nome').value.trim(),
            login:         document.getElementById('f-login').value.trim(),
            telefone:      document.getElementById('f-telefone').value.trim(),
            role:          document.getElementById('f-role').value,
            foto_url:      document.getElementById('f-foto-url').value || null,
        };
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
</body>
</html>
