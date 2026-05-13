<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$sobre = db_row('SELECT * FROM pagina_sobre WHERE id = 1');
if (!$sobre) {
    $sobre = [
        'id' => 1, 'titulo' => '', 'subtitulo' => '', 'historia' => '',
        'missao' => '', 'visao' => '', 'valores' => '',
        'endereco' => '', 'telefone' => '', 'email' => '',
        'instagram' => '', 'facebook' => '', 'youtube' => '',
        'imagem_url' => null, 'galeria' => null,
    ];
}

$galeria = [];
if (!empty($sobre['galeria'])) {
    $galeria = is_string($sobre['galeria']) ? (json_decode($sobre['galeria'], true) ?? []) : $sobre['galeria'];
}

$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Sobre a Igreja</title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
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
        <span class="text-white font-semibold text-base">Sobre a Igreja</span>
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
        <div class="px-3 sm:px-4 md:px-8 py-4 sm:py-6 max-w-4xl mx-auto">

            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Sobre a Igreja</h1>
                    <p class="text-slate-500 text-sm mt-0.5">Edite as informações exibidas na página "Sobre"</p>
                </div>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>
            <div id="save-error" class="hidden mb-4 text-sm text-red-600 bg-red-50 px-4 py-3 rounded-xl border border-red-200"></div>

            <div class="space-y-6">

                <!-- Textos principais -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-4">
                    <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Textos Principais</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Título</label>
                            <input id="f-titulo" type="text" value="<?= h($sobre['titulo'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Subtítulo</label>
                            <input id="f-subtitulo" type="text" value="<?= h($sobre['subtitulo'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">História</label>
                            <textarea id="f-historia" rows="4" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"><?= h($sobre['historia'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Missão</label>
                            <textarea id="f-missao" rows="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"><?= h($sobre['missao'] ?? '') ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Visão</label>
                            <textarea id="f-visao" rows="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"><?= h($sobre['visao'] ?? '') ?></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Valores</label>
                            <textarea id="f-valores" rows="3" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-base focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"><?= h($sobre['valores'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Contato -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-4">
                    <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Contato e Redes Sociais</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Endereço</label>
                            <input id="f-endereco" type="text" value="<?= h($sobre['endereco'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Telefone</label>
                            <input id="f-telefone" type="text" value="<?= h($sobre['telefone'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">E-mail</label>
                            <input id="f-email" type="email" value="<?= h($sobre['email'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Instagram</label>
                            <input id="f-instagram" type="text" value="<?= h($sobre['instagram'] ?? '') ?>" placeholder="https://instagram.com/..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Facebook</label>
                            <input id="f-facebook" type="text" value="<?= h($sobre['facebook'] ?? '') ?>" placeholder="https://facebook.com/..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">YouTube</label>
                            <input id="f-youtube" type="text" value="<?= h($sobre['youtube'] ?? '') ?>" placeholder="https://youtube.com/..." class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>
                </div>

                <!-- Imagem principal -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-4">
                    <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Imagem Principal</h2>
                    <div id="img-preview-wrap" class="<?= empty($sobre['imagem_url']) ? 'hidden' : '' ?> mb-3 rounded-xl overflow-hidden h-48 bg-slate-100">
                        <img id="img-preview" src="<?= h($sobre['imagem_url'] ?? '') ?>" alt="" class="w-full h-full object-cover">
                    </div>
                    <input id="f-img-file" type="file" accept="image/*" class="text-xs text-slate-500 file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    <input type="hidden" id="f-imagem-url" value="<?= h($sobre['imagem_url'] ?? '') ?>">
                </div>

                <!-- Galeria -->
                <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-4">
                    <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Galeria de Fotos</h2>
                    <div id="galeria-grid" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 gap-2">
                        <?php foreach ($galeria as $i => $imgUrl): ?>
                        <div class="relative group aspect-square rounded-lg overflow-hidden bg-slate-100" id="gal-<?= $i ?>">
                            <img src="<?= h($imgUrl) ?>" class="w-full h-full object-cover">
                            <button onclick="removeGaleriaItem(<?= $i ?>)" class="absolute top-1 right-1 w-6 h-6 bg-red-600 text-white rounded-full text-xs flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <i data-lucide="x" class="w-3 h-3"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <label class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-blue-700 bg-blue-50 hover:bg-blue-100 rounded-lg cursor-pointer transition-colors">
                        <i data-lucide="image-plus" class="w-4 h-4"></i> Adicionar Fotos
                        <input id="f-galeria-files" type="file" accept="image/*" multiple class="hidden">
                    </label>
                </div>

                <!-- Save button -->
                <div class="flex justify-end">
                    <button id="save-btn" onclick="saveSobre()" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors shadow-sm">
                        <i data-lucide="save" class="w-4 h-4"></i> Salvar Alterações
                    </button>
                </div>

            </div>
        </div>
    </main>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const CSRF = '<?= h($csrf) ?>';

    // Galeria array (starts from PHP data)
    let galeriaData = <?= json_encode(array_values($galeria), JSON_UNESCAPED_UNICODE) ?>;

    document.getElementById('drawer-open')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.remove('hidden'));
    document.getElementById('drawer-close')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.add('hidden'));
    document.getElementById('drawer-backdrop')?.addEventListener('click', () => document.getElementById('drawer-overlay').classList.add('hidden'));

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3500);
    }

    // Main image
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

    // Gallery multi-upload
    document.getElementById('f-galeria-files').addEventListener('change', function() {
        const files = Array.from(this.files);
        let pending = files.length;
        files.forEach(file => {
            const reader = new FileReader();
            reader.onload = e => {
                galeriaData.push(e.target.result);
                renderGaleria();
                pending--;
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
            div.className = 'relative group aspect-square rounded-lg overflow-hidden bg-slate-100';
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
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg> Salvando...';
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
            telefone:   document.getElementById('f-telefone').value,
            email:      document.getElementById('f-email').value,
            instagram:  document.getElementById('f-instagram').value,
            facebook:   document.getElementById('f-facebook').value,
            youtube:    document.getElementById('f-youtube').value,
            imagem_url: document.getElementById('f-imagem-url').value || null,
            galeria:    galeriaData,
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
            btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="w-4 h-4"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Salvar Alterações';
        }
    }
</script>
</body>
</html>
