<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$banners      = db_query('SELECT id, titulo, descricao, imagem_url, link_url, ordem, ativo, data_evento, local_evento FROM banners ORDER BY ordem ASC, created_at DESC');
$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Banners e Eventos</title>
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
        <span class="text-white font-semibold text-base">Banners e Eventos</span>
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
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Banners e Eventos</h1>
                    <p class="text-slate-500 text-sm mt-0.5"><?= count($banners) ?> banner(s) cadastrado(s)</p>
                </div>
                <button onclick="openModal()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors">
                    <i data-lucide="plus" class="w-4 h-4"></i> Novo Banner
                </button>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

            <div class="bg-white rounded-xl shadow-sm border border-slate-100 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase w-16 hidden sm:table-cell">Imagem</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Título</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase hidden sm:table-cell">Ordem</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase hidden md:table-cell">Data Evento</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-left text-xs font-semibold text-slate-500 uppercase">Status</th>
                                <th class="px-3 py-2.5 sm:px-4 sm:py-3 text-right text-xs font-semibold text-slate-500 uppercase">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                        <?php foreach ($banners as $b): ?>
                        <tr class="hover:bg-slate-50 transition-colors" id="row-<?= (int)$b['id'] ?>">
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 hidden sm:table-cell">
                                <div class="w-16 h-10 rounded-lg overflow-hidden bg-slate-100">
                                    <?php if (!empty($b['imagem_url'])): ?>
                                        <img src="<?= h($b['imagem_url']) ?>" class="w-full h-full object-cover" alt="">
                                    <?php else: ?>
                                        <div class="w-full h-full flex items-center justify-center"><i data-lucide="image" class="w-5 h-5 text-slate-300"></i></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <p class="font-medium text-slate-800 truncate max-w-[200px]"><?= h($b['titulo'] ?? 'Sem título') ?></p>
                                <?php if (!empty($b['local_evento'])): ?>
                                <p class="text-xs text-slate-400"><?= h($b['local_evento']) ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 hidden sm:table-cell">
                                <div class="flex items-center gap-1">
                                    <span class="text-slate-600"><?= (int)$b['ordem'] ?></span>
                                    <div class="flex flex-col gap-0.5 ml-1">
                                        <button onclick="reorder(<?= (int)$b['id'] ?>, 'up')" class="text-slate-300 hover:text-blue-600" title="Mover para cima"><i data-lucide="chevron-up" class="w-3.5 h-3.5"></i></button>
                                        <button onclick="reorder(<?= (int)$b['id'] ?>, 'down')" class="text-slate-300 hover:text-blue-600" title="Mover para baixo"><i data-lucide="chevron-down" class="w-3.5 h-3.5"></i></button>
                                    </div>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3 text-slate-400 text-xs hidden md:table-cell">
                                <?= !empty($b['data_evento']) ? format_date_br($b['data_evento']) : '—' ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <?php if ($b['ativo']): ?>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">Ativo</span>
                                <?php else: ?>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-500">Inativo</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 sm:px-4 sm:py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick="editBanner(<?= (int)$b['id'] ?>)" class="p-2 sm:p-1.5 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition-colors"><i data-lucide="pencil" class="w-4 h-4"></i></button>
                                    <button onclick="deleteBanner(<?= (int)$b['id'] ?>, '<?= h(addslashes($b['titulo'] ?? '')) ?>')" class="p-2 sm:p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($banners)): ?>
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-400">Nenhum banner cadastrado.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>
</div>

