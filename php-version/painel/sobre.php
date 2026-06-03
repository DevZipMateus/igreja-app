<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_admin_uid = get_admin_unidade_id($user) ?? 1;
$sobre = db_row('SELECT * FROM pagina_sobre WHERE unidade_id = ?', [$_admin_uid]);
if (!$sobre) {
    $sobre = [
        'id' => 1, 'titulo' => '', 'subtitulo' => '', 'historia' => '',
        'missao' => '', 'visao' => '', 'valores' => '',
        'endereco' => '', 'telefone' => '', 'email' => '',
        'instagram' => '', 'facebook' => '', 'youtube' => '',
        'imagem_url' => null, 'galeria' => null, 'pastores_json' => null,
    ];
}

$galeria  = [];
if (!empty($sobre['galeria'])) {
    $galeria = is_string($sobre['galeria']) ? (json_decode($sobre['galeria'], true) ?? []) : $sobre['galeria'];
}

$pastores = [];
if (!empty($sobre['pastores_json'])) {
    $pastores = is_string($sobre['pastores_json']) ? (json_decode($sobre['pastores_json'], true) ?? []) : $sobre['pastores_json'];
}

$csrf         = csrf_token();
$page_title   = 'Sobre a Igreja — Painel Admin';
$page_label   = 'Sobre a Igreja';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-4xl mx-auto">

    <div class="mb-7">
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Conteúdo</div>
        <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Sobre a igreja</h1>
        <p class="text-sm mt-1" style="color: var(--app-muted);">Edite as informações exibidas na página pública "Sobre".</p>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>
    <div id="save-error" class="hidden mb-4 text-sm px-4 py-3 rounded-xl"
         style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>

    <div class="space-y-5">

        <!-- Textos principais -->
        <div class="admin-card p-6 space-y-4">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Textos principais</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="admin-label">Título</label>
                    <input id="f-titulo" type="text" value="<?= h($sobre['titulo'] ?? '') ?>" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Subtítulo</label>
                    <input id="f-subtitulo" type="text" value="<?= h($sobre['subtitulo'] ?? '') ?>" class="admin-input">
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label">História</label>
                    <textarea id="f-historia" rows="4" class="admin-input resize-none"><?= h($sobre['historia'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="admin-label">Missão</label>
                    <textarea id="f-missao" rows="3" class="admin-input resize-none"><?= h($sobre['missao'] ?? '') ?></textarea>
                </div>
                <div>
                    <label class="admin-label">Visão</label>
                    <textarea id="f-visao" rows="3" class="admin-input resize-none"><?= h($sobre['visao'] ?? '') ?></textarea>
                </div>
                <div class="sm:col-span-2">
                    <label class="admin-label">Valores</label>
                    <textarea id="f-valores" rows="3" class="admin-input resize-none"><?= h($sobre['valores'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <!-- Pastores / Líderes -->
        <div class="admin-card p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Pastores e Líderes</h2>
                <button type="button" onclick="addPastor()" class="btn-primary !py-1.5 !px-3 text-xs">
                    <i data-lucide="plus" class="w-3.5 h-3.5"></i> Adicionar
                </button>
            </div>
            <p class="text-xs" style="color: var(--app-muted);">Aparecem no topo da página Sobre com botão de WhatsApp.</p>
            <div id="pastores-list" class="space-y-3">
                <?php foreach ($pastores as $i => $p): ?>
                <div class="pastor-row flex items-center gap-2">
                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text" placeholder="Nome (ex: Pr. João Silva)" value="<?= h($p['nome'] ?? '') ?>"
                               class="admin-input pastor-nome">
                        <input type="text" placeholder="WhatsApp (ex: 55 27 99999-9999)" value="<?= h($p['telefone'] ?? '') ?>"
                               class="admin-input pastor-tel">
                    </div>
                    <button type="button" onclick="this.closest('.pastor-row').remove()"
                            class="p-2 rounded-lg hover:bg-red-50 flex-shrink-0" style="color: #DC2626;">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if (empty($pastores)): ?>
            <p id="pastores-empty" class="text-sm text-center py-3" style="color: var(--app-muted);">Nenhum pastor adicionado.</p>
            <?php endif; ?>
        </div>

        <!-- Contato -->
        <div class="admin-card p-6 space-y-4">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Contato e redes sociais</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <label class="admin-label">Endereço</label>
                    <input id="f-endereco" type="text" value="<?= h($sobre['endereco'] ?? '') ?>" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">WhatsApp da Igreja <span class="text-[10px] font-normal ml-1" style="color:var(--app-primary);">← aparece no botão do login</span></label>
                    <input id="f-whatsapp" type="text" value="<?= h($sobre['whatsapp'] ?? '') ?>" placeholder="Ex: 5527999999999 (só números)" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Telefone</label>
                    <input id="f-telefone" type="text" value="<?= h($sobre['telefone'] ?? '') ?>" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">E-mail</label>
                    <input id="f-email" type="email" value="<?= h($sobre['email'] ?? '') ?>" class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Instagram</label>
                    <input id="f-instagram" type="text" value="<?= h($sobre['instagram'] ?? '') ?>" placeholder="https://instagram.com/..." class="admin-input">
                </div>
                <div>
                    <label class="admin-label">Facebook</label>
                    <input id="f-facebook" type="text" value="<?= h($sobre['facebook'] ?? '') ?>" placeholder="https://facebook.com/..." class="admin-input">
                </div>
                <div>
                    <label class="admin-label">YouTube</label>
                    <input id="f-youtube" type="text" value="<?= h($sobre['youtube'] ?? '') ?>" placeholder="https://youtube.com/..." class="admin-input">
                </div>
            </div>
        </div>

        <!-- Imagem principal -->
        <div class="admin-card p-6 space-y-4">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Imagem principal</h2>
            <div id="img-preview-wrap" class="<?= empty($sobre['imagem_url']) ? 'hidden' : '' ?> mb-3 rounded-xl overflow-hidden h-48" style="background-color: var(--app-bg);">
                <img id="img-preview" src="<?= h($sobre['imagem_url'] ?? '') ?>" alt="" class="w-full h-full object-cover">
            </div>
            <input id="f-img-file" type="file" accept="image/*"
                   class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold"
                   style="color: var(--app-muted);">
            <input type="hidden" id="f-imagem-url" value="<?= h($sobre['imagem_url'] ?? '') ?>">
        </div>

        <!-- Galeria -->
        <div class="admin-card p-6 space-y-4">
            <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Galeria de fotos</h2>
            <div id="galeria-grid" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2">
                <?php foreach ($galeria as $i => $imgUrl): ?>
                <div class="relative group aspect-square rounded-lg overflow-hidden" id="gal-<?= $i ?>" style="background-color: var(--app-bg);">
                    <img src="<?= h($imgUrl) ?>" class="w-full h-full object-cover">
                    <button onclick="removeGaleriaItem(<?= $i ?>)" class="absolute top-1 right-1 w-6 h-6 bg-red-600 text-white rounded-full text-xs flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                        <i data-lucide="x" class="w-3 h-3"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
            <label class="btn-ghost inline-flex cursor-pointer">
                <i data-lucide="image-plus" class="w-4 h-4"></i> Adicionar fotos
                <input id="f-galeria-files" type="file" accept="image/*" multiple class="hidden">
            </label>
        </div>

        <div class="flex justify-end">
            <button id="save-btn" onclick="saveSobre()" class="btn-primary">
                <i data-lucide="save" class="w-4 h-4"></i> Salvar alterações
            </button>
        </div>

    </div>

</div>

<script>
    const CSRF = '<?= h($csrf) ?>';
    let galeriaData = <?= json_encode(array_values($galeria), JSON_UNESCAPED_UNICODE) ?>;

    function addPastor(nome = '', tel = '') {
        const empty = document.getElementById('pastores-empty');
        if (empty) empty.remove();
        const row = document.createElement('div');
        row.className = 'pastor-row flex items-center gap-2';
        row.innerHTML = `
            <div class="flex-1 grid grid-cols-1 sm:grid-cols-2 gap-2">
                <input type="text" placeholder="Nome (ex: Pr. João Silva)" value="${nome}"
                       class="admin-input pastor-nome">
                <input type="text" placeholder="WhatsApp (ex: 55 27 99999-9999)" value="${tel}"
                       class="admin-input pastor-tel">
            </div>
            <button type="button" onclick="this.closest('.pastor-row').remove()"
                    class="p-2 rounded-lg hover:bg-red-50 flex-shrink-0" style="color: #DC2626;">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
            </button>`;
        document.getElementById('pastores-list').appendChild(row);
    }

    function getPastoresJson() {
        return Array.from(document.querySelectorAll('.pastor-row')).map(row => ({
            nome:     row.querySelector('.pastor-nome').value.trim(),
            telefone: row.querySelector('.pastor-tel').value.trim(),
        })).filter(p => p.nome || p.telefone);
    }

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3500);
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

    document.getElementById('f-galeria-files').addEventListener('change', function() {
        const files = Array.from(this.files);
        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                galeriaData.push(e.target.result);
                renderGaleria();
            };
            reader.readAsDataURL(file);
        });
        this.value = '';
    });

    function removeGaleriaItem(idx) {
        galeriaData.splice(idx, 1);
        renderGaleria();
    }

    function renderGaleria() {
        const grid = document.getElementById('galeria-grid');
        grid.innerHTML = '';
        galeriaData.forEach((url, i) => {
            const div = document.createElement('div');
            div.className = 'relative group aspect-square rounded-lg overflow-hidden';
            div.style.backgroundColor = 'var(--app-bg)';
            div.id = `gal-${i}`;
            div.innerHTML = `
                <img src="${url}" class="w-full h-full object-cover">
                <button onclick="removeGaleriaItem(${i})" class="absolute top-1 right-1 w-6 h-6 bg-red-600 text-white rounded-full text-xs flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                    <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>`;
            grid.appendChild(div);
        });
    }

    async function saveSobre() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('save-error');
        errEl.classList.add('hidden');

        const payload = {
            titulo:     document.getElementById('f-titulo').value,
            subtitulo:  document.getElementById('f-subtitulo').value,
            historia:   document.getElementById('f-historia').value,
            missao:     document.getElementById('f-missao').value,
            visao:      document.getElementById('f-visao').value,
            valores:    document.getElementById('f-valores').value,
            endereco:   document.getElementById('f-endereco').value,
            whatsapp:   document.getElementById('f-whatsapp').value.replace(/\D/g, '') || null,
            telefone:   document.getElementById('f-telefone').value,
            email:      document.getElementById('f-email').value,
            instagram:  document.getElementById('f-instagram').value,
            facebook:   document.getElementById('f-facebook').value,
            youtube:    document.getElementById('f-youtube').value,
            imagem_url:    document.getElementById('f-imagem-url').value || null,
            galeria:       galeriaData,
            pastores_json: getPastoresJson(),
        };
        try {
            const r = await fetch('../api/sobre.php', {
                method:'PUT',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify(payload)
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast('Informações salvas com sucesso!');
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally {
            btn.disabled = false;
        }
    }
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
