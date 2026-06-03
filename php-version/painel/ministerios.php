<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_is_master   = is_master_admin($user);
$_uid         = get_admin_unidade_id($user);
$_tab_units   = $_is_master ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
$_tab_filter  = $_is_master ? (int)($_SESSION['admin_unidade_filter'] ?? 0) : 0;

$ministerios = $_uid === null
    ? db_query('SELECT id, nome, slug, descricao, imagem_capa, ativo, created_at FROM ministerios ORDER BY nome ASC')
    : db_query('SELECT id, nome, slug, descricao, imagem_capa, ativo, created_at FROM ministerios WHERE unidade_id = ? ORDER BY nome ASC', [$_uid]);

$csrf         = csrf_token();
$page_title   = 'Ministérios — Painel Admin';
$page_label   = 'Ministérios';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-6xl mx-auto">

    <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Cadastros</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Ministérios</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);"><?= count($ministerios) ?> ministério(s) cadastrado(s)</p>
        </div>
        <button onclick="openModal()" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i> Novo ministério
        </button>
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

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <div id="ministerios-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
    <?php foreach ($ministerios as $m): ?>
    <div class="admin-card overflow-hidden group" data-id="<?= (int)$m['id'] ?>">
        <div class="relative aspect-video overflow-hidden" style="background-color: var(--app-bg);">
            <?php if (!empty($m['imagem_capa'])): ?>
                <img src="<?= h($m['imagem_capa']) ?>" alt="<?= h($m['nome']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
            <?php else: ?>
                <div class="w-full h-full flex items-center justify-center"><i data-lucide="image" class="w-10 h-10 opacity-25" style="color: var(--app-muted);"></i></div>
            <?php endif; ?>
            <div class="absolute top-2 right-2">
                <?php if ($m['ativo']): ?>
                    <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                          style="background-color: color-mix(in srgb, #10B981 22%, transparent); color: #065F46;">Ativo</span>
                <?php else: ?>
                    <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                          style="background-color: color-mix(in srgb, var(--app-muted) 20%, transparent); color: var(--app-muted);">Inativo</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="px-4 py-3">
            <h3 class="font-display text-lg font-medium truncate" style="color: var(--app-text);"><?= h($m['nome']) ?></h3>
            <p class="text-[11px] mt-0.5 font-mono" style="color: var(--app-muted);">slug: <?= h($m['slug']) ?></p>
        </div>
        <div class="flex items-center gap-2 px-4 pb-4">
            <button onclick="editMinisterio(<?= (int)$m['id'] ?>)" class="btn-ghost flex-1 justify-center">
                <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Editar
            </button>
            <button onclick="deleteMinisterio(<?= (int)$m['id'] ?>, '<?= h(addslashes($m['nome'])) ?>')" class="btn-danger flex-1 justify-center">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i> Excluir
            </button>
        </div>
    </div>
    <?php endforeach; ?>
    <?php if (empty($ministerios)): ?>
    <div class="col-span-full text-center py-14" style="color: var(--app-muted);">
        <i data-lucide="church" class="w-12 h-12 mx-auto mb-2 opacity-30"></i>
        <p class="text-sm">Nenhum ministério cadastrado ainda.</p>
    </div>
    <?php endif; ?>
    </div>

</div>

