<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$csrf         = csrf_token();
$page_title   = 'Aparência — Painel Admin';
$page_label   = 'Aparência';
$current_page = basename($_SERVER['PHP_SELF']);

// Campos de cor agrupados por escopo — o que cada um afeta
$color_groups = [
    'Pública (home, eventos, ministérios, sobre, PGMs)' => [
        'bg'            => ['Fundo geral',                   'Cor de fundo de todas as páginas públicas e do painel.'],
        'header'        => ['Fundo do header',               'Barra superior das páginas públicas.'],
        'header_text'   => ['Texto do header',               'Logo + nome da igreja no header.'],
        'primary_color' => ['Cor primária',                  'Botões "Entrar", links, sidebar do admin, badges.'],
        'primary_text'  => ['Texto em botões primários',     'Texto sobre a cor primária. Precisa contraste alto.'],
        'card'          => ['Fundo dos cards',               'Cards de eventos, ministérios, formulários.'],
        'border_color'  => ['Cor das bordas',                'Linhas finas em cards e separadores.'],
        'accent'        => ['Cor de destaque (accent)',      'Botão "Entrar" no header, "Inscrever-se", badges Membros.'],
        'text_color'    => ['Texto principal',               'Títulos e conteúdo dos cards.'],
        'text_muted'    => ['Texto secundário',              'Legendas, datas, descrições curtas.'],
    ],
    'Login' => [
        'login_bg_color' => ['Fundo da tela de login', 'Cor sólida atrás do card de login (se sem imagem).'],
    ],
    'Cards de seção (atalhos da home) — ⚠ contraste obrigatório' => [
        'section_bg_color'   => ['Fundo dos cards de seção', 'Cor de fundo dos atalhos Eventos/Sobre/Ministério/PGMs. Deixe vazio para usar gradientes automáticos.'],
        'section_text_color' => ['Texto dos cards de seção', 'Texto e ícones sobre o fundo da seção. Precisa contraste >4.5 com o fundo.'],
    ],
];
$image_fields = [
    'logo_url'      => ['Logo da igreja',          'Aparece no header e no login.'],
    'login_bg_url'  => ['Imagem de fundo do login','Fica atrás do card. Sobrepõe a cor de fundo.'],
    'section_bg_url'=> ['Imagem de fundo das seções', 'Sobrepõe a cor de fundo dos atalhos da home.'],
];

