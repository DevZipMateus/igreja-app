<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_is_master  = is_master_admin($user);
$_uid        = get_admin_unidade_id($user);
$_tab_units  = $_is_master ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
$_tab_filter = $_is_master ? (int)($_SESSION['admin_unidade_filter'] ?? 0) : 0;

$banners = $_uid === null
    ? db_query('SELECT id, titulo, descricao, imagem_url, link_url, ordem, ativo, data_evento, local_evento FROM banners ORDER BY ordem ASC, created_at DESC')
    : db_query('SELECT id, titulo, descricao, imagem_url, link_url, ordem, ativo, data_evento, local_evento FROM banners WHERE unidade_id = ? ORDER BY ordem ASC, created_at DESC', [$_uid]);

$csrf         = csrf_token();
$page_title   = 'Banners e Eventos — Painel Admin';
$page_label   = 'Banners e Eventos';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-6xl mx-auto">

    <div class="flex flex-wrap items-end justify-between gap-3 mb-5">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Conteúdo</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Banners e eventos</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);"><?= count($banners) ?> banner(s) cadastrado(s)</p>
        </div>
        <button onclick="openModal()" class="btn-primary">
            <i data-lucide="plus" class="w-4 h-4"></i> Novo banner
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

    <div class="admin-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr style="background-color: color-mix(in srgb, var(--app-bg) 60%, white); border-bottom: 1px solid var(--app-border);">
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] w-16 hidden sm:table-cell" style="color: var(--app-muted);">Imagem</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Título</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden sm:table-cell" style="color: var(--app-muted);">Ordem</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em] hidden md:table-cell" style="color: var(--app-muted);">Data</th>
                        <th class="px-4 py-3 text-left text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Status</th>
                        <th class="px-4 py-3 text-right text-[10px] font-bold uppercase tracking-[0.12em]" style="color: var(--app-muted);">Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($banners as $idx => $b): ?>
                <tr class="transition-colors hover:bg-black/[0.015]" style="<?= $idx > 0 ? 'border-top: 1px solid var(--app-border);' : '' ?>" id="row-<?= (int)$b['id'] ?>">
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <div class="w-16 h-10 rounded-lg overflow-hidden" style="background-color: var(--app-bg);">
                            <?php if (!empty($b['imagem_url'])): ?>
                                <img src="<?= h($b['imagem_url']) ?>" class="w-full h-full object-cover" alt="">
                            <?php else: ?>
                                <div class="w-full h-full flex items-center justify-center"><i data-lucide="image" class="w-5 h-5 opacity-30" style="color: var(--app-muted);"></i></div>
                            <?php endif; ?>
                        </div>
                    </td>
                    <td class="px-4 py-3">
                        <p class="font-semibold truncate max-w-[220px]" style="color: var(--app-text);"><?= h($b['titulo'] ?? 'Sem título') ?></p>
                        <?php if (!empty($b['local_evento'])): ?>
                        <p class="text-xs mt-0.5" style="color: var(--app-muted);"><?= h($b['local_evento']) ?></p>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 hidden sm:table-cell">
                        <div class="inline-flex items-center gap-1">
                            <span class="font-mono text-sm" style="color: var(--app-text);"><?= (int)$b['ordem'] ?></span>
                            <div class="flex flex-col gap-0.5 ml-1">
                                <button onclick="reorder(<?= (int)$b['id'] ?>, 'up')" title="Subir" class="hover:opacity-100 opacity-50" style="color: var(--app-primary);">
                                    <i data-lucide="chevron-up" class="w-3.5 h-3.5"></i>
                                </button>
                                <button onclick="reorder(<?= (int)$b['id'] ?>, 'down')" title="Descer" class="hover:opacity-100 opacity-50" style="color: var(--app-primary);">
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                </button>
                            </div>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-xs hidden md:table-cell" style="color: var(--app-muted);">
                        <?= !empty($b['data_evento']) ? format_date_br($b['data_evento']) : '—' ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($b['ativo']): ?>
                            <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                                  style="background-color: color-mix(in srgb, #10B981 22%, transparent); color: #065F46;">Ativo</span>
                        <?php else: ?>
                            <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full"
                                  style="background-color: color-mix(in srgb, var(--app-muted) 20%, transparent); color: var(--app-muted);">Inativo</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-end gap-1">
                            <button onclick="editBanner(<?= (int)$b['id'] ?>)" class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-black/5" style="color: var(--app-muted);">
                                <i data-lucide="pencil" class="w-4 h-4"></i>
                            </button>
                            <button onclick="deleteBanner(<?= (int)$b['id'] ?>, '<?= h(addslashes($b['titulo'] ?? '')) ?>')" class="p-2 sm:p-1.5 rounded-lg transition-colors hover:bg-red-50 hover:text-red-600" style="color: var(--app-muted);">
                                <i data-lucide="trash-2" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($banners)): ?>
                <tr><td colspan="6" class="px-4 py-10 text-center text-sm" style="color: var(--app-muted);">Nenhum banner cadastrado.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Modal -->
