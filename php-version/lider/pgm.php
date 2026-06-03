<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_lider();
$tema = get_tema();

$is_admin = $user['role'] === 'admin_master';

if ($is_admin) {
    $pgms = db_query(
        'SELECT p.*, u.nome_completo AS lider_usuario_nome, u.login AS lider_usuario_login
         FROM pgms p
         LEFT JOIN users u ON p.lider_user_id = u.id
         ORDER BY p.nome_grupo'
    );
} else {
    $pgms = db_query(
        'SELECT * FROM pgms WHERE lider_user_id = ? ORDER BY nome_grupo',
        [$user['id']]
    );
    if (empty($pgms)) {
        header('Location: ' . BASE_URL . '/lider/index.php');
        exit;
    }
}

$dias_semana  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
$nome_exibido = $tema['nome_igreja'] ?? APP_NAME;
$csrf         = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu PGM — <?= h($nome_exibido) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --app-bg:     #ffffff;
            --app-card:   #ffffff;
            --app-text:   #111827;
            --app-muted:  #6b7280;
            --app-border: #e5e7eb;
        }
        @keyframes fadeIn  { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-backdrop { animation: fadeIn 0.2s ease; }
        .modal-box      { animation: slideUp 0.25s ease; }
        @keyframes slideInLeft { from { transform: translateX(-100%); } to { transform: translateX(0); } }
        .sidebar-enter { animation: slideInLeft 0.25s ease; }
        #toast { transition: opacity 0.3s ease, transform 0.3s ease; }
    </style>
</head>
<body class="min-h-screen flex" style="background-color: var(--app-bg); color: var(--app-text);">

<!-- Mobile overlay -->
<div id="mobile-overlay" class="fixed inset-0 z-30 bg-black/50 hidden md:hidden" onclick="closeSidebar()"></div>

<!-- ═══ SIDEBAR ════════════════════════════════════════════════════════════ -->
<aside id="sidebar"
       class="fixed top-0 left-0 bottom-0 w-64 z-40 flex flex-col border-r
              -translate-x-full md:translate-x-0 transition-transform duration-300"
       style="background-color: var(--app-card); border-color: var(--app-border);">

    <div class="px-5 py-5 border-b flex-shrink-0" style="border-color: var(--app-border);">
        <p class="text-[10px] uppercase tracking-widest font-semibold mb-0.5" style="color: var(--app-muted);">
            <?= h($nome_exibido) ?>
        </p>
        <h1 class="text-base font-bold leading-tight" style="color: var(--app-primary);">Área do Líder</h1>
        <div class="flex items-center gap-2 mt-3">
            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold flex-shrink-0"
                 style="background-color: var(--app-primary);">
                <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
            </div>
            <div class="min-w-0">
                <p class="text-sm font-medium truncate" style="color: var(--app-text);"><?= h($user['nome']) ?></p>
                <p class="text-[11px]" style="color: var(--app-muted);">
                    <?= $user['login'] === 'HztDavi' ? 'Adm Master' : ($is_admin ? 'Adm' : 'Líder de PGM') ?>
                </p>
            </div>
        </div>
    </div>

    <nav class="flex-1 px-3 py-4 overflow-y-auto">
        <p class="text-[10px] uppercase tracking-wider font-semibold px-2 mb-2" style="color: var(--app-muted);">
            <?= $is_admin ? 'Todos os PGMs' : 'Meu PGM' ?>
        </p>
        <?php foreach ($pgms as $i => $pgm): ?>
        <button type="button"
                onclick="selectPgm(<?= (int)$pgm['id'] ?>, <?= h(json_encode($pgm['nome_grupo'])) ?>)"
                id="nav-pgm-<?= (int)$pgm['id'] ?>"
                class="pgm-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left text-sm transition-colors hover:bg-black/5 <?= $i === 0 ? 'bg-black/5 font-semibold' : '' ?>"
                style="color: var(--app-text);">
            <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                 style="background-color: color-mix(in srgb, var(--app-primary) 15%, transparent);">
                <i data-lucide="users" class="w-3.5 h-3.5" style="color: var(--app-primary);"></i>
            </div>
            <span class="truncate"><?= h($pgm['nome_grupo']) ?></span>
        </button>
        <?php endforeach; ?>
    </nav>

    <div class="px-3 py-4 border-t space-y-1 flex-shrink-0" style="border-color: var(--app-border);">
        <a href="index.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-slate-100"
           style="color: var(--app-text);">
            <i data-lucide="calendar" class="w-4 h-4 flex-shrink-0" style="color: var(--app-primary);"></i>
            Área do Líder
        </a>
        <?php if ($is_admin): ?>
        <a href="../painel/pgms.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-slate-100"
           style="color: var(--app-text);">
            <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0" style="color: var(--app-primary);"></i>
            Painel Admin
        </a>
        <?php endif; ?>
        <a href="../index.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-slate-100"
           style="color: var(--app-text);">
            <i data-lucide="home" class="w-4 h-4 flex-shrink-0"></i>
            Ir para Home
        </a>
        <a href="../logout.php"
           class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-red-50"
           style="color: #dc2626;">
            <i data-lucide="log-out" class="w-4 h-4 flex-shrink-0"></i>
            Sair
        </a>
    </div>
</aside>

<!-- ═══ MOBILE TOP BAR ═════════════════════════════════════════════════════ -->
<div class="fixed top-0 left-0 right-0 z-20 flex items-center justify-between px-4 h-14 border-b md:hidden"
     style="background-color: var(--app-card); border-color: var(--app-border);">
    <button onclick="openSidebar()" class="p-1.5 rounded-lg hover:bg-slate-100" aria-label="Abrir menu">
        <i data-lucide="menu" class="w-5 h-5" style="color: var(--app-text);"></i>
    </button>
    <h1 class="text-sm font-bold" style="color: var(--app-primary);">Meu PGM</h1>
    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold"
         style="background-color: var(--app-primary);">
        <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
    </div>
</div>

<!-- ═══ MAIN CONTENT ═══════════════════════════════════════════════════════ -->
<main class="flex-1 md:ml-64 pt-14 md:pt-0 min-h-screen flex flex-col min-w-0">

    <!-- Page header -->
    <div class="px-4 sm:px-6 py-4 sm:py-5 border-b" style="border-color: var(--app-border);">
        <p class="text-xs uppercase tracking-wide font-semibold mb-0.5" style="color: var(--app-muted);">Gerenciando</p>
        <h2 id="page-pgm-nome" class="text-lg sm:text-xl font-bold leading-tight" style="color: var(--app-text);">
            <?= h($pgms[0]['nome_grupo'] ?? 'PGM') ?>
        </h2>
    </div>

    <!-- Cards de informação + botão editar -->
    <div id="pgm-content" class="flex-1 p-4 sm:p-6 max-w-2xl">

        <div id="pgm-card" class="rounded-2xl border p-5 sm:p-6 space-y-4"
             style="background-color: var(--app-card); border-color: var(--app-border);">

            <!-- Cabeçalho do card -->
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-base" style="color: var(--app-text);">Informações do Grupo</h3>
                <button type="button" onclick="openEditModal()"
                        class="inline-flex items-center gap-1.5 text-sm font-semibold px-3 py-1.5 rounded-lg text-white transition-opacity hover:opacity-90"
                        style="background-color: var(--app-primary);">
                    <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Editar
                </button>
            </div>

            <!-- Dados -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Nome do grupo</p>
                    <p id="info-nome" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Líder</p>
                    <p id="info-lider" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Telefone do Líder</p>
                    <p id="info-telefone" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Dia</p>
                    <p id="info-dia" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Horário</p>
                    <p id="info-horario" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Endereço</p>
                    <p id="info-endereco" class="text-sm font-medium" style="color: var(--app-text);">—</p>
                </div>
                <div class="sm:col-span-2">
                    <p class="text-[10px] uppercase tracking-wider font-semibold mb-0.5" style="color: var(--app-muted);">Link do Maps</p>
                    <p id="info-maps" class="text-sm" style="color: var(--app-muted);">—</p>
                </div>
            </div>
        </div>

    </div>
</main>

<!-- ═══ MODAL EDITAR PGM ═══════════════════════════════════════════════════ -->
<div id="edit-modal-overlay"
     class="modal-backdrop fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
     onclick="closeEditModal()">
    <div class="modal-box w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl sm:my-auto"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">

        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h3 class="font-bold text-base" style="color: var(--app-text);">Editar PGM</h3>
            <button type="button" onclick="closeEditModal()"
                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100"
                    style="color: var(--app-muted);">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <form id="edit-form" onsubmit="submitEdit(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="edit-pgm-id">

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Nome do grupo <span class="text-red-500">*</span>
                </label>
                <input type="text" id="edit-nome" required maxlength="150"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Nome do Líder (exibição)
                    </label>
                    <input type="text" id="edit-lider" maxlength="150"
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                           placeholder="Seu nome">
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Telefone do Líder
                    </label>
                    <input type="tel" id="edit-telefone" maxlength="20"
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                           placeholder="(11) 99999-9999">
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Dia da semana <span class="text-red-500">*</span>
                    </label>
                    <select id="edit-dia" required
                            class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                            style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
                        <option value="">Selecione</option>
                        <?php foreach ($dias_semana as $d): ?>
                        <option value="<?= h($d) ?>"><?= h($d) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Horário <span class="text-red-500">*</span>
                    </label>
                    <input type="time" id="edit-horario" required
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Endereço <span class="text-red-500">*</span>
                </label>
                <input type="text" id="edit-endereco" required maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Rua, número, bairro">
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Link do Maps
                </label>
                <input type="url" id="edit-maps" maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="https://maps.google.com/...">
            </div>
        </form>

        <div class="px-6 py-4 border-t flex flex-col-reverse sm:flex-row gap-2 sm:gap-3 sm:justify-end"
             style="border-color: var(--app-border);">
            <button type="button" onclick="closeEditModal()"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-lg border text-sm font-medium hover:bg-slate-50"
                    style="border-color: var(--app-border); color: var(--app-text);">
                Cancelar
            </button>
            <button type="submit" form="edit-form" id="edit-submit-btn"
                    class="w-full sm:w-auto px-5 py-2.5 sm:py-2 rounded-lg text-sm font-semibold text-white transition-opacity hover:opacity-90 flex items-center justify-center gap-1.5"
                    style="background-color: var(--app-primary);">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span id="edit-submit-label">Salvar alterações</span>
            </button>
        </div>
    </div>
</div>

<!-- Toast -->
<div id="toast"
     class="fixed bottom-5 right-5 z-[60] max-w-xs px-4 py-3 rounded-xl shadow-lg text-sm font-medium text-white
            flex items-center gap-2 opacity-0 pointer-events-none translate-y-2"
     style="background-color: #1e293b;">
    <i id="toast-icon" data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
    <span id="toast-msg"></span>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
const PGMS = <?= json_encode($pgms, JSON_UNESCAPED_UNICODE) ?>;
const CSRF = '<?= h($csrf) ?>';

let currentPgm = PGMS[0] || null;

// ── Sidebar ───────────────────────────────────────────────────────────────────
function openSidebar() {
    document.getElementById('sidebar').classList.remove('-translate-x-full');
    document.getElementById('sidebar').classList.add('sidebar-enter');
    document.getElementById('mobile-overlay').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    document.getElementById('sidebar').classList.add('-translate-x-full');
    document.getElementById('mobile-overlay').classList.add('hidden');
    document.body.style.overflow = '';
}

// ── Selecionar PGM (admin com múltiplos) ─────────────────────────────────────
function selectPgm(id, nome) {
    currentPgm = PGMS.find(p => p.id == id) || null;
    if (!currentPgm) return;
    document.getElementById('page-pgm-nome').textContent = nome;
    document.querySelectorAll('.pgm-nav-item').forEach(btn => {
        btn.classList.toggle('bg-black/5', btn.id === 'nav-pgm-' + id);
        btn.classList.toggle('font-semibold', btn.id === 'nav-pgm-' + id);
    });
    renderCard();
    if (window.innerWidth < 768) closeSidebar();
}

// ── Renderiza card de info ────────────────────────────────────────────────────
function renderCard() {
    if (!currentPgm) return;
    const p = currentPgm;
    setText('info-nome',     p.nome_grupo    || '—');
    setText('info-lider',    p.lider_pgm     || '—');
    setText('info-telefone', p.telefone_lider || '—');
    setText('info-dia',      p.dia_semana    || '—');
    setText('info-horario',  p.horario       ? p.horario.substring(0,5) : '—');
    setText('info-endereco', p.endereco      || '—');
    const mapsEl = document.getElementById('info-maps');
    if (p.link_maps) {
        mapsEl.innerHTML = `<a href="${esc(p.link_maps)}" target="_blank" rel="noopener"
            class="underline" style="color: var(--app-primary);">${esc(p.link_maps)}</a>`;
    } else {
        mapsEl.textContent = '—';
    }
}

function setText(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
}

// ── Modal editar ─────────────────────────────────────────────────────────────
function openEditModal() {
    if (!currentPgm) return;
    const p = currentPgm;
    document.getElementById('edit-pgm-id').value   = p.id;
    document.getElementById('edit-nome').value      = p.nome_grupo      || '';
    document.getElementById('edit-lider').value     = p.lider_pgm       || '';
    document.getElementById('edit-telefone').value  = p.telefone_lider  || '';
    document.getElementById('edit-dia').value       = p.dia_semana      || '';
    document.getElementById('edit-horario').value   = p.horario         ? p.horario.substring(0,5) : '';
    document.getElementById('edit-endereco').value  = p.endereco        || '';
    document.getElementById('edit-maps').value      = p.link_maps       || '';

    const overlay = document.getElementById('edit-modal-overlay');
    overlay.classList.remove('hidden');
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    lucide.createIcons();
}

function closeEditModal() {
    const overlay = document.getElementById('edit-modal-overlay');
    overlay.classList.add('hidden');
    overlay.style.display = '';
    document.body.style.overflow = '';
}

// ── Salvar ────────────────────────────────────────────────────────────────────
async function submitEdit(e) {
    e.preventDefault();
    const id  = document.getElementById('edit-pgm-id').value;
    const btn = document.getElementById('edit-submit-btn');
    const lbl = document.getElementById('edit-submit-label');
    btn.disabled   = true;
    lbl.textContent = 'Salvando...';

    const payload = {
        nome_grupo:     document.getElementById('edit-nome').value.trim(),
        lider_pgm:      document.getElementById('edit-lider').value.trim(),
        telefone_lider: document.getElementById('edit-telefone').value.trim() || null,
        dia_semana:     document.getElementById('edit-dia').value,
        horario:        document.getElementById('edit-horario').value,
        endereco:       document.getElementById('edit-endereco').value.trim(),
        link_maps:      document.getElementById('edit-maps').value.trim() || null,
    };

    try {
        const res  = await fetch(`../api/pgms.php?id=${id}`, {
            method : 'PUT',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
            body   : JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok) throw new Error(data.error || 'Erro ao salvar.');

        // Atualiza objeto local
        Object.assign(currentPgm, payload);
        const idx = PGMS.findIndex(p => p.id == id);
        if (idx !== -1) Object.assign(PGMS[idx], payload);

        // Atualiza nome no sidebar
        const navBtn = document.getElementById('nav-pgm-' + id);
        if (navBtn) navBtn.querySelector('span').textContent = payload.nome_grupo;
        document.getElementById('page-pgm-nome').textContent = payload.nome_grupo;

        renderCard();
        showToast('PGM atualizado!');
        closeEditModal();
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled    = false;
        lbl.textContent = 'Salvar alterações';
    }
}

// ── Toast ─────────────────────────────────────────────────────────────────────
function showToast(msg, type = 'success') {
    const toast = document.getElementById('toast');
    document.getElementById('toast-msg').textContent = msg;
    document.getElementById('toast-icon').setAttribute('data-lucide', type === 'success' ? 'check-circle' : 'alert-circle');
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';
    lucide.createIcons();
    toast.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-2');
    toast.classList.add('opacity-100', 'translate-y-0');
    setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'pointer-events-none', 'translate-y-2');
    }, 3500);
}

function esc(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

document.addEventListener('keydown', e => { if (e.key === 'Escape') closeEditModal(); });

// ── Init ──────────────────────────────────────────────────────────────────────
lucide.createIcons();
if (currentPgm) renderCard();
</script>
</body>
</html>
