<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$ministerios  = db_query('SELECT id, nome, slug, descricao, imagem_capa, ativo, created_at FROM ministerios ORDER BY nome ASC');
$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Ministérios</title>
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
        <span class="text-white font-semibold text-base">Ministérios</span>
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

            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Ministérios</h1>
                    <p class="text-slate-500 text-sm mt-0.5"><?= count($ministerios) ?> ministério(s) cadastrado(s)</p>
                </div>
                <button onclick="openModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i> Novo Ministério
                </button>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

            <!-- Cards grid -->
            <div id="ministerios-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <?php foreach ($ministerios as $m): ?>
            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden group" data-id="<?= (int)$m['id'] ?>">
                <div class="relative aspect-video bg-slate-100 overflow-hidden">
                    <?php if (!empty($m['imagem_capa'])): ?>
                        <img src="<?= h($m['imagem_capa']) ?>" alt="<?= h($m['nome']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center">
                            <i data-lucide="image" class="w-10 h-10 text-slate-300"></i>
                        </div>
                    <?php endif; ?>
                    <div class="absolute top-2 right-2">
                        <?php if ($m['ativo']): ?>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Ativo</span>
                        <?php else: ?>
                            <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Inativo</span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="px-4 py-3">
                    <h3 class="font-semibold text-slate-800 truncate"><?= h($m['nome']) ?></h3>
                    <p class="text-xs text-slate-400 mt-0.5">slug: <?= h($m['slug']) ?></p>
                </div>
                <div class="flex items-center gap-1 px-4 pb-3">
                    <button onclick="editMinisterio(<?= (int)$m['id'] ?>)"
                            class="flex-1 flex items-center justify-center gap-1.5 py-2 sm:py-1.5 text-xs font-medium text-blue-600 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors">
                        <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Editar
                    </button>
                    <button onclick="deleteMinisterio(<?= (int)$m['id'] ?>, '<?= h(addslashes($m['nome'])) ?>')"
                            class="flex-1 flex items-center justify-center gap-1.5 py-2 sm:py-1.5 text-xs font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg transition-colors">
                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Excluir
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($ministerios)): ?>
            <div class="col-span-full text-center py-12 text-slate-400">
                <i data-lucide="church" class="w-12 h-12 mx-auto mb-2 opacity-30"></i>
                <p>Nenhum ministério cadastrado ainda.</p>
            </div>
            <?php endif; ?>
            </div>

        </div>
    </main>
</div>

<!-- Modal -->
<div id="min-modal" class="modal-backdrop hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h2 id="modal-title" class="font-bold text-slate-800 text-lg">Novo Ministério</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">

            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Nome *</label>
                <input id="f-nome" type="text" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500" oninput="autoSlug()">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Slug *</label>
                <input id="f-slug" type="text" required class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 font-mono">
                <p class="text-xs text-slate-400 mt-0.5">Identificador único na URL</p>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Descrição</label>
                <textarea id="f-desc" rows="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Imagem de Capa</label>
                <div id="capa-preview-wrap" class="mb-2 hidden rounded-lg overflow-hidden h-32 bg-slate-100">
                    <img id="capa-preview" src="" alt="" class="w-full h-full object-cover">
                </div>
                <input id="f-capa-file" type="file" accept="image/*" class="text-xs text-slate-500 file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <input type="hidden" id="f-capa-url">
            </div>
            <div class="flex items-center gap-2">
                <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded accent-blue-600" checked>
                <label for="f-ativo" class="text-sm text-slate-600">Ativo (visível no app)</label>
            </div>
            <div id="form-error" class="hidden text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button onclick="closeModal()" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Cancelar</button>
            <button id="save-btn" onclick="saveMinisterio()" class="px-4 py-2 text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 rounded-lg flex items-center gap-2">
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
        <h3 class="font-bold text-slate-800 mb-1">Excluir Ministério</h3>
        <p class="text-sm text-slate-500 mb-4">Excluir <strong id="delete-name"></strong>? Esta ação não pode ser desfeita.</p>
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

    function slugify(s) {
        return s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,'');
    }
    function autoSlug() {
        const nome = document.getElementById('f-nome').value;
        if (!document.getElementById('edit-id').value) {
            document.getElementById('f-slug').value = slugify(nome);
        }
    }

    function openModal() {
        document.getElementById('min-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = 'Novo Ministério';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('f-ativo').checked = true;
    }
    function closeModal() {
        document.getElementById('min-modal').classList.add('hidden');
        document.getElementById('f-nome').value = '';
        document.getElementById('f-slug').value = '';
        document.getElementById('f-desc').value = '';
        document.getElementById('f-capa-url').value = '';
        document.getElementById('f-capa-file').value = '';
        document.getElementById('capa-preview-wrap').classList.add('hidden');
        document.getElementById('edit-id').value = '';
    }

    async function editMinisterio(id) {
        document.getElementById('modal-title').textContent = 'Editar Ministério';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('min-modal').classList.remove('hidden');
        try {
            const r = await fetch(`../api/ministerios.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const m = await r.json();
            document.getElementById('edit-id').value   = id;
            document.getElementById('f-nome').value    = m.nome || '';
            document.getElementById('f-slug').value    = m.slug || '';
            document.getElementById('f-desc').value    = m.descricao || '';
            document.getElementById('f-ativo').checked = !!parseInt(m.ativo);
            if (m.imagem_capa) {
                document.getElementById('f-capa-url').value = m.imagem_capa;
                document.getElementById('capa-preview').src = m.imagem_capa;
                document.getElementById('capa-preview-wrap').classList.remove('hidden');
            }
        } catch(e) { showToast('Erro ao carregar dados.','error'); }
    }

    document.getElementById('f-capa-file').addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('f-capa-url').value = e.target.result;
            document.getElementById('capa-preview').src = e.target.result;
            document.getElementById('capa-preview-wrap').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    async function saveMinisterio() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('form-error');
        errEl.classList.add('hidden');
        const id = document.getElementById('edit-id').value;
        const payload = {
            nome:        document.getElementById('f-nome').value.trim(),
            slug:        document.getElementById('f-slug').value.trim(),
            descricao:   document.getElementById('f-desc').value.trim(),
            imagem_capa: document.getElementById('f-capa-url').value || null,
            ativo:       document.getElementById('f-ativo').checked ? 1 : 0,
        };
        try {
            const method = id ? 'PUT' : 'POST';
            const url    = id ? `../api/ministerios.php?id=${id}` : '../api/ministerios.php';
            const r = await fetch(url, {
                method,
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify(payload)
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast(id ? 'Ministério atualizado!' : 'Ministério criado!');
            closeModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }

    function deleteMinisterio(id, nome) {
        deleteId = id;
        document.getElementById('delete-name').textContent = nome;
        document.getElementById('delete-modal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('delete-modal').classList.add('hidden'); deleteId = null; }
    async function confirmDelete() {
        if (!deleteId) return;
        try {
            const r = await fetch(`../api/ministerios.php?id=${deleteId}`, {method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF}});
            if (!r.ok) throw new Error('Erro ao excluir.');
            showToast('Ministério excluído!');
            closeDeleteModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) { showToast(e.message,'error'); }
    }
</script>
</body>
</html>