<!-- Modal -->
<div id="min-modal" class="hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4"
         style="background-color: var(--app-card); color: var(--app-text);">
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 id="modal-title" class="font-display text-xl font-medium">Novo Ministério</h2>
            <button onclick="closeModal()" class="p-1 hover:opacity-70" style="color: var(--app-muted);">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">

            <div>
                <label class="admin-label">Nome *</label>
                <input id="f-nome" type="text" required class="admin-input" oninput="autoSlug()">
            </div>
            <div>
                <label class="admin-label">Slug *</label>
                <input id="f-slug" type="text" required class="admin-input font-mono">
                <p class="text-[11px] mt-1" style="color: var(--app-muted);">Identificador único na URL.</p>
            </div>
            <div>
                <label class="admin-label">Descrição</label>
                <textarea id="f-desc" rows="3" class="admin-input resize-none"></textarea>
            </div>
            <div>
                <label class="admin-label">Imagem de capa</label>
                <div id="capa-preview-wrap" class="mb-2 hidden rounded-lg overflow-hidden h-32" style="background-color: var(--app-bg);">
                    <img id="capa-preview" src="" alt="" class="w-full h-full object-cover">
                </div>
                <input id="f-capa-file" type="file" accept="image/*"
                       class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold"
                       style="color: var(--app-muted);">
                <input type="hidden" id="f-capa-url">
            </div>
            <!-- Contatos dos líderes -->
            <div>
                <label class="admin-label">Contatos dos líderes</label>
                <p class="text-[11px] mb-2" style="color: var(--app-muted);">Aparece na página do ministério com botão WhatsApp</p>
                <div id="contatos-list" class="space-y-2 mb-2"></div>
                <button type="button" onclick="addContato()"
                        class="text-xs flex items-center gap-1.5 px-3 py-1.5 rounded-lg border transition-colors hover:bg-black/5"
                        style="color: var(--app-primary); border-color: var(--app-primary);">
                    <i data-lucide="plus" class="w-3 h-3"></i> Adicionar contato
                </button>
            </div>

            <div class="flex items-center gap-2">
                <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded" style="accent-color: var(--app-primary);" checked>
                <label for="f-ativo" class="text-sm" style="color: var(--app-text);">Ativo (visível no app)</label>
            </div>
            <div id="form-error" class="hidden text-sm px-3 py-2 rounded-lg"
                 style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t" style="border-color: var(--app-border);">
            <button onclick="closeModal()" class="btn-ghost">Cancelar</button>
            <button id="save-btn" onclick="saveMinisterio()" class="btn-primary">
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
        <h3 class="font-display text-xl font-medium mb-1" style="color: var(--app-text);">Excluir ministério</h3>
        <p class="text-sm mb-5" style="color: var(--app-muted);">Excluir <strong style="color: var(--app-text);" id="delete-name"></strong>? Esta ação não pode ser desfeita.</p>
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

    function slugify(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]+/g,'-').replace(/^-+|-+$/g,''); }
    function autoSlug() {
        const nome = document.getElementById('f-nome').value;
        if (!document.getElementById('edit-id').value) {
            document.getElementById('f-slug').value = slugify(nome);
        }
    }

    function addContato(nome='', telefone='') {
        const list = document.getElementById('contatos-list');
        const row  = document.createElement('div');
        row.className = 'flex items-center gap-2';
        row.innerHTML = `
            <input type="text" placeholder="Nome do líder" value="${escAttr(nome)}"
                   class="admin-input flex-1" style="font-size:13px;padding:6px 10px;">
            <input type="text" placeholder="55 11 99999-9999" value="${escAttr(telefone)}"
                   class="admin-input w-40" style="font-size:13px;padding:6px 10px;"
                   title="WhatsApp com código do país, ex: 5511999999999">
            <button type="button" onclick="this.closest('div').remove()"
                    class="p-1.5 rounded-lg hover:bg-red-50 hover:text-red-600 transition-colors flex-shrink-0"
                    style="color: var(--app-muted);">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>`;
        list.appendChild(row);
        lucide.createIcons();
    }

    function escAttr(s) { return String(s||'').replace(/&/g,'&amp;').replace(/"/g,'&quot;'); }

    function getContatosJson() {
        const rows = document.querySelectorAll('#contatos-list > div');
        const result = [];
        rows.forEach(row => {
            const inputs = row.querySelectorAll('input');
            const nome   = inputs[0]?.value.trim() || '';
            const tel    = inputs[1]?.value.trim().replace(/\D/g,'') || '';
            if (nome || tel) result.push({ nome, telefone: tel });
        });
        return result.length ? JSON.stringify(result) : null;
    }

    function loadContatos(json) {
        document.getElementById('contatos-list').innerHTML = '';
        try {
            const arr = JSON.parse(json || '[]');
            arr.forEach(c => addContato(c.nome || '', c.telefone || ''));
        } catch(_) {}
    }

    function openModal() {
        document.getElementById('min-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = 'Novo ministério';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('f-ativo').checked = true;
        document.getElementById('contatos-list').innerHTML = '';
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
        document.getElementById('contatos-list').innerHTML = '';
    }

    async function editMinisterio(id) {
        document.getElementById('modal-title').textContent = 'Editar ministério';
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
            loadContatos(m.contatos_json || '[]');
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
            nome:          document.getElementById('f-nome').value.trim(),
            slug:          document.getElementById('f-slug').value.trim(),
            descricao:     document.getElementById('f-desc').value.trim(),
            imagem_capa:   document.getElementById('f-capa-url').value || null,
            ativo:         document.getElementById('f-ativo').checked ? 1 : 0,
            contatos_json: getContatosJson(),
        };
        try {
            const method = id ? 'PUT' : 'POST';
            const url    = id ? `../api/ministerios.php?id=${id}` : '../api/ministerios.php';
            const r = await fetch(url, {method,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify(payload)});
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

<?php include __DIR__ . '/_admin_close.php'; ?>
