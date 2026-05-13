<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$current_page = basename($_SERVER['PHP_SELF']);
$csrf         = csrf_token();

$color_fields = [
    'bg'                 => 'Fundo geral',
    'header'             => 'Fundo do header',
    'header_text'        => 'Texto do header',
    'primary_color'      => 'Cor primária',
    'primary_text'       => 'Texto em botões primários',
    'card'               => 'Fundo dos cards',
    'border_color'       => 'Cor das bordas',
    'accent'             => 'Cor de destaque (accent)',
    'text_color'         => 'Cor do texto principal',
    'text_muted'         => 'Texto secundário',
    'login_bg_color'     => 'Fundo da tela de login',
    'section_bg_color'   => 'Fundo das seções',
    'section_text_color' => 'Texto das seções',
];
$image_fields = [
    'logo_url'      => 'Logo da Igreja',
    'login_bg_url'  => 'Imagem de fundo do Login',
    'section_bg_url'=> 'Imagem de fundo das Seções',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Admin — Aparência</title>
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
        <span class="text-white font-semibold text-base">Aparência</span>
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

            <div class="mb-6">
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800">Aparência</h1>
                <p class="text-slate-500 text-sm mt-0.5">Personalize as cores, logo e imagens do aplicativo</p>
            </div>

            <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>
            <div id="save-error" class="hidden mb-4 text-sm text-red-600 bg-red-50 px-4 py-3 rounded-xl border border-red-200"></div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left: form -->
                <div class="lg:col-span-2 space-y-6">

                    <!-- Igreja name -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-4">
                        <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Identificação</h2>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Nome da Igreja</label>
                            <input id="f-nome-igreja" type="text" value="<?= h($tema['nome_igreja'] ?? '') ?>" class="w-full border border-slate-200 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        </div>
                        <div class="flex items-center gap-2">
                            <input id="f-exibir-nome" type="checkbox" class="w-4 h-4 rounded accent-blue-600" <?= !empty($tema['exibir_nome']) ? 'checked' : '' ?>>
                            <label for="f-exibir-nome" class="text-sm text-slate-600">Exibir nome da igreja no header</label>
                        </div>
                    </div>

                    <!-- Colors -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6">
                        <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide mb-4">Cores</h2>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($color_fields as $key => $label): ?>
                            <div class="flex items-center gap-3">
                                <input id="f-<?= h($key) ?>"
                                       type="color"
                                       value="<?= h($tema[$key] ?? '#ffffff') ?>"
                                       class="w-10 h-10 rounded-lg border border-slate-200 p-0.5 cursor-pointer flex-shrink-0"
                                       oninput="updatePreview()">
                                <label for="f-<?= h($key) ?>" class="text-sm text-slate-600 cursor-pointer"><?= h($label) ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Images -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 space-y-6">
                        <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide">Imagens</h2>
                        <?php foreach ($image_fields as $key => $label): ?>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-2"><?= h($label) ?></label>
                            <?php if (!empty($tema[$key])): ?>
                            <div id="prev-<?= h($key) ?>" class="mb-2 h-24 rounded-xl overflow-hidden bg-slate-100">
                                <img src="<?= h($tema[$key]) ?>" class="w-full h-full object-cover" alt="<?= h($label) ?>">
                            </div>
                            <?php else: ?>
                            <div id="prev-<?= h($key) ?>" class="mb-2 h-24 rounded-xl overflow-hidden bg-slate-100 hidden">
                                <img src="" class="w-full h-full object-cover" alt="">
                            </div>
                            <?php endif; ?>
                            <input id="file-<?= h($key) ?>"
                                   data-field="<?= h($key) ?>"
                                   type="file" accept="image/*"
                                   class="text-xs text-slate-500 file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                            <input type="hidden" id="f-<?= h($key) ?>" value="<?= h($tema[$key] ?? '') ?>">
                        </div>
                        <?php endforeach; ?>
                    </div>

                </div>

                <!-- Right: live preview -->
                <div class="lg:col-span-1">
                    <div class="sticky top-4">
                        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-5">
                            <h2 class="font-semibold text-slate-700 text-sm uppercase tracking-wide mb-4">Pré-visualização</h2>
                            <!-- Mini header preview -->
                            <div id="prev-header" class="rounded-xl p-3 mb-3 flex items-center gap-2">
                                <div class="w-8 h-8 rounded-full bg-white/20 flex items-center justify-center">
                                    <i data-lucide="church" class="w-4 h-4 text-white"></i>
                                </div>
                                <span id="prev-nome" class="font-bold text-sm"></span>
                            </div>
                            <!-- Button preview -->
                            <div class="mb-3">
                                <p class="text-xs text-slate-500 mb-1">Botão primário</p>
                                <button id="prev-btn" class="px-4 py-2 rounded-lg text-sm font-semibold w-full">Entrar</button>
                            </div>
                            <!-- Card preview -->
                            <div id="prev-card" class="rounded-xl p-4 border">
                                <p id="prev-card-text" class="text-sm font-medium mb-1">Card de exemplo</p>
                                <p id="prev-card-muted" class="text-xs">Texto secundário aqui</p>
                            </div>
                            <div class="mt-3 flex items-center gap-2">
                                <div id="prev-accent" class="w-6 h-6 rounded-full border border-slate-200"></div>
                                <span class="text-xs text-slate-500">Cor de destaque</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Save -->
            <div class="flex justify-end mt-6">
                <button id="save-btn" onclick="saveTema()" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-semibold text-white bg-blue-700 hover:bg-blue-800 transition-colors shadow-sm">
                    <i data-lucide="save" class="w-4 h-4"></i> Salvar Aparência
                </button>
            </div>

        </div>
    </main>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const CSRF = '<?= h($csrf) ?>';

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

    function updatePreview() {
        const get = id => document.getElementById(id)?.value || '';

        // Header
        const hdr = document.getElementById('prev-header');
        hdr.style.backgroundColor = get('f-header');
        const nomeEl = document.getElementById('prev-nome');
        nomeEl.textContent = document.getElementById('f-nome-igreja').value || 'Nome da Igreja';
        nomeEl.style.color = get('f-header_text');

        // Button
        const btn = document.getElementById('prev-btn');
        btn.style.backgroundColor = get('f-primary_color');
        btn.style.color = get('f-primary_text');

        // Card
        const card = document.getElementById('prev-card');
        card.style.backgroundColor = get('f-card');
        card.style.borderColor = get('f-border_color');
        document.getElementById('prev-card-text').style.color = get('f-text_color');
        document.getElementById('prev-card-muted').style.color = get('f-text_muted');

        // Accent
        document.getElementById('prev-accent').style.backgroundColor = get('f-accent');
    }

    // Image file inputs
    document.querySelectorAll('input[type="file"][data-field]').forEach(input => {
        input.addEventListener('change', function() {
            const field = this.dataset.field;
            const file = this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = e => {
                document.getElementById(`f-${field}`).value = e.target.result;
                const prevWrap = document.getElementById(`prev-${field}`);
                if (prevWrap) {
                    prevWrap.querySelector('img').src = e.target.result;
                    prevWrap.classList.remove('hidden');
                }
            };
            reader.readAsDataURL(file);
        });
    });

    // Nome field updates preview
    document.getElementById('f-nome-igreja').addEventListener('input', updatePreview);
    document.querySelectorAll('input[type="color"]').forEach(el => el.addEventListener('input', updatePreview));

    // Init preview
    updatePreview();

    async function saveTema() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('save-error');
        errEl.classList.add('hidden');

        const get = id => document.getElementById(id)?.value || '';

        const payload = {
            bg:                  get('f-bg'),
            header:              get('f-header'),
            header_text:         get('f-header_text'),
            primary_color:       get('f-primary_color'),
            primary_text:        get('f-primary_text'),
            card:                get('f-card'),
            border_color:        get('f-border_color'),
            accent:              get('f-accent'),
            text_color:          get('f-text_color'),
            text_muted:          get('f-text_muted'),
            login_bg_color:      get('f-login_bg_color'),
            section_bg_color:    get('f-section_bg_color'),
            section_text_color:  get('f-section_text_color'),
            nome_igreja:         get('f-nome-igreja'),
            exibir_nome:         document.getElementById('f-exibir-nome').checked ? 1 : 0,
            logo_url:            get('f-logo_url') || null,
            login_bg_url:        get('f-login_bg_url') || null,
            section_bg_url:      get('f-section_bg_url') || null,
        };
        try {
            const r = await fetch('../api/tema.php', {
                method:'PUT',
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':CSRF},
                body: JSON.stringify(payload)
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error || 'Erro ao salvar.');
            showToast('Aparência salva com sucesso!');
        } catch(e) {
            errEl.textContent = e.message;
            errEl.classList.remove('hidden');
        } finally { btn.disabled = false; }
    }
</script>
</body>
</html>