<!-- Modal -->
<div id="banner-modal" class="modal-backdrop hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="bg-white w-full sm:max-w-2xl rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4">
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100">
            <h2 id="modal-title" class="font-bold text-slate-800 text-lg">Novo Banner</h2>
            <button onclick="closeModal()" class="text-slate-400 hover:text-slate-600 p-1"><i data-lucide="x" class="w-5 h-5"></i></button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">

            <!-- Imagem (REQUIRED) -->
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Imagem *</label>
                <div id="img-preview-wrap" class="mb-2 hidden rounded-xl overflow-hidden h-40 bg-slate-100">
                    <img id="img-preview" src="" alt="" class="w-full h-full object-cover">
                </div>
                <input id="f-img-file" type="file" accept="image/*" required class="text-xs text-slate-500 file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <input type="hidden" id="f-imagem-url">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Título</label>
                    <input id="f-titulo" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Descrição</label>
                    <textarea id="f-descricao" rows="2" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Link URL</label>
                    <input id="f-link" type="url" placeholder="https://..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Ordem</label>
                    <input id="f-ordem" type="number" value="0" min="0" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <!-- Evento fields -->
            <div class="border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold text-slate-500 uppercase mb-3">Detalhes do Evento (opcional)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Data/Hora do Evento</label>
                        <input id="f-data-evento" type="datetime-local" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Local do Evento</label>
                        <input id="f-local" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Valor</label>
                        <input id="f-valor" type="text" placeholder="Ex: Gratuito, R$ 20,00" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Vestimenta</label>
                        <input id="f-vestimenta" type="text" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">O que levar</label>
                        <textarea id="f-o-que-levar" rows="2" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Link de Inscrição</label>
                        <input id="f-inscricao" type="url" placeholder="https://..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded accent-blue-600" checked>
                <label for="f-ativo" class="text-sm text-slate-600">Ativo (visível no carousel)</label>
            </div>
            <div id="form-error" class="hidden text-sm text-red-600 bg-red-50 px-3 py-2 rounded-lg"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-slate-100">
            <button onclick="closeModal()" class="px-4 py-2 text-sm text-slate-600 hover:bg-slate-100 rounded-lg">Cancelar</button>
            <button id="save-btn" onclick="saveBanner()" class="px-4 py-2 text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 rounded-lg flex items-center gap-2">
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
        <h3 class="font-bold text-slate-800 mb-1">Excluir Banner</h3>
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

    const textFields = ['f-titulo','f-descricao','f-link','f-local','f-valor','f-vestimenta','f-o-que-levar','f-inscricao'];

    function openModal() {
        document.getElementById('banner-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = 'Novo Banner';
        document.getElementById('f-ativo').checked = true;
        document.getElementById('f-ordem').value = '0';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('img-preview-wrap').classList.add('hidden');
    }
    function closeModal() {
        document.getElementById('banner-modal').classList.add('hidden');
        textFields.forEach(id => { const el=document.getElementById(id); if(el)el.value=''; });
        document.getElementById('f-data-evento').value = '';
        document.getElementById('f-imagem-url').value = '';
        document.getElementById('f-img-file').value = '';
        document.getElementById('img-preview-wrap').classList.add('hidden');
        document.getElementById('edit-id').value = '';
    }

    document.getElementById('f-img-file').addEventListener('change', function() {
        const file = this.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('f-imagem-url').value = e.target.result;
            document.getElementById('img-preview').src = e.target.result;
            document.getElementById('img-preview-wrap').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    });

    async function editBanner(id) {
        document.getElementById('modal-title').textContent = 'Editar Banner';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('banner-modal').classList.remove('hidden');
        try {
            const r = await fetch(`../api/banners.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const b = await r.json();
            document.getElementById('edit-id').value    = id;
            document.getElementById('f-titulo').value   = b.titulo    || '';
            document.getElementById('f-descricao').value= b.descricao || '';
            document.getElementById('f-link').value     = b.link_url  || '';
            document.getElementById('f-ordem').value    = b.ordem     ?? 0;
            document.getElementById('f-local').value    = b.local_evento    || '';
            document.getElementById('f-valor').value    = b.valor          || '';
            document.getElementById('f-vestimenta').value = b.vestimenta   || '';
            document.getElementById('f-o-que-levar').value= b.o_que_levar  || '';
            document.getElementById('f-inscricao').value = b.link_inscricao|| '';
            document.getElementById('f-ativo').checked  = !!parseInt(b.ativo);
            if (b.data_evento) {
                document.getElementById('f-data-evento').value = b.data_evento.replace(' ','T').substring(0,16);
            }
            if (b.imagem_url) {
                document.getElementById('f-imagem-url').value = b.imagem_url;
                document.getElementById('img-preview').src = b.imagem_url;
                document.getElementById('img-preview-wrap').classList.remove('hidden');
            }
        } catch(e) { showToast('Erro ao carregar dados.','error'); }
    }

    async function saveBanner() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('form-error');
        errEl.classList.add('hidden');
        const id = document.getElementById('edit-id').value;
        const imagem = document.getElementById('f-imagem-url').value;
        if (!imagem) {
            errEl.textContent = 'A imagem é obrigatória.';
            errEl.classList.remove('hidden');
            btn.disabled = false;
            return;
        }
        const dataEvento = document.getElementById('f-data-evento').value;
        const payload = {
            titulo:         document.getElementById('f-titulo').value.trim(),
            descricao:      document.getElementById('f-descricao').value.trim(),
            imagem_url:     imagem,
            link_url:       document.getElementById('f-link').value.trim(),
            ordem:          parseInt(document.getElementById('f-ordem').value) || 0,
            ativo:          document.getElementById('f-ativo').checked ? 1 : 0,
            data_evento:    dataEvento ? dataEvento.replace('T',' ') : null,
            local_evento:   document.getElementById('f-local').value.trim(),
            valor:          document.getElementById('f-valor').value.trim(),
            vestimenta:     document.getElementById('f-vestimenta').value.trim(),
            o_que_levar:    document.getElementById('f-o-que-levar').value.trim(),
            link_inscricao: document.getElementById('f-inscricao').value.trim(),
        };
        try {
            const method = id ? 'PUT' : 'POST';
            const url    = id ? `../api/banners.php?id=${id}` : '../api/banners.php';
            const r = await fetch(url, {method,headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},body:JSON.stringify(payload)});
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast(id ? 'Banner atualizado!' : 'Banner criado!');
            closeModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }

    async function reorder(id, direction) {
        // Simple reorder: fetch banner, increment/decrement ordem, save
        try {
            const r = await fetch(`../api/banners.php?id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
            const b = await r.json();
            const newOrdem = direction === 'up' ? Math.max(0, (parseInt(b.ordem)||0)-1) : (parseInt(b.ordem)||0)+1;
            await fetch(`../api/banners.php?id=${id}`, {
                method:'PUT',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify({...b, ordem: newOrdem})
            });
            location.reload();
        } catch(e) { showToast('Erro ao reordenar.','error'); }
    }

    function deleteBanner(id, nome) {
        deleteId = id;
        document.getElementById('delete-name').textContent = nome || 'este banner';
        document.getElementById('delete-modal').classList.remove('hidden');
    }
    function closeDeleteModal() { document.getElementById('delete-modal').classList.add('hidden'); deleteId = null; }
    async function confirmDelete() {
        if (!deleteId) return;
        try {
            const r = await fetch(`../api/banners.php?id=${deleteId}`, {method:'DELETE',headers:{'X-CSRF-TOKEN':CSRF}});
            if (!r.ok) throw new Error('Erro ao excluir.');
            showToast('Banner excluído!');
            closeDeleteModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) { showToast(e.message,'error'); }
    }
</script>
</body>
</html>