$PRESETS = [
    ['nome'=>'Claro',    'bg'=>'#ffffff','header'=>'#166534','header_text'=>'#ffffff','primary_color'=>'#166534','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#e5e7eb','accent'=>'#86efac','text_color'=>'#111827','text_muted'=>'#6b7280','login_bg_color'=>'#166534','section_bg_color'=>'#166534','section_text_color'=>'#ffffff'],
    ['nome'=>'Dark',     'bg'=>'#0f172a','header'=>'#1e293b','header_text'=>'#f1f5f9','primary_color'=>'#1e293b','primary_text'=>'#f1f5f9','card'=>'#1e293b','border_color'=>'#334155','accent'=>'#38bdf8','text_color'=>'#f1f5f9','text_muted'=>'#94a3b8','login_bg_color'=>'#0f172a','section_bg_color'=>'#1e293b','section_text_color'=>'#f1f5f9'],
    ['nome'=>'Elegante', 'bg'=>'#fdf8f5','header'=>'#1c0505','header_text'=>'#f5e6e0','primary_color'=>'#7c1d1d','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#e8d5cc','accent'=>'#f59e0b','text_color'=>'#1c0505','text_muted'=>'#7c5c50','login_bg_color'=>'#7c1d1d','section_bg_color'=>'#7c1d1d','section_text_color'=>'#f5e6e0'],
    ['nome'=>'Oceano',   'bg'=>'#f0f9ff','header'=>'#0369a1','header_text'=>'#ffffff','primary_color'=>'#0369a1','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#bae6fd','accent'=>'#fbbf24','text_color'=>'#0c1445','text_muted'=>'#475569','login_bg_color'=>'#0369a1','section_bg_color'=>'#0369a1','section_text_color'=>'#ffffff'],
    ['nome'=>'Púrpura',  'bg'=>'#faf5ff','header'=>'#6d28d9','header_text'=>'#ffffff','primary_color'=>'#6d28d9','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#e9d5ff','accent'=>'#f59e0b','text_color'=>'#1e1b4b','text_muted'=>'#6b7280','login_bg_color'=>'#6d28d9','section_bg_color'=>'#6d28d9','section_text_color'=>'#ffffff'],
    ['nome'=>'Carvão',   'bg'=>'#f8fafc','header'=>'#334155','header_text'=>'#ffffff','primary_color'=>'#334155','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#e2e8f0','accent'=>'#10b981','text_color'=>'#0f172a','text_muted'=>'#64748b','login_bg_color'=>'#334155','section_bg_color'=>'#334155','section_text_color'=>'#ffffff'],
    ['nome'=>'Terra',    'bg'=>'#fffbf5','header'=>'#78350f','header_text'=>'#fffbeb','primary_color'=>'#78350f','primary_text'=>'#fffbeb','card'=>'#fffbf5','border_color'=>'#fde68a','accent'=>'#f59e0b','text_color'=>'#292524','text_muted'=>'#78716c','login_bg_color'=>'#78350f','section_bg_color'=>'#78350f','section_text_color'=>'#fffbeb'],
    ['nome'=>'Carmim',   'bg'=>'#fff5f5','header'=>'#9b1c1c','header_text'=>'#fff5f5','primary_color'=>'#9b1c1c','primary_text'=>'#ffffff','card'=>'#ffffff','border_color'=>'#fecaca','accent'=>'#fbbf24','text_color'=>'#1a0505','text_muted'=>'#7f1d1d','login_bg_color'=>'#9b1c1c','section_bg_color'=>'#9b1c1c','section_text_color'=>'#ffffff'],
];

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-6xl mx-auto">

    <div class="mb-7">
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Personalização</div>
        <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Aparência</h1>
        <p class="text-sm mt-1" style="color: var(--app-muted);">As cores aqui valem para <strong>todas</strong> as páginas (pública + painel). O contraste é validado antes de salvar.</p>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>
    <div id="save-error" class="hidden mb-4 text-sm px-4 py-3 rounded-xl"
         style="background-color: color-mix(in srgb, #DC2626 10%, transparent); color: #B91C1C; border: 1px solid color-mix(in srgb, #DC2626 24%, transparent);"></div>

    <!-- Temas predefinidos -->
    <div class="admin-card p-5 mb-6">
        <h2 class="font-display text-lg font-medium mb-0.5" style="color: var(--app-text);">Temas predefinidos</h2>
        <p class="text-xs mb-4" style="color: var(--app-muted);">Clique num tema para preencher todas as cores automaticamente. Você pode ajustar depois.</p>
        <div class="flex gap-3 overflow-x-auto pb-1 -mx-1 px-1" style="scrollbar-width: thin;">
            <?php foreach ($PRESETS as $p): ?>
            <button type="button"
                    onclick="applyPreset(<?= htmlspecialchars(json_encode($p, JSON_UNESCAPED_UNICODE), ENT_QUOTES) ?>)"
                    title="<?= h($p['nome']) ?>"
                    class="flex-shrink-0 rounded-xl overflow-hidden border text-left transition-all duration-200 hover:scale-105 hover:shadow-lg active:scale-100 focus:outline-none focus:ring-2"
                    style="width:108px; background:<?= h($p['bg']) ?>; border-color:<?= h($p['border_color']) ?>; focus-ring-color:<?= h($p['primary_color']) ?>;">
                <!-- Mini header -->
                <div class="px-2 py-1.5 flex items-center gap-1.5" style="background:<?= h($p['header']) ?>;">
                    <div class="w-3.5 h-3.5 rounded-md flex-shrink-0" style="background:rgba(255,255,255,0.3);"></div>
                    <span class="text-[9px] font-bold tracking-wide truncate" style="color:<?= h($p['header_text']) ?>;">
                        <?= h($p['nome']) ?>
                    </span>
                </div>
                <!-- Mini content -->
                <div class="px-2.5 pt-2 pb-2.5">
                    <!-- Fake card -->
                    <div class="rounded mb-1.5 px-1.5 py-1 border" style="background:<?= h($p['card']) ?>; border-color:<?= h($p['border_color']) ?>;">
                        <div class="h-1.5 rounded-full w-3/4 mb-1" style="background:<?= h($p['text_color']) ?>; opacity:.3;"></div>
                        <div class="h-1 rounded-full w-1/2" style="background:<?= h($p['text_muted']) ?>; opacity:.4;"></div>
                    </div>
                    <!-- Dots -->
                    <div class="flex items-center gap-1.5">
                        <div class="w-3.5 h-3.5 rounded-full border border-white/40 shadow-sm" style="background:<?= h($p['primary_color']) ?>;"></div>
                        <div class="w-3.5 h-3.5 rounded-full shadow-sm" style="background:<?= h($p['accent']) ?>;"></div>
                        <span class="text-[9px] font-semibold ml-auto" style="color:<?= h($p['text_muted']) ?>;"><?= h($p['nome']) ?></span>
                    </div>
                </div>
            </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">

        <!-- LEFT — form -->
        <div class="lg:col-span-2 space-y-5">

            <!-- Identification -->
            <div class="admin-card p-5 sm:p-6 space-y-4">
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Identificação</h2>
                <div>
                    <label class="admin-label">Nome da igreja</label>
                    <input id="f-nome-igreja" type="text" value="<?= h($tema['nome_igreja'] ?? '') ?>" class="admin-input">
                </div>
                <div class="flex items-center gap-2">
                    <input id="f-exibir-nome" type="checkbox" class="w-4 h-4 rounded" style="accent-color: var(--app-primary);" <?= !empty($tema['exibir_nome']) ? 'checked' : '' ?>>
                    <label for="f-exibir-nome" class="text-sm" style="color: var(--app-text);">Exibir nome da igreja no header</label>
                </div>
            </div>

            <!-- Color groups -->
            <?php foreach ($color_groups as $group => $fields):
                $isSection = str_contains($group, 'Cards de seção');
                $isLogin   = $group === 'Login';
                $badge = $isSection ? 'Seções' : ($isLogin ? 'Login' : 'Pública');
                $badgeColor = $isSection ? '#7A5615' : ($isLogin ? '#1E40AF' : 'var(--app-primary)');
                $badgeBg    = $isSection ? 'color-mix(in srgb, var(--app-accent) 25%, transparent)' :
                              ($isLogin  ? 'color-mix(in srgb, #1E40AF 12%, transparent)' :
                                           'color-mix(in srgb, var(--app-primary) 12%, transparent)');
            ?>
            <div class="admin-card p-5 sm:p-6">
                <div class="flex items-center gap-2 mb-4">
                    <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">
                        <?= h(explode(' (', $group)[0]) ?>
                    </h2>
                    <span class="text-[10px] font-bold tracking-wide px-2 py-0.5 rounded-full uppercase"
                          style="background-color: <?= $badgeBg ?>; color: <?= $badgeColor ?>;">
                        <?= h($badge) ?>
                    </span>
                </div>
                <?php if (str_contains($group, '(')): ?>
                <p class="text-xs mb-4" style="color: var(--app-muted);">
                    <?= h(trim(explode('(', $group, 2)[1] ?? '', ') ')) ?>
                </p>
                <?php endif; ?>

                <div class="space-y-3">
                <?php foreach ($fields as $key => [$label, $desc]):
                    $val = $tema[$key] ?? '#ffffff';
                ?>
                    <div class="flex items-start gap-3" data-color-field="<?= h($key) ?>">
                        <input id="f-<?= h($key) ?>"
                               type="color"
                               value="<?= h($val) ?>"
                               class="w-10 h-10 rounded-lg border p-0.5 cursor-pointer flex-shrink-0"
                               style="border-color: var(--app-border);"
                               oninput="updatePreview()">
                        <div class="flex-1 min-w-0">
                            <label for="f-<?= h($key) ?>" class="block text-sm font-semibold cursor-pointer" style="color: var(--app-text);">
                                <?= h($label) ?>
                            </label>
                            <p class="text-[11px] mt-0.5" style="color: var(--app-muted);"><?= h($desc) ?></p>
                        </div>
                        <span class="text-[10px] font-mono px-2 py-0.5 rounded flex-shrink-0 hidden sm:inline-block"
                              style="background-color: var(--app-bg); color: var(--app-muted);"
                              id="hex-<?= h($key) ?>"><?= h($val) ?></span>
                    </div>
                <?php endforeach; ?>
                </div>

                <?php if ($isSection): ?>
                <!-- Contrast warning -->
                <div id="contrast-warning" class="hidden mt-4 p-3 rounded-xl flex items-start gap-3"
                     style="background-color: color-mix(in srgb, #DC2626 8%, transparent); border: 1px solid color-mix(in srgb, #DC2626 22%, transparent);">
                    <i data-lucide="alert-triangle" class="w-5 h-5 flex-shrink-0 mt-0.5" style="color: #B91C1C;"></i>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold" style="color: #B91C1C;">Contraste baixo</p>
                        <p class="text-[11px] mt-0.5" style="color: #7F1D1D;">
                            Razão de contraste: <strong id="contrast-ratio">—</strong> · mínimo recomendado: 4.5.
                            Os textos dos cards podem ficar ilegíveis.
                        </p>
                    </div>
                </div>
                <div id="contrast-ok" class="hidden mt-4 p-3 rounded-xl flex items-start gap-3"
                     style="background-color: color-mix(in srgb, #10B981 10%, transparent); border: 1px solid color-mix(in srgb, #10B981 24%, transparent);">
                    <i data-lucide="check-circle" class="w-5 h-5 flex-shrink-0 mt-0.5" style="color: #047857;"></i>
                    <p class="text-sm" style="color: #065F46;">Contraste OK: <strong id="contrast-ratio-ok">—</strong></p>
                </div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>

            <!-- Images -->
            <div class="admin-card p-5 sm:p-6 space-y-5">
                <h2 class="font-display text-lg font-medium" style="color: var(--app-text);">Imagens</h2>
                <?php foreach ($image_fields as $key => [$label, $desc]): ?>
                <div>
                    <label class="admin-label"><?= h($label) ?></label>
                    <p class="text-[11px] mb-2" style="color: var(--app-muted);"><?= h($desc) ?></p>
                    <div id="prev-<?= h($key) ?>" class="<?= empty($tema[$key]) ? 'hidden' : '' ?> mb-2 h-24 rounded-xl overflow-hidden" style="background-color: var(--app-bg);">
                        <img src="<?= h($tema[$key] ?? '') ?>" class="w-full h-full object-cover" alt="<?= h($label) ?>">
                    </div>
                    <input id="file-<?= h($key) ?>" data-field="<?= h($key) ?>" type="file" accept="image/*"
                           class="text-xs file:mr-2 file:px-3 file:py-1.5 file:rounded-lg file:border-0 file:text-xs file:font-semibold"
                           style="color: var(--app-muted);">
                    <input type="hidden" id="f-<?= h($key) ?>" value="<?= h($tema[$key] ?? '') ?>">
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Save -->
            <div class="flex justify-end">
                <button id="save-btn" onclick="saveTema()" class="btn-primary">
                    <i data-lucide="save" class="w-4 h-4"></i> Salvar aparência
                </button>
            </div>

        </div>

        <!-- RIGHT — live preview -->
        <div class="lg:col-span-1">
            <div class="sticky top-4 space-y-3">
                <div class="admin-card p-5">
                    <h2 class="font-display text-lg font-medium mb-4" style="color: var(--app-text);">Pré-visualização</h2>

                    <!-- Mini header -->
                    <div class="text-[10px] uppercase tracking-wider font-semibold mb-1" style="color: var(--app-muted);">Header público</div>
                    <div id="prev-header" class="rounded-xl p-3 mb-4 flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-white/95 flex items-center justify-center">
                            <i data-lucide="church" class="w-4 h-4" style="color: var(--app-primary);"></i>
                        </div>
                        <span id="prev-nome" class="font-display text-sm italic"></span>
                        <span id="prev-btn-mini" class="ml-auto text-[10px] font-semibold px-2.5 py-1 rounded-full">Entrar</span>
                    </div>

                    <!-- Section card mini -->
                    <div class="text-[10px] uppercase tracking-wider font-semibold mb-1" style="color: var(--app-muted);">Card de seção</div>
                    <div id="prev-section" class="rounded-xl p-3 mb-4 flex flex-col items-center justify-center text-center aspect-[2/1]">
                        <i data-lucide="calendar" class="w-6 h-6 mb-1"></i>
                        <span class="font-display text-sm">Eventos</span>
                    </div>

                    <!-- Card normal -->
                    <div class="text-[10px] uppercase tracking-wider font-semibold mb-1" style="color: var(--app-muted);">Card normal</div>
                    <div id="prev-card" class="rounded-xl p-3 mb-4 border">
                        <p id="prev-card-text" class="font-display text-base mb-1">Card de exemplo</p>
                        <p id="prev-card-muted" class="text-xs">Texto secundário aqui.</p>
                    </div>

                    <!-- Primary button -->
                    <div class="text-[10px] uppercase tracking-wider font-semibold mb-1" style="color: var(--app-muted);">Botão primário</div>
                    <button id="prev-btn" class="w-full px-4 py-2 rounded-xl text-sm font-semibold mb-2">Salvar</button>

                    <!-- Accent -->
                    <div class="flex items-center gap-2 mt-3">
                        <div id="prev-accent" class="w-6 h-6 rounded-full" style="border: 1px solid var(--app-border);"></div>
                        <span class="text-xs" style="color: var(--app-muted);">Cor de destaque</span>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
    const CSRF = '<?= h($csrf) ?>';
    const get  = id => document.getElementById(id)?.value || '';

    function applyPreset(p) {
        const fields = ['bg','header','header_text','primary_color','primary_text',
                        'card','border_color','accent','text_color','text_muted',
                        'login_bg_color','section_bg_color','section_text_color'];
        fields.forEach(key => {
            const el = document.getElementById('f-' + key);
            if (el && p[key]) el.value = p[key];
        });
        if (p.nome_igreja) document.getElementById('f-nome-igreja').value = p.nome_igreja;
        updatePreview();
    }

    function showToast(msg, type='success') {
        const t = document.getElementById('toast');
        t.textContent = msg;
        t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type==='success'?'bg-green-600':'bg-red-600'}`;
        t.classList.remove('hidden');
        setTimeout(() => t.classList.add('hidden'), 3000);
    }

    // ── WCAG contrast ratio ──────────────────────────────────────
    function hexToRgb(hex) {
        const m = hex.replace('#','').match(/^([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i);
        if (!m) return null;
        return [parseInt(m[1],16), parseInt(m[2],16), parseInt(m[3],16)];
    }
    function luminance(rgb) {
        const [r,g,b] = rgb.map(v => {
            v /= 255;
            return v <= 0.03928 ? v/12.92 : Math.pow((v+0.055)/1.055, 2.4);
        });
        return 0.2126*r + 0.7152*g + 0.0722*b;
    }
    function contrastRatio(hex1, hex2) {
        const r1 = hexToRgb(hex1), r2 = hexToRgb(hex2);
        if (!r1 || !r2) return null;
        const l1 = luminance(r1), l2 = luminance(r2);
        const lighter = Math.max(l1,l2), darker = Math.min(l1,l2);
        return (lighter + 0.05) / (darker + 0.05);
    }

    function updatePreview() {
        // Update hex chips
        document.querySelectorAll('[data-color-field]').forEach(el => {
            const key = el.dataset.colorField;
            const val = get(`f-${key}`);
            const chip = document.getElementById(`hex-${key}`);
            if (chip) chip.textContent = val.toUpperCase();
        });

        // Header
        const hdr = document.getElementById('prev-header');
        hdr.style.backgroundColor = get('f-header');
        const nomeEl = document.getElementById('prev-nome');
        nomeEl.textContent = document.getElementById('f-nome-igreja').value || 'Nome da Igreja';
        nomeEl.style.color = get('f-header_text');
        const btnMini = document.getElementById('prev-btn-mini');
        btnMini.style.backgroundColor = get('f-accent');
        btnMini.style.color = '#1A1A1A';

        // Section card (with contrast check)
        const sectionBg = get('f-section_bg_color') || get('f-primary_color');
        const sectionFg = get('f-section_text_color') || '#fff';
        const sec = document.getElementById('prev-section');
        sec.style.backgroundColor = sectionBg;
        sec.style.color = sectionFg;

        // Card normal
        const card = document.getElementById('prev-card');
        card.style.backgroundColor = get('f-card');
        card.style.borderColor = get('f-border_color');
        document.getElementById('prev-card-text').style.color = get('f-text_color');
        document.getElementById('prev-card-muted').style.color = get('f-text_muted');

        // Primary button
        const btn = document.getElementById('prev-btn');
        btn.style.backgroundColor = get('f-primary_color');
        btn.style.color = get('f-primary_text');

        // Accent dot
        document.getElementById('prev-accent').style.backgroundColor = get('f-accent');

        // Contrast validation for section colors
        const ratio = contrastRatio(sectionBg, sectionFg);
        const warn = document.getElementById('contrast-warning');
        const ok   = document.getElementById('contrast-ok');
        if (warn && ok) {
            if (ratio == null) {
                warn.classList.add('hidden'); ok.classList.add('hidden');
            } else if (ratio < 4.5) {
                document.getElementById('contrast-ratio').textContent = ratio.toFixed(2);
                warn.classList.remove('hidden'); ok.classList.add('hidden');
            } else {
                document.getElementById('contrast-ratio-ok').textContent = ratio.toFixed(2);
                ok.classList.remove('hidden'); warn.classList.add('hidden');
            }
        }
        if (window.lucide) lucide.createIcons();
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

    document.getElementById('f-nome-igreja').addEventListener('input', updatePreview);
    document.querySelectorAll('input[type="color"]').forEach(el => el.addEventListener('input', updatePreview));

    // Init
    setTimeout(updatePreview, 50);

    async function saveTema() {
        const btn = document.getElementById('save-btn');
        btn.disabled = true;
        const errEl = document.getElementById('save-error');
        errEl.classList.add('hidden');

        // Pre-flight contrast check on section colors
        const sectionBg = get('f-section_bg_color');
        const sectionFg = get('f-section_text_color');
        if (sectionBg && sectionFg) {
            const r = contrastRatio(sectionBg, sectionFg);
            if (r && r < 3) {
                if (!confirm(`Atenção: o contraste dos cards de seção é muito baixo (${r.toFixed(2)}). O texto pode ficar invisível. Deseja salvar mesmo assim?`)) {
                    btn.disabled = false;
                    return;
                }
            }
        }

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

<?php include __DIR__ . '/_admin_close.php'; ?>
