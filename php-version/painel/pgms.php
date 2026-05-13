<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$pgms         = db_query('SELECT * FROM pgms ORDER BY nome_grupo ASC');
$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();

$dias_semana = ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — PGMs</title>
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
        <span class="text-white font-semibold text-base">PGMs</span>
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
        <div class="px-3 sm:px-4 md:px-8 py-4 sm:py-6 max-w-5xl mx-auto">

            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800">PGMs</h1>
                    <p class="text-slate-500 text-sm mt-0.5">Pequenos Grupos de Missão — <?= count($pgms) ?> cadastrado(s)</p>
                </div>
                <button onclick="openModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i> Novo PGM
                </button>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Grupo</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase hidden sm:table-cell">Líder</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase hidden md:table-cell">Dia / Horário</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right text-xs font-semibold text-slate-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                        <?php foreach ($pgms as $p): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <p class="font-medium text-slate-800"><?= h($p['nome_grupo']) ?></p>
                                <?php if (!empty($p['endereco'])): ?>
                                <p class="text-xs text-slate-400 truncate max-w-[160px]"><?= h($p['endereco']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-slate-500 hidden sm:table-cell"><?= h($p['lider_pgm'] ?? '-') ?></td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-slate-500 hidden md:table-cell">
                                <?= h($p['dia_semana'] ?? '') ?>
                                <?php if (!empty($p['horario'])): ?>
                                    <span class="text-slate-400">às <?= h(substr($p['horario'],0,5)) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <?php if ($p['ativo']): ?>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Ativo</span>
                                <?php else: ?>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick="editPgm(<?= (int)$p['id'] ?>)" class="p-2 sm:p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                                    <button onclick="deletePgm(<?= (int)$p['id'] ?>, '<?= h(addslashes($p['nome_grupo'])) ?>')" class="p-2 sm:p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($pgms)): ?>
                        <tr><td colspan="5" class="px-3 py-8 text-center text-slate-400">Nenhum PGM cadastrado.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- Modal -->
<div id="pgm-modal" class="modal-backdrop hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h2 id="modal-title" class="font-bold text-slate-800 text-lg">Novo PGM</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nome do Grupo *</label>
                    <input id="f-nome" type="text" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Líder</label>
                    <input id="f-lider" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Dia da Semana</label>
                    <select id="f-dia" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        <option value="">Selecione...</option>
                        <?php foreach ($dias_semana as $d): ?>
                        <option value="<?= h($d) ?>"><?= h($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Horário</label>
                    <input id="f-horario" type="time" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Endereço</label>
                    <input id="f-endereco" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Link do Maps</label>
                    <input id="f-maps" type="url" placeholder="https://maps.google.com/..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="sm:col-span-2 flex items-center gap-2">
                    <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded accent-blue-600" checked>
                    <label for="f-ativo" class="text-sm text-slate-600">Ativo (visível no app)</label>
                </div>
            </div>
            <div id="form-error" class="hidden text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button onclick="closeModal()" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Cancelar</button>
            <button id="save-btn" onclick="savePgm()" class="px-4 py-2 text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 rounded-lg flex items-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar
            </button>
        </div>
    </div>
</div>

<!-- Delete confirm -->
<div id="delete-modal" class="modal-backdrop hidden fixed inset-0 z-[70] bg-black/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-3">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-bold text-slate-800 mb-1">Excluir PGM</h3>
        <p class="text-sm text-slate-500 mb-4">Excluir <strong id="delete-name"></strong>?</p>
        <div class="flex gap-3">
            <button onclick="closeDeleteModal()" class="flex-1 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Cancelar</button>
            <button onclick="confirmDelete()" class="flex-1 py-2 text-sm font-semibold text-white bg-red-600 hover:bg-red-700 rounded-lg">Excluir</button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const CSRF = '<?= h($csrf) ?>';
    let deleteId = null;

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
        document.getElementById('edit-id').value = '';
    }

    async function editPgm(id) {
        document.getElementById('modal-title').textContent = 'Editar PGM';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('pgm-modal').classList.remove('hidden');
        try {
            const r = await fetch(`../api/pgms.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const p = await r.json();
            document.getElementById('edit-id').value   = id;
            document.getElementById('f-nome').value    = p.nome_grupo  || '';
            document.getElementById('f-lider').value   = p.lider_pgm   || '';
            document.getElementById('f-endereco').value= p.endereco    || '';
            document.getElementById('f-maps').value    = p.link_maps   || '';
            document.getElementById('f-dia').value     = p.dia_semana  || '';
            document.getElementById('f-horario').value = p.horario     ? p.horario.substring(0,5) : '';
            document.getElementById('f-ativo').checked = !!parseInt(p.ativo);
        } catch(e) { showToast('Erro ao carregar dados.','error'); }
    }

    async function savePgm() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('form-error');
        errEl.classList.add('hidden');
        const id = document.getElementById('edit-id').value;
        const payload = {
            nome_grupo: document.getElementById('f-nome').value.trim(),
            lider_pgm:  document.getElementById('f-lider').value.trim(),
            endereco:   document.getElementById('f-endereco').value.trim(),
            link_maps:  document.getElementById('f-maps').value.trim(),
            dia_semana: document.getElementById('f-dia').value,
            horario:    document.getElementById('f-horario').value,
            ativo:      document.getElementById('f-ativo').checked ? 1 : 0,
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
</body>
</html>
