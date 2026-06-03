<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// ── Auth: somente lider ou admin_master ──────────────────────────────────────
$user = require_lider();

// ── Ministérios que este líder gerencia ──────────────────────────────────────
if ($user['role'] === 'admin_master') {
    $ministerios = db_query('SELECT * FROM ministerios WHERE ativo = 1 ORDER BY nome ASC');
} else {
    $ministerios = db_query(
        'SELECT m.* FROM ministerios m
         JOIN lideres_ministerios lm ON m.id = lm.ministerio_id
         WHERE lm.user_id = ? AND m.ativo = 1
         ORDER BY m.nome ASC',
        [$user['id']]
    );
}

// ── PGMs que este líder gerencia ─────────────────────────────────────────────
$pgms_lider = ($user['role'] === 'admin_master') ? [] : db_query(
    'SELECT id, nome_grupo FROM pgms WHERE lider_user_id = ? AND ativo = 1 ORDER BY nome_grupo',
    [$user['id']]
);

// ── Tema ─────────────────────────────────────────────────────────────────────
$tema = get_tema();
$nome_exibido = $tema['nome_igreja'] ?? APP_NAME;
$is_admin = $user['role'] === 'admin_master';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Área do Líder — <?= h($nome_exibido) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            /* Área do líder: fundo e texto fixos para melhor legibilidade */
            --app-bg:     #ffffff;
            --app-card:   #ffffff;
            --app-text:   #111827;
            --app-muted:  #6b7280;
            --app-border: #e5e7eb;
        }

        /* Sidebar scrollbar thin */
        #sidebar::-webkit-scrollbar { width: 4px; }
        #sidebar::-webkit-scrollbar-thumb { background: rgba(0,0,0,0.15); border-radius: 4px; }

        /* Smooth modal */
        @keyframes fadeIn  { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { transform: translateY(40px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .modal-backdrop { animation: fadeIn 0.2s ease; }
        .modal-box      { animation: slideUp 0.25s ease; }

        /* Mobile sidebar slide */
        @keyframes slideInLeft { from { transform: translateX(-100%); } to { transform: translateX(0); } }
        .sidebar-enter { animation: slideInLeft 0.25s ease; }

        /* Active ministry nav item */
        .min-nav-item.active {
            background-color: color-mix(in srgb, var(--app-primary) 15%, transparent);
            color: var(--app-primary);
            font-weight: 600;
        }
        .min-nav-item:not(.active):hover {
            background-color: rgba(0,0,0,0.04);
        }

        /* Tab active */
        .tab-btn.active {
            border-bottom: 2px solid var(--app-primary);
            color: var(--app-primary);
            font-weight: 600;
        }

        /* Table rows */
        tbody tr:hover { background-color: rgba(0,0,0,0.02); }

        /* Toast */
        #toast { transition: opacity 0.3s ease, transform 0.3s ease; }
    </style>
</head>
<body class="min-h-screen flex" style="background-color: var(--app-bg); color: var(--app-text);">

<!-- ═══════════════════════════════════════════════════════════════════════════
     SIDEBAR (desktop) + MOBILE TOP BAR
═══════════════════════════════════════════════════════════════════════════ -->

<!-- Mobile overlay -->
<div id="mobile-overlay" class="fixed inset-0 z-30 bg-black/50 hidden md:hidden" onclick="closeSidebar()"></div>

<!-- Sidebar -->
<aside id="sidebar"
       class="fixed top-0 left-0 bottom-0 w-64 z-40 flex flex-col border-r
              -translate-x-full md:translate-x-0 transition-transform duration-300"
       style="background-color: var(--app-card); border-color: var(--app-border);">

    <!-- Brand -->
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
                    <?= $user['login'] === 'HztDavi' ? 'Adm Master' : ($is_admin ? 'Adm' : 'Líder') ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Nav: Ministérios -->
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
        <?php if (empty($ministerios)): ?>
            <p class="text-xs px-2 py-1" style="color: var(--app-muted);">Nenhum ministério.</p>
        <?php else: ?>
            <p class="text-[10px] uppercase tracking-wider font-semibold px-2 mb-2" style="color: var(--app-muted);">
                Meus Ministérios
            </p>
            <?php foreach ($ministerios as $min): ?>
            <button
                type="button"
                class="min-nav-item w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-left text-sm transition-colors"
                style="color: var(--app-text);"
                data-id="<?= (int) $min['id'] ?>"
                data-nome="<?= h($min['nome']) ?>"
                onclick="selectMinisterio(<?= (int) $min['id'] ?>, <?= h(json_encode($min['nome'])) ?>)"
            >
                <?php if (!empty($min['imagem_capa'])): ?>
                    <img src="<?= h($min['imagem_capa']) ?>" alt="" class="w-7 h-7 rounded-md object-cover flex-shrink-0">
                <?php else: ?>
                    <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                         style="background-color: color-mix(in srgb, var(--app-primary) 15%, transparent);">
                        <i data-lucide="users" class="w-3.5 h-3.5" style="color: var(--app-primary);"></i>
                    </div>
                <?php endif; ?>
                <span class="truncate"><?= h($min['nome']) ?></span>
            </button>
            <?php endforeach; ?>
        <?php endif; ?>
    </nav>

    <!-- Nav: PGMs -->
    <?php if (!empty($pgms_lider)): ?>
        <div class="mt-4 mb-1">
            <p class="text-[10px] uppercase tracking-wider font-semibold px-2 mb-1" style="color: var(--app-muted);">Meus PGMs</p>
            <?php foreach ($pgms_lider as $pgm): ?>
            <a href="pgm.php"
               class="flex items-center gap-2.5 px-3 py-2 rounded-lg text-sm transition-colors hover:bg-black/5"
               style="color: var(--app-text);">
                <div class="w-7 h-7 rounded-md flex items-center justify-center flex-shrink-0"
                     style="background-color: color-mix(in srgb, var(--app-primary) 15%, transparent);">
                    <i data-lucide="users" class="w-3.5 h-3.5" style="color: var(--app-primary);"></i>
                </div>
                <span class="truncate"><?= h($pgm['nome_grupo']) ?></span>
            </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Footer links -->
    <div class="px-3 py-4 border-t space-y-1 flex-shrink-0" style="border-color: var(--app-border);">
        <?php if ($is_admin): ?>
        <a href="../painel/index.php"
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

<!-- ═══════════════════════════════════════════════════════════════════════════
     MOBILE TOP BAR
═══════════════════════════════════════════════════════════════════════════ -->
<div class="fixed top-0 left-0 right-0 z-20 flex items-center justify-between px-4 h-14 border-b md:hidden"
     style="background-color: var(--app-card); border-color: var(--app-border);">
    <button onclick="openSidebar()" class="p-1.5 rounded-lg hover:bg-slate-100" aria-label="Abrir menu">
        <i data-lucide="menu" class="w-5 h-5" style="color: var(--app-text);"></i>
    </button>
    <h1 class="text-sm font-bold" style="color: var(--app-primary);">Área do Líder</h1>
    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold"
         style="background-color: var(--app-primary);">
        <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     MAIN CONTENT
═══════════════════════════════════════════════════════════════════════════ -->
<main class="flex-1 md:ml-64 pt-14 md:pt-0 min-h-screen flex flex-col min-w-0">

    <?php if (empty($ministerios)): ?>
    <!-- ── Zero ministérios ── -->
    <div class="flex-1 flex items-center justify-center p-8">
        <div class="text-center max-w-sm">
            <div class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4"
                 style="background-color: color-mix(in srgb, var(--app-primary) 10%, transparent);">
                <i data-lucide="users" class="w-8 h-8" style="color: var(--app-primary);"></i>
            </div>
            <h2 class="text-lg font-bold mb-1" style="color: var(--app-text);">Nenhum ministério</h2>
            <p class="text-sm" style="color: var(--app-muted);">
                Você não está designado como líder de nenhum ministério.
            </p>
            <?php if (!empty($pgms_lider)): ?>
            <a href="pgm.php"
               class="mt-4 inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold text-white"
               style="background-color: var(--app-primary);">
                <i data-lucide="users" class="w-4 h-4"></i>
                Acessar meu PGM
            </a>
            <?php endif; ?>
        </div>
    </div>

    <?php else: ?>
    <!-- ── Conteúdo de ministério ── -->

    <!-- Page header -->
    <div class="px-4 sm:px-6 py-4 sm:py-5 border-b" style="border-color: var(--app-border);">
        <div class="flex items-center justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs uppercase tracking-wide font-semibold mb-0.5" style="color: var(--app-muted);">
                    Gerenciando
                </p>
                <h2 id="page-min-nome" class="text-lg sm:text-xl font-bold leading-tight truncate" style="color: var(--app-text);">
                    Selecione um ministério
                </h2>
            </div>
        </div>
    </div>

    <!-- Tab bar -->
    <div class="flex border-b px-4 sm:px-6 gap-4 sm:gap-6 overflow-x-auto" style="border-color: var(--app-border); background-color: var(--app-card);">
        <button type="button" id="tab-eventos"
                class="tab-btn active py-3 sm:py-3.5 text-sm border-b-2 border-transparent transition-colors -mb-px whitespace-nowrap flex-shrink-0"
                style="color: var(--app-muted);"
                onclick="switchTab('eventos')">
            <span class="flex items-center gap-1.5">
                <i data-lucide="calendar" class="w-4 h-4"></i> Eventos
            </span>
        </button>
        <button type="button" id="tab-horarios"
                class="tab-btn py-3 sm:py-3.5 text-sm border-b-2 border-transparent transition-colors -mb-px whitespace-nowrap flex-shrink-0"
                style="color: var(--app-muted);"
                onclick="switchTab('horarios')">
            <span class="flex items-center gap-1.5">
                <i data-lucide="clock" class="w-4 h-4"></i> Horários Fixos
            </span>
        </button>
    </div>

    <!-- ── PAINEL: SEM MINISTÉRIO SELECIONADO ── -->
    <div id="panel-empty" class="flex-1 flex items-center justify-center p-8">
        <div class="text-center">
            <i data-lucide="mouse-pointer-click" class="w-10 h-10 mx-auto mb-3 opacity-30" style="color: var(--app-muted);"></i>
            <p class="text-sm" style="color: var(--app-muted);">Selecione um ministério no menu.</p>
        </div>
    </div>

    <!-- ════ TAB: EVENTOS ════ -->
    <div id="panel-eventos" class="hidden flex-1 p-4 sm:p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-semibold text-base" style="color: var(--app-text);">Próximos Eventos</h3>
            <button type="button" onclick="openEventoModal(null)"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-lg text-white transition-opacity hover:opacity-90 active:scale-95"
                    style="background-color: var(--app-primary);">
                <i data-lucide="plus" class="w-4 h-4"></i> Novo Evento
            </button>
        </div>

        <!-- Loading spinner -->
        <div id="eventos-loading" class="hidden text-center py-10">
            <div class="inline-block w-8 h-8 border-2 border-current border-r-transparent rounded-full animate-spin"
                 style="color: var(--app-primary);"></div>
            <p class="text-sm mt-2" style="color: var(--app-muted);">Carregando...</p>
        </div>

        <!-- Empty state -->
        <div id="eventos-empty" class="hidden text-center py-10 border-2 border-dashed rounded-xl"
             style="border-color: var(--app-border);">
            <i data-lucide="calendar-x" class="w-10 h-10 mx-auto mb-2 opacity-30" style="color: var(--app-muted);"></i>
            <p class="font-medium text-sm" style="color: var(--app-muted);">Nenhum evento futuro cadastrado.</p>
            <button type="button" onclick="openEventoModal(null)"
                    class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-lg text-white"
                    style="background-color: var(--app-primary);">
                <i data-lucide="plus" class="w-4 h-4"></i> Criar Primeiro Evento
            </button>
        </div>

        <!-- Eventos list -->
        <div id="eventos-list" class="hidden space-y-3"></div>
    </div>

    <!-- ════ TAB: HORÁRIOS FIXOS ════ -->
    <div id="panel-horarios" class="hidden flex-1 p-4 sm:p-6">
        <div class="flex items-center justify-between mb-5">
            <h3 class="font-semibold text-base" style="color: var(--app-text);">Horários Fixos</h3>
            <button type="button" onclick="openHorarioModal(null)"
                    class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-lg text-white transition-opacity hover:opacity-90 active:scale-95"
                    style="background-color: var(--app-primary);">
                <i data-lucide="plus" class="w-4 h-4"></i> Novo Horário
            </button>
        </div>

        <!-- Loading -->
        <div id="horarios-loading" class="hidden text-center py-10">
            <div class="inline-block w-8 h-8 border-2 border-current border-r-transparent rounded-full animate-spin"
                 style="color: var(--app-primary);"></div>
            <p class="text-sm mt-2" style="color: var(--app-muted);">Carregando...</p>
        </div>

        <!-- Empty state -->
        <div id="horarios-empty" class="hidden text-center py-10 border-2 border-dashed rounded-xl"
             style="border-color: var(--app-border);">
            <i data-lucide="clock-x" class="w-10 h-10 mx-auto mb-2 opacity-30" style="color: var(--app-muted);"></i>
            <p class="font-medium text-sm" style="color: var(--app-muted);">Nenhum horário fixo cadastrado.</p>
            <button type="button" onclick="openHorarioModal(null)"
                    class="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold px-4 py-2 rounded-lg text-white"
                    style="background-color: var(--app-primary);">
                <i data-lucide="plus" class="w-4 h-4"></i> Adicionar Horário
            </button>
        </div>

        <!-- Horários list -->
        <div id="horarios-list" class="hidden space-y-3"></div>
    </div>

    <?php endif; ?>
</main>

<!-- ═══════════════════════════════════════════════════════════════════════════
     MODAL: EVENTO (criar / editar)
═══════════════════════════════════════════════════════════════════════════ -->
<div id="evento-modal-overlay"
     class="modal-backdrop fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
     onclick="closeEventoModal()">
    <div class="modal-box bg-white w-full sm:max-w-lg rounded-t-2xl sm:rounded-2xl shadow-2xl sm:my-auto"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">

        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h3 id="evento-modal-title" class="font-bold text-base" style="color: var(--app-text);">Novo Evento</h3>
            <button type="button" onclick="closeEventoModal()"
                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100"
                    style="color: var(--app-muted);">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Body -->
        <form id="evento-form" onsubmit="submitEvento(event)" class="px-6 py-5 space-y-4 max-h-[65vh] sm:max-h-[70vh] overflow-y-auto">
            <input type="hidden" id="evento-id" value="">

            <!-- Imagem -->
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wide mb-1.5" style="color: var(--app-muted);">
                    Imagem do Evento
                </label>
                <div class="relative">
                    <div id="evento-img-preview"
                         class="hidden w-full rounded-xl overflow-hidden mb-2 relative"
                         style="background-color: var(--app-bg);">
                        <img id="evento-img-preview-img" src="" alt="" class="w-full h-auto block">
                        <button type="button" onclick="clearEventoImg()"
                                class="absolute top-2 right-2 w-7 h-7 rounded-full bg-black/50 text-white flex items-center justify-center hover:bg-black/70">
                            <i data-lucide="x" class="w-3.5 h-3.5"></i>
                        </button>
                    </div>
                    <label class="flex items-center gap-2 px-4 py-2.5 rounded-lg border border-dashed cursor-pointer hover:bg-slate-50 transition-colors"
                           style="border-color: var(--app-border);">
                        <i data-lucide="image" class="w-4 h-4" style="color: var(--app-muted);"></i>
                        <span class="text-sm" style="color: var(--app-muted);">Selecionar imagem (máx 4MB)</span>
                        <input type="file" id="evento-img-input" accept="image/*" class="hidden" onchange="previewEventoImg(event)">
                    </label>
                </div>
            </div>

            <!-- Título -->
            <div>
                <label for="evento-titulo" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Título <span class="text-red-500">*</span>
                </label>
                <input type="text" id="evento-titulo" required maxlength="200"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Nome do evento">
            </div>

            <!-- Data -->
            <div>
                <label for="evento-data" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Data e Hora <span class="text-red-500">*</span>
                </label>
                <input type="datetime-local" id="evento-data" required
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
            </div>

            <!-- Local -->
            <div>
                <label for="evento-local" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Local
                </label>
                <input type="text" id="evento-local" maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Ex: Salão principal">
            </div>

            <!-- Valor + Vestimenta (2 colunas) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="evento-valor" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Valor (R$)
                    </label>
                    <input type="number" id="evento-valor" min="0" step="0.01"
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                           placeholder="0 = gratuito">
                </div>
                <div>
                    <label for="evento-vestimenta" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Vestimenta
                    </label>
                    <input type="text" id="evento-vestimenta" maxlength="100"
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                           placeholder="Ex: Social">
                </div>
            </div>

            <!-- O que levar -->
            <div>
                <label for="evento-o-que-levar" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    O que levar
                </label>
                <input type="text" id="evento-o-que-levar" maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Ex: Bíblia, caderno">
            </div>

            <!-- Link inscrição -->
            <div>
                <label for="evento-link" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Link de Inscrição
                </label>
                <input type="url" id="evento-link" maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="https://...">
            </div>

            <!-- Descrição -->
            <div>
                <label for="evento-descricao" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Descrição
                </label>
                <textarea id="evento-descricao" rows="3" maxlength="2000"
                          class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2 resize-none"
                          style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                          placeholder="Detalhes do evento..."></textarea>
            </div>
        </form>

        <!-- Footer -->
        <div class="px-6 py-4 border-t" style="border-color: var(--app-border);">
            <!-- Checkbox notificar (só para novo evento) -->
            <label id="notif-check-wrap" class="flex items-center gap-2 mb-3 cursor-pointer select-none">
                <input type="checkbox" id="evento-notificar" checked
                       class="w-4 h-4 rounded accent-[var(--app-primary)]">
                <span class="text-sm" style="color: var(--app-muted);">
                    <i data-lucide="bell" class="w-3.5 h-3.5 inline -mt-0.5 mr-0.5"></i>
                    Notificar membros do ministério
                </span>
            </label>
            <div class="flex flex-col-reverse sm:flex-row gap-2 sm:gap-3 sm:justify-end">
                <button type="button" onclick="closeEventoModal()"
                        class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-lg border text-sm font-medium transition-colors hover:bg-slate-50"
                        style="border-color: var(--app-border); color: var(--app-text);">
                    Cancelar
                </button>
                <button type="submit" form="evento-form" id="evento-submit-btn"
                        class="w-full sm:w-auto px-5 py-2.5 sm:py-2 rounded-lg text-sm font-semibold text-white transition-opacity hover:opacity-90 flex items-center justify-center gap-1.5"
                        style="background-color: var(--app-primary);">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span id="evento-submit-label">Salvar</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     MODAL: HORÁRIO FIXO (criar / editar)
═══════════════════════════════════════════════════════════════════════════ -->
<div id="horario-modal-overlay"
     class="modal-backdrop fixed inset-0 z-50 hidden items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm p-0 sm:p-4 overflow-y-auto"
     onclick="closeHorarioModal()">
    <div class="modal-box bg-white w-full sm:max-w-md rounded-t-2xl sm:rounded-2xl shadow-2xl sm:my-auto"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">

        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b" style="border-color: var(--app-border);">
            <h3 id="horario-modal-title" class="font-bold text-base" style="color: var(--app-text);">Novo Horário</h3>
            <button type="button" onclick="closeHorarioModal()"
                    class="w-8 h-8 rounded-full flex items-center justify-center hover:bg-slate-100"
                    style="color: var(--app-muted);">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- Body -->
        <form id="horario-form" onsubmit="submitHorario(event)" class="px-6 py-5 space-y-4">
            <input type="hidden" id="horario-id" value="">

            <!-- Título -->
            <div>
                <label for="horario-titulo" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Título <span class="text-red-500">*</span>
                </label>
                <input type="text" id="horario-titulo" required maxlength="200"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Ex: Culto de Domingo">
            </div>

            <!-- Dia + Horário (2 colunas) -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="horario-dia" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Dia da Semana <span class="text-red-500">*</span>
                    </label>
                    <select id="horario-dia" required
                            class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                            style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
                        <option value="">Selecione</option>
                        <?php foreach (dias_semana() as $dia): ?>
                        <option value="<?= h($dia) ?>"><?= h($dia) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="horario-semana" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Ocorrência no mês
                    </label>
                    <select id="horario-semana"
                            class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                            style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
                        <option value="">Toda semana (todas as ocorrências)</option>
                        <option value="1">1ª do mês — ex: 1º domingo</option>
                        <option value="2">2ª do mês — ex: 2º domingo</option>
                        <option value="3">3ª do mês — ex: 3º domingo</option>
                        <option value="4">4ª do mês — ex: 4º domingo</option>
                    </select>
                </div>
                <div>
                    <label for="horario-hora" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                        Horário <span class="text-red-500">*</span>
                    </label>
                    <input type="time" id="horario-hora" required
                           class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                           style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);">
                </div>
            </div>

            <!-- Local -->
            <div>
                <label for="horario-local" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Local
                </label>
                <input type="text" id="horario-local" maxlength="255"
                       class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2"
                       style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                       placeholder="Ex: Templo principal">
            </div>

            <!-- Observação -->
            <div>
                <label for="horario-obs" class="block text-xs font-semibold uppercase tracking-wide mb-1" style="color: var(--app-muted);">
                    Observação
                </label>
                <textarea id="horario-obs" rows="2" maxlength="500"
                          class="w-full px-3 py-2 rounded-lg border text-sm focus:outline-none focus:ring-2 resize-none"
                          style="border-color: var(--app-border); background-color: var(--app-bg); color: var(--app-text); --tw-ring-color: var(--app-primary);"
                          placeholder="Informações adicionais..."></textarea>
            </div>

            <!-- Ativo -->
            <div class="flex items-center gap-2">
                <input type="checkbox" id="horario-ativo" checked
                       class="w-4 h-4 rounded accent-[var(--app-primary)]">
                <label for="horario-ativo" class="text-sm font-medium cursor-pointer" style="color: var(--app-text);">
                    Horário ativo (visível publicamente)
                </label>
            </div>
        </form>

        <!-- Footer -->
        <div class="px-6 py-4 border-t flex flex-col-reverse sm:flex-row gap-2 sm:gap-3 sm:justify-end" style="border-color: var(--app-border);">
            <button type="button" onclick="closeHorarioModal()"
                    class="w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-lg border text-sm font-medium transition-colors hover:bg-slate-50"
                    style="border-color: var(--app-border); color: var(--app-text);">
                Cancelar
            </button>
            <button type="submit" form="horario-form" id="horario-submit-btn"
                    class="w-full sm:w-auto px-5 py-2.5 sm:py-2 rounded-lg text-sm font-semibold text-white transition-opacity hover:opacity-90 flex items-center justify-center gap-1.5"
                    style="background-color: var(--app-primary);">
                <i data-lucide="save" class="w-4 h-4"></i>
                <span id="horario-submit-label">Salvar</span>
            </button>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     TOAST
═══════════════════════════════════════════════════════════════════════════ -->
<div id="toast"
     class="fixed bottom-5 right-5 z-[60] max-w-xs px-4 py-3 rounded-xl shadow-lg text-sm font-medium text-white
            flex items-center gap-2 opacity-0 pointer-events-none translate-y-2"
     style="background-color: #1e293b;">
    <i id="toast-icon" data-lucide="check-circle" class="w-4 h-4 flex-shrink-0"></i>
    <span id="toast-msg"></span>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     CONFIRM DIALOG
═══════════════════════════════════════════════════════════════════════════ -->
<div id="confirm-overlay"
     class="modal-backdrop fixed inset-0 z-[70] hidden items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="modal-box bg-white rounded-2xl shadow-2xl w-full max-w-sm p-6 text-center"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">
        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-4">
            <i data-lucide="trash-2" class="w-6 h-6 text-red-600"></i>
        </div>
        <h3 class="font-bold text-base mb-1" style="color: var(--app-text);">Confirmar exclusão</h3>
        <p id="confirm-msg" class="text-sm mb-6" style="color: var(--app-muted);">Tem certeza que deseja excluir?</p>
        <div class="flex gap-3">
            <button type="button" onclick="closeConfirm()"
                    class="flex-1 px-4 py-2 rounded-lg border text-sm font-medium hover:bg-slate-50"
                    style="border-color: var(--app-border); color: var(--app-text);">
                Cancelar
            </button>
            <button type="button" id="confirm-ok-btn"
                    class="flex-1 px-4 py-2 rounded-lg text-sm font-semibold text-white bg-red-600 hover:bg-red-700">
                Excluir
            </button>
        </div>
    </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     SCRIPTS
═══════════════════════════════════════════════════════════════════════════ -->
<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
// ── Dados PHP → JS ────────────────────────────────────────────────────────────
const MINISTERIOS = <?= json_encode($ministerios, JSON_UNESCAPED_UNICODE) ?>;
const CSRF        = '<?= csrf_token() ?>';

// ── Estado ────────────────────────────────────────────────────────────────────
let selectedMinisterioId   = null;
let currentTab             = 'eventos';
let eventoImageBase64      = null;   // imagem selecionada para o form de evento
let eventoOriginalImagem   = null;   // imagem já salva (edição)

// ─────────────────────────────────────────────────────────────────────────────
// SIDEBAR (mobile)
// ─────────────────────────────────────────────────────────────────────────────
function openSidebar() {
    const s = document.getElementById('sidebar');
    const o = document.getElementById('mobile-overlay');
    s.classList.remove('-translate-x-full');
    s.classList.add('sidebar-enter');
    o.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
}
function closeSidebar() {
    const s = document.getElementById('sidebar');
    const o = document.getElementById('mobile-overlay');
    s.classList.add('-translate-x-full');
    o.classList.add('hidden');
    document.body.style.overflow = '';
}

// ─────────────────────────────────────────────────────────────────────────────
// MINISTÉRIO SELECIONADO
// ─────────────────────────────────────────────────────────────────────────────
function selectMinisterio(id, nome) {
    selectedMinisterioId = id;

    // Atualiza header
    const el = document.getElementById('page-min-nome');
    if (el) el.textContent = nome;

    // Atualiza nav ativo
    document.querySelectorAll('.min-nav-item').forEach(btn => {
        btn.classList.toggle('active', parseInt(btn.dataset.id) === id);
    });

    // Esconde panel vazio
    document.getElementById('panel-empty')?.classList.add('hidden');

    // Recarrega aba atual
    if (currentTab === 'eventos') {
        loadEventos(id);
    } else {
        loadHorarios(id);
    }

    // Fecha sidebar no mobile
    if (window.innerWidth < 768) closeSidebar();
}

// ─────────────────────────────────────────────────────────────────────────────
// TABS
// ─────────────────────────────────────────────────────────────────────────────
function switchTab(tab) {
    currentTab = tab;
    const tabs = ['eventos', 'horarios'];
    tabs.forEach(t => {
        const btn   = document.getElementById('tab-' + t);
        const panel = document.getElementById('panel-' + t);
        if (t === tab) {
            btn?.classList.add('active');
            panel?.classList.remove('hidden');
        } else {
            btn?.classList.remove('active');
            panel?.classList.add('hidden');
        }
    });

    // Panel empty
    const panelEmpty = document.getElementById('panel-empty');
    if (panelEmpty) panelEmpty.classList.add('hidden');

    if (!selectedMinisterioId) {
        if (panelEmpty) panelEmpty.classList.remove('hidden');
        document.getElementById('panel-eventos')?.classList.add('hidden');
        document.getElementById('panel-horarios')?.classList.add('hidden');
        return;
    }

    if (tab === 'eventos') loadEventos(selectedMinisterioId);
    else loadHorarios(selectedMinisterioId);
}

// ─────────────────────────────────────────────────────────────────────────────
// HELPERS UI
// ─────────────────────────────────────────────────────────────────────────────
function esc(str) {
    if (!str && str !== 0) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function fmtDate(dtStr) {
    if (!dtStr) return '—';
    const d = new Date(dtStr.replace(' ', 'T'));
    const dias  = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
    const meses = ['jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
    const dia   = String(d.getDate()).padStart(2,'0');
    const hora  = String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
    return `${dias[d.getDay()]}, ${dia} ${meses[d.getMonth()]} ${d.getFullYear()} – ${hora}`;
}

function showToast(msg, type = 'success') {
    const toast = document.getElementById('toast');
    const icon  = document.getElementById('toast-icon');
    const msgEl = document.getElementById('toast-msg');

    msgEl.textContent = msg;
    icon.setAttribute('data-lucide', type === 'success' ? 'check-circle' : 'alert-circle');
    toast.style.backgroundColor = type === 'success' ? '#16a34a' : '#dc2626';

    lucide.createIcons({ attrs: { class: 'w-4 h-4 flex-shrink-0' } });
    lucide.createIcons();

    toast.classList.remove('opacity-0', 'pointer-events-none', 'translate-y-2');
    toast.classList.add('opacity-100', 'translate-y-0');
    setTimeout(() => {
        toast.classList.remove('opacity-100', 'translate-y-0');
        toast.classList.add('opacity-0', 'pointer-events-none', 'translate-y-2');
    }, 3500);
}

// ─────────────────────────────────────────────────────────────────────────────
// CONFIRM DIALOG
// ─────────────────────────────────────────────────────────────────────────────
let _confirmResolve = null;
function confirmDialog(msg) {
    return new Promise(resolve => {
        _confirmResolve = resolve;
        document.getElementById('confirm-msg').textContent = msg;
        const overlay = document.getElementById('confirm-overlay');
        overlay.classList.remove('hidden');
        overlay.style.display = 'flex';
        document.getElementById('confirm-ok-btn').onclick = () => { closeConfirm(); resolve(true); };
    });
}
function closeConfirm() {
    const overlay = document.getElementById('confirm-overlay');
    overlay.classList.add('hidden');
    overlay.style.display = '';
    if (_confirmResolve) { _confirmResolve(false); _confirmResolve = null; }
}

// ─────────────────────────────────────────────────────────────────────────────
// EVENTOS — LOAD
// ─────────────────────────────────────────────────────────────────────────────
async function loadEventos(ministerioId) {
    const loadEl   = document.getElementById('eventos-loading');
    const listEl   = document.getElementById('eventos-list');
    const emptyEl  = document.getElementById('eventos-empty');

    loadEl.classList.remove('hidden');
    listEl.classList.add('hidden');
    emptyEl.classList.add('hidden');

    try {
        const res  = await fetch(`../api/agendas.php?ministerio_id=${ministerioId}`);
        const data = await res.json();

        loadEl.classList.add('hidden');

        if (!data.length) {
            emptyEl.classList.remove('hidden');
            return;
        }

        listEl.classList.remove('hidden');
        listEl.innerHTML = data.map(ev => buildEventoRow(ev)).join('');
        lucide.createIcons();
    } catch (e) {
        loadEl.classList.add('hidden');
        showToast('Erro ao carregar eventos.', 'error');
    }
}

function buildEventoRow(ev) {
    const thumbHtml = ev.imagem_url
        ? `<div class="w-14 h-14 rounded-lg overflow-hidden flex-shrink-0 flex items-center justify-center" style="background-color: var(--app-bg);">
               <img src="${esc(ev.imagem_url)}" alt="${esc(ev.titulo)}" class="w-full h-full object-contain">
           </div>`
        : `<div class="w-14 h-14 rounded-lg flex items-center justify-center flex-shrink-0"
                style="background-color: color-mix(in srgb, var(--app-primary) 12%, transparent);">
               <i data-lucide="calendar" class="w-6 h-6" style="color: var(--app-primary);"></i>
           </div>`;

    return `
    <div class="flex items-center gap-4 p-4 rounded-xl border hover:shadow-sm transition-shadow"
         style="background-color: var(--app-card); border-color: var(--app-border);">
        ${thumbHtml}
        <div class="flex-1 min-w-0">
            <p class="font-semibold text-sm truncate" style="color: var(--app-text);">${esc(ev.titulo)}</p>
            <p class="text-xs mt-0.5" style="color: var(--app-muted);">
                <i data-lucide="calendar" class="w-3 h-3 inline-block mr-0.5"></i>${esc(fmtDate(ev.data_evento))}
            </p>
            ${ev.local_evento ? `<p class="text-xs mt-0.5" style="color: var(--app-muted);">
                <i data-lucide="map-pin" class="w-3 h-3 inline-block mr-0.5"></i>${esc(ev.local_evento)}
            </p>` : ''}
        </div>
        <div class="flex items-center gap-1 flex-shrink-0">
            <button type="button"
                    onclick="openEventoModal(${ev.id})"
                    class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-slate-100 transition-colors"
                    title="Editar" style="color: var(--app-primary);">
                <i data-lucide="pencil" class="w-4 h-4"></i>
            </button>
            <button type="button"
                    onclick="deleteEvento(${ev.id}, '${esc(ev.titulo).replace(/'/g,"\\'")}')
"                    class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-red-50 transition-colors text-red-500"
                    title="Excluir">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
    </div>`;
}

// ─────────────────────────────────────────────────────────────────────────────
// EVENTO — MODAL (abrir / fechar)
// ─────────────────────────────────────────────────────────────────────────────
async function openEventoModal(id) {
    // Reset form
    document.getElementById('evento-id').value         = '';
    document.getElementById('evento-titulo').value     = '';
    document.getElementById('evento-data').value       = '';
    document.getElementById('evento-local').value      = '';
    document.getElementById('evento-valor').value      = '';
    document.getElementById('evento-vestimenta').value = '';
    document.getElementById('evento-o-que-levar').value= '';
    document.getElementById('evento-link').value       = '';
    document.getElementById('evento-descricao').value  = '';
    eventoImageBase64    = null;
    eventoOriginalImagem = null;
    clearEventoImgPreview();

    const overlay = document.getElementById('evento-modal-overlay');
    const title   = document.getElementById('evento-modal-title');
    const label   = document.getElementById('evento-submit-label');

    // Mostra checkbox "Notificar" só ao criar, não ao editar
    const notifWrap = document.getElementById('notif-check-wrap');
    if (notifWrap) notifWrap.style.display = id ? 'none' : 'flex';

    if (id) {
        title.textContent = 'Editar Evento';
        label.textContent = 'Salvar alterações';
        try {
            const res = await fetch(`../api/agendas.php?id=${id}`);
            const ev  = await res.json();
            document.getElementById('evento-id').value          = ev.id;
            document.getElementById('evento-titulo').value      = ev.titulo || '';
            document.getElementById('evento-data').value        = ev.data_evento ? ev.data_evento.replace(' ', 'T').slice(0,16) : '';
            document.getElementById('evento-local').value       = ev.local_evento || '';
            document.getElementById('evento-valor').value       = ev.valor || '';
            document.getElementById('evento-vestimenta').value  = ev.vestimenta || '';
            document.getElementById('evento-o-que-levar').value = ev.o_que_levar || '';
            document.getElementById('evento-link').value        = ev.link_inscricao || '';
            document.getElementById('evento-descricao').value   = ev.descricao || '';
            if (ev.imagem_url) {
                eventoOriginalImagem = ev.imagem_url;
                document.getElementById('evento-img-preview').classList.remove('hidden');
                document.getElementById('evento-img-preview-img').src = ev.imagem_url;
            }
        } catch (e) {
            showToast('Erro ao carregar evento.', 'error');
            return;
        }
    } else {
        title.textContent = 'Novo Evento';
        label.textContent = 'Salvar';
    }

    overlay.classList.remove('hidden');
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    lucide.createIcons();
}

function closeEventoModal() {
    const overlay = document.getElementById('evento-modal-overlay');
    overlay.classList.add('hidden');
    overlay.style.display = '';
    document.body.style.overflow = '';
}

// ─────────────────────────────────────────────────────────────────────────────
// EVENTO — IMAGEM (upload / preview / clear)
// ─────────────────────────────────────────────────────────────────────────────
function previewEventoImg(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 4 * 1024 * 1024) {
        showToast('Imagem muito grande. Máximo 4MB.', 'error');
        e.target.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = (ev) => {
        eventoImageBase64 = ev.target.result;
        eventoOriginalImagem = null;
        document.getElementById('evento-img-preview').classList.remove('hidden');
        document.getElementById('evento-img-preview-img').src = ev.target.result;
        lucide.createIcons();
    };
    reader.readAsDataURL(file);
}

function clearEventoImg() {
    eventoImageBase64    = null;
    eventoOriginalImagem = null;
    clearEventoImgPreview();
    document.getElementById('evento-img-input').value = '';
}

function clearEventoImgPreview() {
    document.getElementById('evento-img-preview').classList.add('hidden');
    document.getElementById('evento-img-preview-img').src = '';
}

// ─────────────────────────────────────────────────────────────────────────────
// EVENTO — SUBMIT (criar / editar)
// ─────────────────────────────────────────────────────────────────────────────
async function submitEvento(e) {
    e.preventDefault();
    if (!selectedMinisterioId) return;

    const id     = document.getElementById('evento-id').value;
    const titulo = document.getElementById('evento-titulo').value.trim();
    const data   = document.getElementById('evento-data').value;

    if (!titulo) { showToast('O título é obrigatório.', 'error'); return; }
    if (!data)   { showToast('A data é obrigatória.', 'error'); return; }

    const btn   = document.getElementById('evento-submit-btn');
    const label = document.getElementById('evento-submit-label');
    btn.disabled = true;
    label.textContent = 'Salvando...';

    // Resolve imagem: nova > original salva > null
    let imgValue = null;
    if (eventoImageBase64) {
        imgValue = eventoImageBase64;
    } else if (eventoOriginalImagem) {
        imgValue = eventoOriginalImagem;
    }

    const payload = {
        ministerio_id : selectedMinisterioId,
        titulo        : titulo,
        data_evento   : data.replace('T', ' ') + ':00',
        local_evento  : document.getElementById('evento-local').value.trim()      || null,
        valor         : document.getElementById('evento-valor').value              || null,
        vestimenta    : document.getElementById('evento-vestimenta').value.trim()  || null,
        o_que_levar   : document.getElementById('evento-o-que-levar').value.trim() || null,
        link_inscricao: document.getElementById('evento-link').value.trim()        || null,
        descricao     : document.getElementById('evento-descricao').value.trim()   || null,
        imagem_url    : imgValue,
    };

    const url    = id ? `../api/agendas.php?id=${id}` : '../api/agendas.php';
    const method = id ? 'PUT' : 'POST';

    try {
        const res  = await fetch(url, {
            method,
            headers: {
                'Content-Type'   : 'application/json',
                'X-CSRF-Token'   : CSRF,
            },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.error || 'Erro desconhecido');

        showToast(id ? 'Evento atualizado!' : 'Evento criado!');

        // Envia notificação push ao criar novo evento (se checkbox marcado)
        if (!id && document.getElementById('evento-notificar')?.checked && selectedMinisterioId) {
            const dataFmt = payload.data_evento
                ? new Date(payload.data_evento).toLocaleDateString('pt-BR', { day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' })
                : null;
            const notifBody = [
                dataFmt ? `📅 ${dataFmt}` : null,
                payload.local_evento ? `📍 ${payload.local_evento}` : null,
            ].filter(Boolean).join(' · ') || 'Confira os detalhes no app.';

            fetch('../api/push-notify.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
                body: JSON.stringify({
                    ministerio_id: selectedMinisterioId,
                    title: `📣 ${payload.titulo}`,
                    body:  notifBody,
                    url:   '/eventos.php',
                }),
            }).then(r => r.json()).then(d => {
                if (d.sent > 0) showToast(`Notificação enviada para ${d.sent} membro(s)!`);
            }).catch(() => {});
        }

        closeEventoModal();
        loadEventos(selectedMinisterioId);
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled      = false;
        label.textContent = id ? 'Salvar alterações' : 'Salvar';
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// EVENTO — DELETE
// ─────────────────────────────────────────────────────────────────────────────
async function deleteEvento(id, nome) {
    const ok = await confirmDialog(`Excluir o evento "${nome}"? Esta ação não pode ser desfeita.`);
    if (!ok) return;

    try {
        const res  = await fetch(`../api/agendas.php?id=${id}`, {
            method : 'DELETE',
            headers: { 'X-CSRF-Token': CSRF },
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.error || 'Erro desconhecido');

        showToast('Evento excluído.');
        loadEventos(selectedMinisterioId);
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// HORÁRIOS — LOAD
// ─────────────────────────────────────────────────────────────────────────────
async function loadHorarios(ministerioId) {
    const loadEl  = document.getElementById('horarios-loading');
    const listEl  = document.getElementById('horarios-list');
    const emptyEl = document.getElementById('horarios-empty');

    loadEl.classList.remove('hidden');
    listEl.classList.add('hidden');
    emptyEl.classList.add('hidden');

    try {
        // Busca todos (ativos e inativos) para o líder gerenciar
        const res  = await fetch(`../api/horarios.php?ministerio_id=${ministerioId}`);
        const data = await res.json();

        loadEl.classList.add('hidden');

        if (!data.length) {
            emptyEl.classList.remove('hidden');
            return;
        }

        listEl.classList.remove('hidden');
        listEl.innerHTML = data.map(h => buildHorarioRow(h)).join('');
        lucide.createIcons();
    } catch (e) {
        loadEl.classList.add('hidden');
        showToast('Erro ao carregar horários.', 'error');
    }
}

function buildHorarioRow(h) {
    const ativoBadge = h.ativo
        ? `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 text-emerald-700">Ativo</span>`
        : `<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-500">Inativo</span>`;

    return `
    <div class="flex items-center gap-4 p-4 rounded-xl border hover:shadow-sm transition-shadow"
         style="background-color: var(--app-card); border-color: var(--app-border);">
        <div class="w-12 h-12 rounded-xl flex flex-col items-center justify-center flex-shrink-0 font-bold text-white text-xs"
             style="background-color: var(--app-primary);">
            <span class="text-[10px] opacity-80 leading-none">${esc(h.dia_semana ? h.dia_semana.slice(0,3) : '—')}</span>
            <span class="text-base leading-tight">${esc(h.horario ? h.horario.slice(0,5) : '—')}</span>
        </div>
        <div class="flex-1 min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
                <p class="font-semibold text-sm" style="color: var(--app-text);">${esc(h.titulo)}</p>
                ${ativoBadge}
            </div>
            <p class="text-xs mt-0.5" style="color: var(--app-muted);">
                ${h.semana_do_mes ? ['','1º ','2º ','3º ','4º '][h.semana_do_mes] : ''}${esc(h.dia_semana)} às ${esc(h.horario ? h.horario.slice(0,5) : '—')}
                ${h.local_evento ? ' · ' + esc(h.local_evento) : ''}
            </p>
            ${h.observacao ? `<p class="text-xs mt-0.5 italic" style="color: var(--app-muted);">${esc(h.observacao)}</p>` : ''}
        </div>
        <div class="flex items-center gap-1 flex-shrink-0">
            <button type="button"
                    onclick="openHorarioModal(${h.id})"
                    class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-slate-100 transition-colors"
                    title="Editar" style="color: var(--app-primary);">
                <i data-lucide="pencil" class="w-4 h-4"></i>
            </button>
            <button type="button"
                    onclick="deleteHorario(${h.id}, '${esc(h.titulo).replace(/'/g,"\\'")}')
"                    class="w-8 h-8 rounded-lg flex items-center justify-center hover:bg-red-50 transition-colors text-red-500"
                    title="Excluir">
                <i data-lucide="trash-2" class="w-4 h-4"></i>
            </button>
        </div>
    </div>`;
}

// ─────────────────────────────────────────────────────────────────────────────
// HORÁRIO — MODAL (abrir / fechar)
// ─────────────────────────────────────────────────────────────────────────────
async function openHorarioModal(id) {
    // Reset
    document.getElementById('horario-id').value      = '';
    document.getElementById('horario-titulo').value  = '';
    document.getElementById('horario-dia').value     = '';
    document.getElementById('horario-semana').value  = '';
    document.getElementById('horario-hora').value    = '';
    document.getElementById('horario-local').value   = '';
    document.getElementById('horario-obs').value     = '';
    document.getElementById('horario-ativo').checked = true;

    const overlay = document.getElementById('horario-modal-overlay');
    const title   = document.getElementById('horario-modal-title');
    const label   = document.getElementById('horario-submit-label');

    if (id) {
        title.textContent = 'Editar Horário';
        label.textContent = 'Salvar alterações';
        try {
            const res = await fetch(`../api/horarios.php?id=${id}`);
            const h   = await res.json();
            document.getElementById('horario-id').value      = h.id;
            document.getElementById('horario-titulo').value  = h.titulo || '';
            document.getElementById('horario-dia').value     = h.dia_semana || '';
            document.getElementById('horario-semana').value  = h.semana_do_mes || '';
            document.getElementById('horario-hora').value    = h.horario ? h.horario.slice(0,5) : '';
            document.getElementById('horario-local').value   = h.local_evento || '';
            document.getElementById('horario-obs').value     = h.observacao || '';
            document.getElementById('horario-ativo').checked = h.ativo == 1;
        } catch (e) {
            showToast('Erro ao carregar horário.', 'error');
            return;
        }
    } else {
        title.textContent = 'Novo Horário';
        label.textContent = 'Salvar';
    }

    overlay.classList.remove('hidden');
    overlay.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    lucide.createIcons();
}

function closeHorarioModal() {
    const overlay = document.getElementById('horario-modal-overlay');
    overlay.classList.add('hidden');
    overlay.style.display = '';
    document.body.style.overflow = '';
}

// ─────────────────────────────────────────────────────────────────────────────
// HORÁRIO — SUBMIT
// ─────────────────────────────────────────────────────────────────────────────
async function submitHorario(e) {
    e.preventDefault();
    if (!selectedMinisterioId) return;

    const id     = document.getElementById('horario-id').value;
    const titulo = document.getElementById('horario-titulo').value.trim();
    const dia    = document.getElementById('horario-dia').value;
    const hora   = document.getElementById('horario-hora').value;

    if (!titulo) { showToast('O título é obrigatório.', 'error'); return; }
    if (!dia)    { showToast('Selecione o dia da semana.', 'error'); return; }
    if (!hora)   { showToast('O horário é obrigatório.', 'error'); return; }

    const btn   = document.getElementById('horario-submit-btn');
    const label = document.getElementById('horario-submit-label');
    btn.disabled = true;
    label.textContent = 'Salvando...';

    const semanaVal = document.getElementById('horario-semana').value;
    const payload = {
        ministerio_id : selectedMinisterioId,
        titulo        : titulo,
        dia_semana    : dia,
        semana_do_mes : semanaVal ? parseInt(semanaVal) : null,
        horario       : hora,
        local_evento  : document.getElementById('horario-local').value.trim() || null,
        observacao    : document.getElementById('horario-obs').value.trim()   || null,
        ativo         : document.getElementById('horario-ativo').checked,
    };

    const url    = id ? `../api/horarios.php?id=${id}` : '../api/horarios.php';
    const method = id ? 'PUT' : 'POST';

    try {
        const res  = await fetch(url, {
            method,
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': CSRF,
            },
            body: JSON.stringify(payload),
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.error || 'Erro desconhecido');

        showToast(id ? 'Horário atualizado!' : 'Horário criado!');
        closeHorarioModal();
        loadHorarios(selectedMinisterioId);
    } catch (err) {
        showToast(err.message, 'error');
    } finally {
        btn.disabled      = false;
        label.textContent = id ? 'Salvar alterações' : 'Salvar';
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// HORÁRIO — DELETE
// ─────────────────────────────────────────────────────────────────────────────
async function deleteHorario(id, nome) {
    const ok = await confirmDialog(`Excluir o horário "${nome}"? Esta ação não pode ser desfeita.`);
    if (!ok) return;

    try {
        const res  = await fetch(`../api/horarios.php?id=${id}`, {
            method : 'DELETE',
            headers: { 'X-CSRF-Token': CSRF },
        });
        const json = await res.json();
        if (!res.ok) throw new Error(json.error || 'Erro desconhecido');

        showToast('Horário excluído.');
        loadHorarios(selectedMinisterioId);
    } catch (err) {
        showToast(err.message, 'error');
    }
}

// ─────────────────────────────────────────────────────────────────────────────
// TECLADO: ESC fecha modais
// ─────────────────────────────────────────────────────────────────────────────
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeEventoModal();
        closeHorarioModal();
        closeConfirm();
    }
});

// ─────────────────────────────────────────────────────────────────────────────
// INIT: seleciona primeiro ministério automaticamente
// ─────────────────────────────────────────────────────────────────────────────
lucide.createIcons();

if (MINISTERIOS.length > 0) {
    // Ativa aba padrão visualmente
    document.getElementById('panel-eventos')?.classList.remove('hidden');
    document.getElementById('panel-horarios')?.classList.add('hidden');
    document.getElementById('panel-empty')?.classList.add('hidden');

    selectMinisterio(MINISTERIOS[0].id, MINISTERIOS[0].nome);
}
</script>
</body>
</html>