<div id="banner-modal" class="hidden fixed inset-0 z-[60] bg-black/50 flex items-end sm:items-start justify-center p-0 sm:p-4 overflow-y-auto">
    <div class="w-full sm:max-w-2xl rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[92vh] overflow-y-auto sm:my-4"
         style="background-color: var(--app-card); color: var(--app-text);">
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h2 id="modal-title" class="font-display text-xl font-medium">Novo banner</h2>
            <button onclick="closeModal()" class="p-1 hover:opacity-70" style="color: var(--app-muted);">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-id">

            <div>
                <label class="admin-label">Imagem *</label>
                <div id="img-preview-wrap" class="mb-2 hidden rounded-xl overflow-hidden h-40" style="background-color: var(--app-bg);">
                    <img id="img-preview" src="" alt="" class="w-full h-full object-cover">
                </div>
                <input id="f-img-file" type="file" accept="image/*" required
                       class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold"
                       style="color: var(--app-muted);">
                <input type="hidden" id="f-imagem-url">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="admin-label">Título</label>
                    <input id="f-titulo" type="text" class="admin-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label">Descrição</label>
                    <textarea id="f-descricao" rows="2" class="admin-input resize-none"></textarea>
                </div>
                <div>
                    <label class="admin-label">Link URL</label>
                    <input id="f-link" type="url" placeholder="https://..." class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Ordem</label>
                    <input id="f-ordem" type="number" value="0" min="0" class="admin-input">
                </div>
            </div>

            <div class="border-t pt-4" style="border-color: var(--app-border);">
                <p class="text-[10px] tracking-[0.18em] uppercase font-bold mb-3" style="color: var(--app-muted);">Detalhes do evento (opcional)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="admin-label">Data/Hora do evento</label>
                        <input id="f-data-evento" type="datetime-local" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Local</label>
                        <input id="f-local" type="text" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Valor</label>
                        <input id="f-valor" type="text" placeholder="Ex: Gratuito, R$ 20,00" class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Vestimenta</label>
                        <input id="f-vestimenta" type="text" class="admin-input">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="admin-label">O que levar</label>
                        <textarea id="f-o-que-levar" rows="2" class="admin-input resize-none"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="admin-label">Link de inscrição</label>
                        <input id="f-inscricao" type="url" placeholder="https://..." class="admin-input">
                    </div>
                    <div>
                        <label class="admin-label">Prazo de inscrição</label>
                        <input id="f-data-inscricao" type="datetime-local" class="admin-input">
                        <p class="text-[11px] mt-1" style="color: var(--app-muted);">Após essa data o botão de inscrição é ocultado automaticamente</p>
                    </div>
                </div>
            </div>

            <!-- Notificações do evento (aparece só quando data_evento preenchida) -->
            <div id="notif-schedule-wrap" class="hidden border-t pt-4" style="border-color: var(--app-border);">
                <p class="text-[10px] tracking-[0.18em] uppercase font-bold mb-1" style="color: var(--app-muted);">
                    <i data-lucide="bell" class="w-3 h-3 inline -mt-0.5 mr-1"></i>
                    Notificações do evento
                </p>
                <p class="text-xs mb-3" style="color: var(--app-muted);">Quando enviar push para todos os membros sobre o evento:</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2" id="notif-timings"></div>
            </div>

            <!-- Notificações de prazo de inscrição (aparece quando data_inscricao preenchida) -->
            <div id="notif-insc-wrap" class="hidden border-t pt-4" style="border-color: var(--app-border);">
                <p class="text-[10px] tracking-[0.18em] uppercase font-bold mb-1" style="color: var(--app-muted);">
                    <i data-lucide="clock" class="w-3 h-3 inline -mt-0.5 mr-1"></i>
                    Notificações de prazo de inscrição
                </p>
                <p class="text-xs mb-3" style="color: var(--app-muted);">Quando alertar sobre o prazo de inscrição:</p>
                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2" id="notif-insc-timings"></div>
            </div>

            <div class="flex items-center gap-2">
                <input id="f-ativo" type="checkbox" class="w-4 h-4 rounded" style="accent-color: var(--app-primary);" checked>
                <label for="f-ativo" class="text-sm" style="color: var(--app-text);">Ativo (visível no carousel)</label>
            </div>
            <div id="form-error" class="hidden text-sm px-3 py-2 rounded-lg"
                 style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t" style="border-color: var(--app-border);">
            <button onclick="closeModal()" class="btn-ghost">Cancelar</button>
            <button id="save-btn" onclick="saveBanner()" class="btn-primary">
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
        <h3 class="font-display text-xl font-medium mb-1" style="color: var(--app-text);">Excluir banner</h3>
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

    const textFields = ['f-titulo','f-descricao','f-link','f-local','f-valor','f-vestimenta','f-o-que-levar','f-inscricao','f-data-inscricao'];

    function openModal() {
        document.getElementById('banner-modal').classList.remove('hidden');
        document.getElementById('modal-title').textContent = 'Novo banner';
        document.getElementById('f-ativo').checked = true;
        document.getElementById('f-ordem').value = '0';
        document.getElementById('form-error').classList.add('hidden');
        document.getElementById('img-preview-wrap').classList.add('hidden');
    }
    function closeModal() {
        document.getElementById('banner-modal').classList.add('hidden');
        textFields.forEach(id => { const el=document.getElementById(id); if(el)el.value=''; });
        document.getElementById('f-data-evento').value    = '';
        document.getElementById('f-data-inscricao').value = '';
        document.getElementById('f-imagem-url').value     = '';
        document.getElementById('f-img-file').value = '';
        document.getElementById('img-preview-wrap').classList.add('hidden');
        document.getElementById('edit-id').value = '';
        // Reset notification section
        const wrap = document.getElementById('notif-schedule-wrap');
        if (wrap) wrap.classList.add('hidden');
        const grid = document.getElementById('notif-timings');
        if (grid) grid.innerHTML = '';
    }

    const NOTIF_OPTIONS = [
        { value: 'now', label: 'Ao salvar (agora)' },
        { value: '14d', label: '2 semanas antes' },
        { value: '7d',  label: '1 semana antes' },
        { value: '3d',  label: '3 dias antes' },
        { value: '2d',  label: '2 dias antes' },
        { value: '1d',  label: '1 dia antes' },
        { value: '2h',  label: '2 horas antes' },
        { value: '1h',  label: '1 hora antes' },
        { value: '30m', label: '30 min antes' },
    ];

    const NOTIF_INSC_OPTIONS = [
        { value: 'insc_14d',   label: '2 semanas antes' },
        { value: 'insc_7d',    label: '1 semana antes' },
        { value: 'insc_3d',    label: '3 dias antes' },
        { value: 'insc_2d',    label: '2 dias antes' },
        { value: 'insc_1d',    label: '1 dia antes' },
        { value: 'insc_1h',    label: '1 hora antes' },
        { value: 'insc_close', label: 'No dia do prazo' },
    ];

    function buildCheckboxes(gridId, options, checkedValues, cssClass) {
        const grid = document.getElementById(gridId);
        if (!grid) return;
        grid.innerHTML = '';
        options.forEach(opt => {
            const label = document.createElement('label');
            label.className = 'flex items-center gap-2 text-sm cursor-pointer select-none';
            label.style.color = 'var(--app-text)';
            const isChecked = checkedValues.includes(opt.value) ? 'checked' : '';
            label.innerHTML = `<input type="checkbox" value="${opt.value}" class="${cssClass} w-4 h-4 rounded" style="accent-color:var(--app-primary);" ${isChecked}> ${opt.label}`;
            grid.appendChild(label);
        });
    }

    function updateNotifSection(checkedEvento=[], checkedInsc=[]) {
        const dataVal  = document.getElementById('f-data-evento').value;
        const dataInsc = document.getElementById('f-data-inscricao').value;
        const wrapEv   = document.getElementById('notif-schedule-wrap');
        const wrapInsc = document.getElementById('notif-insc-wrap');

        if (dataVal) {
            wrapEv.classList.remove('hidden');
            buildCheckboxes('notif-timings', NOTIF_OPTIONS, checkedEvento, 'notif-timing');
        } else {
            wrapEv.classList.add('hidden');
        }
        if (dataInsc) {
            wrapInsc.classList.remove('hidden');
            buildCheckboxes('notif-insc-timings', NOTIF_INSC_OPTIONS, checkedInsc, 'notif-insc-timing');
        } else {
            wrapInsc.classList.add('hidden');
        }
    }

    document.getElementById('f-data-evento').addEventListener('change', () => updateNotifSection());
    document.getElementById('f-data-inscricao').addEventListener('change', () => updateNotifSection());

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
        document.getElementById('modal-title').textContent = 'Editar banner';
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
            if (b.data_inscricao) {
                document.getElementById('f-data-inscricao').value = b.data_inscricao.replace(' ','T').substring(0,16);
            }
            // Load existing scheduled notification timings
            let checkedEvento = [], checkedInsc = [];
            try {
                const sr = await fetch(`../api/push-schedule.php?banner_id=${id}`, {headers:{'X-CSRF-TOKEN':CSRF}});
                const sd = await sr.json();
                (sd.timings || []).forEach(t => {
                    if (t.startsWith('insc_')) checkedInsc.push(t);
                    else checkedEvento.push(t);
                });
            } catch(_) {}
            if (b.data_evento) {
                document.getElementById('f-data-evento').value = b.data_evento.replace(' ','T').substring(0,16);
            }
            updateNotifSection(checkedEvento, checkedInsc);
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
        const dataEvento    = document.getElementById('f-data-evento').value;
        const dataInscricao = document.getElementById('f-data-inscricao').value;
        const payload = {
            titulo:         document.getElementById('f-titulo').value.trim(),
            descricao:      document.getElementById('f-descricao').value.trim(),
            imagem_url:     imagem,
            link_url:       document.getElementById('f-link').value.trim(),
            ordem:          parseInt(document.getElementById('f-ordem').value) || 0,
            ativo:          document.getElementById('f-ativo').checked ? 1 : 0,
            data_evento:    dataEvento    ? dataEvento.replace('T',' ')    : null,
            data_inscricao: dataInscricao ? dataInscricao.replace('T',' ') : null,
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
            const bannerId   = id ? parseInt(id) : (data.id || null);
            const timings    = [...document.querySelectorAll('.notif-timing:checked')].map(c => c.value);
            const timingsInsc = [...document.querySelectorAll('.notif-insc-timing:checked')].map(c => c.value);
            const allTimings = [...timings, ...timingsInsc];
            if (allTimings.length > 0) {
                fetch('../api/push-schedule.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({
                        banner_id:      bannerId,
                        titulo:         document.getElementById('f-titulo').value.trim(),
                        local_evento:   document.getElementById('f-local').value.trim(),
                        data_evento:    dataEvento    ? dataEvento.replace('T',' ')    : '',
                        data_inscricao: dataInscricao ? dataInscricao.replace('T',' ') : '',
                        timings:        allTimings,
                    }),
                }).then(r => r.json()).then(d => {
                    if (d.sent_now > 0) showToast(`Notificação enviada para ${d.sent_now} membro(s)!`);
                    else if (d.scheduled > 0) showToast(`${d.scheduled} notificação(ões) agendada(s)!`);
                }).catch(() => {});
            }
            closeModal();
            setTimeout(() => location.reload(), 800);
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }

    async function reorder(id, direction) {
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

<?php include __DIR__ . '/_admin_close.php'; ?>
