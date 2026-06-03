<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = get_session_user(); // calendário é público — não redireciona
$tema = get_tema();
$_com = (bool)($tema['mod_comunidade'] ?? 0);

// WhatsApp da igreja para contato sobre PGMs (visitantes não logados)
$_uid_cal    = get_current_unidade_id();
$_sobre_cal  = db_row('SELECT whatsapp, telefone FROM pagina_sobre WHERE unidade_id = ?', [$_uid_cal]);
$_unit_cal   = db_row('SELECT whatsapp FROM unidades WHERE id = ? AND ativa = 1', [$_uid_cal]);
$_wpp_raw    = preg_replace('/\D/', '', $_sobre_cal['whatsapp'] ?? '');
if (empty($_wpp_raw)) $_wpp_raw = preg_replace('/\D/', '', $_unit_cal['whatsapp'] ?? '');
if (empty($_wpp_raw)) $_wpp_raw = preg_replace('/\D/', '', $_sobre_cal['telefone'] ?? '');
$_wpp_pgm_link = null;
if (!empty($_wpp_raw)) {
    $_wpp_nome    = $tema['nome_igreja'] ?? APP_NAME;
    $_wpp_text    = urlencode("Olá, gostaria de saber mais sobre os PGMs da {$_wpp_nome}.");
    $_wpp_pgm_link = "https://wa.me/{$_wpp_raw}?text={$_wpp_text}";
}

// PGMs: visíveis para todos, mas com campos diferentes por nível de acesso
// Logado: mostra tudo. Não logado: só nome, dia, horário e telefone do líder.
$pgms_data = [];
try {
    if ($user) {
        $pgms_data = db_query(
            "SELECT id, nome_grupo, lider_pgm, telefone_lider, endereco, link_maps, dia_semana,
                    TIME_FORMAT(horario, '%H:%i') AS horario
             FROM pgms WHERE ativo = 1 ORDER BY dia_semana, horario",
            []
        );
    } else {
        $pgms_data = db_query(
            "SELECT id, nome_grupo, dia_semana, telefone_lider,
                    TIME_FORMAT(horario, '%H:%i') AS horario
             FROM pgms WHERE ativo = 1 ORDER BY dia_semana, horario",
            []
        );
    }
} catch (\Throwable $e) {
    // Fallback: telefone_lider ainda não existe (migração pendente)
    try {
        if ($user) {
            $pgms_data = db_query(
                "SELECT id, nome_grupo, lider_pgm, NULL AS telefone_lider, endereco, link_maps, dia_semana,
                        TIME_FORMAT(horario, '%H:%i') AS horario
                 FROM pgms WHERE ativo = 1 ORDER BY dia_semana, horario",
                []
            );
        } else {
            $pgms_data = db_query(
                "SELECT id, nome_grupo, dia_semana, NULL AS telefone_lider,
                        TIME_FORMAT(horario, '%H:%i') AS horario
                 FROM pgms WHERE ativo = 1 ORDER BY dia_semana, horario",
                []
            );
        }
    } catch (\Throwable $e2) {}
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário Geral — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> --font-body: 'Plus Jakarta Sans', system-ui, sans-serif; }
        body { font-family: var(--font-body); -webkit-font-smoothing: antialiased; background-color: var(--app-bg); color: var(--app-text); }

        /* Bottom sheets */
        .sheet { transform: translateY(100%); transition: transform .3s cubic-bezier(.32,1.1,.44,1); }
        .sheet.open { transform: translateY(0); }
        .sheet-overlay { opacity: 0; pointer-events: none; transition: opacity .22s; }
        .sheet-overlay.open { opacity: 1; pointer-events: all; }

        /* Tab buttons */
        .tab-btn { transition: all .15s; }
        .tab-btn.active { background-color: var(--app-primary); color: var(--app-primary-text) !important; }

        /* Event / horario cards */
        .item-card { transition: background-color .1s; cursor: pointer; -webkit-tap-highlight-color: transparent; }
        .item-card:active { background-color: color-mix(in srgb, var(--app-primary) 7%, var(--app-card) 93%); }

        /* Calendar grid */
        .cal-day { border-radius: 10px; user-select: none; -webkit-tap-highlight-color: transparent; position: relative; }
        .cal-day.clickable { cursor: pointer; }
        .cal-day.clickable:active { background-color: color-mix(in srgb, var(--app-primary) 12%, transparent) !important; }

        /* Day number badge for event days */
        .day-badge {
            width: 28px; height: 28px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            font-size: 13px; font-weight: 700;
            margin: 0 auto;
        }
        .day-badge.today-badge {
            background-color: var(--app-primary);
            color: var(--app-primary-text);
        }
        .day-badge.event-badge {
            background-color: color-mix(in srgb, var(--app-primary) 18%, transparent);
            color: var(--app-primary);
            font-weight: 700;
        }
        .day-badge.plain { color: var(--app-text); font-weight: 500; }

        .dot { width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; }
        .dot-hollow { width: 5px; height: 5px; border-radius: 50%; flex-shrink: 0; border: 1.5px solid; background: transparent; }
        .dot-pgm { width: 5px; height: 5px; border-radius: 2px; flex-shrink: 0; }

        /* Bottom nav */
        .bottom-nav-link { color: var(--app-muted); transition: color .18s, background-color .18s; -webkit-tap-highlight-color: transparent; }
        .bottom-nav-link.active { color: var(--app-primary); background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); }

        /* Desktop: two-column layout — always show both views */
        @media (min-width: 768px) {
            #view-calendario { display: block !important; }
            #view-lista      { display: block !important; }
        }

        /* Desktop: sheet as centered modal card */
        @media (min-width: 768px) {
            .sheet {
                left: 50% !important;
                right: auto !important;
                transform: translateX(-50%) translateY(100%);
                width: 480px;
                border-radius: 16px !important;
                bottom: 24px !important;
            }
            .sheet.open { transform: translateX(-50%) translateY(0); }
        }
    </style>
</head>
<body class="min-h-screen" style="background-color: var(--app-bg); color: var(--app-text);">

    <!-- Header -->
    <header class="sticky top-0 z-40 border-b" style="background-color: var(--app-card); border-color: var(--app-border);">
        <div class="flex items-center gap-3 px-4 h-14 max-w-6xl mx-auto">
            <a href="index.php" class="p-1.5 -ml-1.5 rounded-lg hover:bg-black/5 transition-colors" style="color: var(--app-muted);">
                <i data-lucide="arrow-left" class="w-5 h-5"></i>
            </a>
            <h1 class="flex-1 font-semibold text-base truncate" style="color: var(--app-text);">Calendário da Igreja</h1>
            <!-- Tabs: mobile only -->
            <div class="flex gap-0.5 rounded-xl p-1 md:hidden" style="background-color: var(--app-bg);">
                <button id="tab-lista" onclick="setView('lista')"
                    class="tab-btn active flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold"
                    style="color: var(--app-primary-text);">
                    <i data-lucide="list" class="w-3.5 h-3.5"></i> Lista
                </button>
                <button id="tab-cal" onclick="setView('calendario')"
                    class="tab-btn flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold"
                    style="color: var(--app-muted);">
                    <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i> Calendário
                </button>
            </div>
            <!-- Desktop label -->
            <span class="hidden md:inline-flex items-center gap-1.5 text-xs font-medium px-3 py-1.5 rounded-lg"
                  style="background-color: color-mix(in srgb, var(--app-primary) 10%, transparent); color: var(--app-primary);">
                <i data-lucide="calendar-days" class="w-3.5 h-3.5"></i> Todos os ministérios
            </span>
        </div>
    </header>

    <!-- Two-column layout wrapper (desktop) / single column (mobile) -->
    <div class="md:flex md:max-w-6xl md:mx-auto md:h-[calc(100vh-56px)] md:overflow-hidden">

        <!-- ── LEFT: calendar panel (always visible on desktop, toggled on mobile) ── -->
        <aside class="md:w-[340px] md:flex-shrink-0 md:border-r md:overflow-y-auto"
               style="border-color: var(--app-border);">
            <div id="view-calendario" class="hidden px-4 pt-4 pb-6">
                <!-- Month navigation -->
                <div class="flex items-center justify-between mb-4">
                    <button onclick="prevMonth()" class="w-9 h-9 flex items-center justify-center rounded-xl transition-colors hover:bg-black/5" style="color: var(--app-text);">
                        <i data-lucide="chevron-left" class="w-5 h-5"></i>
                    </button>
                    <span id="cal-month-label" class="font-bold text-base" style="color: var(--app-text);"></span>
                    <button onclick="nextMonth()" class="w-9 h-9 flex items-center justify-center rounded-xl transition-colors hover:bg-black/5" style="color: var(--app-text);">
                        <i data-lucide="chevron-right" class="w-5 h-5"></i>
                    </button>
                </div>
                <!-- Weekday headers -->
                <div class="grid grid-cols-7 mb-1">
                    <?php foreach (['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'] as $dw): ?>
                    <div class="text-center text-[10px] font-bold py-1 uppercase tracking-wide" style="color: var(--app-muted);"><?= $dw ?></div>
                    <?php endforeach; ?>
                </div>
                <!-- Calendar cells -->
                <div id="cal-grid" class="grid grid-cols-7 gap-0.5"></div>
                <!-- Legend -->
                <div id="cal-legend" class="mt-4"></div>
            </div>
        </aside>

        <!-- ── RIGHT: list panel (always visible on desktop, toggled on mobile) ── -->
        <main class="flex-1 md:overflow-y-auto pb-28 md:pb-8">
            <div class="max-w-2xl mx-auto md:mx-0 md:max-w-none">

                <!-- Skeleton -->
                <div id="skeleton" class="px-4 pt-5 space-y-6">
                    <?php for ($i = 0; $i < 3; $i++): ?>
                    <div>
                        <div class="h-3.5 w-24 rounded-full mb-4 animate-pulse" style="background-color: var(--app-border);"></div>
                        <?php for ($j = 0; $j < 2; $j++): ?>
                        <div class="flex gap-3 mb-3">
                            <div class="w-12 h-14 rounded-xl animate-pulse flex-shrink-0" style="background-color: var(--app-border);"></div>
                            <div class="flex-1 space-y-2 pt-1">
                                <div class="h-4 rounded-full animate-pulse" style="background-color: var(--app-border); width: 65%;"></div>
                                <div class="h-3 rounded-full animate-pulse" style="background-color: var(--app-border); width: 42%;"></div>
                                <div class="h-3 rounded-full animate-pulse" style="background-color: var(--app-border); width: 55%;"></div>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <?php endfor; ?>
                </div>

                <!-- Empty state -->
                <div id="empty-state" class="hidden flex-col items-center justify-center py-20 px-8 text-center">
                    <div class="w-16 h-16 rounded-2xl mb-4 flex items-center justify-center"
                         style="background-color: color-mix(in srgb, var(--app-primary) 12%, transparent);">
                        <i data-lucide="calendar-x" class="w-8 h-8" style="color: var(--app-primary);"></i>
                    </div>
                    <p class="font-semibold mb-1" style="color: var(--app-text);">Nenhum evento encontrado</p>
                    <p class="text-sm" style="color: var(--app-muted);">Não há eventos ou horários cadastrados ainda.</p>
                </div>

                <!-- Lista View -->
                <div id="view-lista" class="px-4 pt-5 md:max-w-2xl"></div>

            </div>
        </main>

    </div><!-- end two-column wrapper -->

    <!-- ── Day sheet ───────────────────────────────────────── -->
    <div id="day-overlay" class="sheet-overlay fixed inset-0 bg-black/40" style="z-index:50;" onclick="closeDaySheet()"></div>
    <div id="day-sheet" class="sheet fixed bottom-0 left-0 right-0 rounded-t-2xl max-h-[72vh] flex flex-col overflow-hidden"
         style="z-index:51; background-color: var(--app-card);">
        <div class="flex-shrink-0 pt-3 px-4 pb-3 border-b" style="border-color: var(--app-border);">
            <div class="w-8 h-1 rounded-full mx-auto mb-3" style="background-color: var(--app-border);"></div>
            <p id="day-sheet-title" class="font-semibold text-base text-center" style="color: var(--app-text);"></p>
        </div>
        <div id="day-sheet-list" class="flex-1 overflow-y-auto px-4 py-3 space-y-2"></div>
    </div>

    <!-- ── Detail sheet ───────────────────────────────────── -->
    <div id="detail-overlay" class="sheet-overlay fixed inset-0 bg-black/50" style="z-index:60;" onclick="closeDetail()"></div>
    <div id="detail-sheet" class="sheet fixed bottom-0 left-0 right-0 rounded-t-2xl max-h-[88vh] flex flex-col overflow-hidden"
         style="z-index:61; background-color: var(--app-card);">
        <div class="flex-shrink-0 pt-3 px-4 pb-0 relative">
            <div class="w-8 h-1 rounded-full mx-auto mb-2" style="background-color: var(--app-border);"></div>
            <button onclick="closeDetail()" class="absolute top-3 right-4 p-1.5 rounded-lg" style="color: var(--app-muted);">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>
        <div id="detail-body" class="flex-1 overflow-y-auto px-4 pt-2 pb-10"></div>
    </div>

    <!-- ── Bottom nav ─────────────────────────────────────── -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 border-t"
         style="background-color: var(--app-card); border-color: var(--app-border); padding-bottom: env(safe-area-inset-bottom, 0px);">
        <div class="grid <?= $_com ? 'grid-cols-6' : 'grid-cols-5' ?> h-16">
            <a href="index.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="home" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Home</span>
            </a>
            <a href="eventos.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="calendar" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Eventos</span>
            </a>
            <a href="calendario-geral.php" class="bottom-nav-link active flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="calendar-days" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Calendário</span>
            </a>
            <a href="pgms.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="users" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">PGMs</span>
            </a>
            <?php if ($_com): ?>
            <a href="oracao.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="hand-helping" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Oração</span>
            </a>
            <a href="aniversariantes.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="cake" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Aniversário</span>
            </a>
            <?php else: ?>
            <a href="sobre.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
                <i data-lucide="info" class="w-4 h-4"></i>
                <span class="text-[9px] font-medium leading-none">Sobre</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
    lucide.createIcons();

    const MESES      = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    const DIAS_ABR   = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
    const DIAS_FULL  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
    const PALETTE    = ['#6366F1','#8B5CF6','#EC4899','#F59E0B','#10B981','#3B82F6','#EF4444','#14B8A6','#F97316','#84CC16'];

    // dia_semana → JS weekday number (0=Dom)
    const DIA_NUM = {
        'Domingo':0,'Segunda':1,'Segunda-feira':1,'Terça':2,'Terça-feira':2,'Terca':2,'Terca-feira':2,
        'Quarta':3,'Quarta-feira':3,'Quinta':4,'Quinta-feira':4,
        'Sexta':5,'Sexta-feira':5,'Sábado':6,'Sabado':6
    };

    const IS_LOGGED_IN   = <?= $user ? 'true' : 'false' ?>;
    const CHURCH_WPP     = <?= json_encode($_wpp_pgm_link, JSON_UNESCAPED_UNICODE) ?>;
    const allPgms        = <?= json_encode($pgms_data, JSON_UNESCAPED_UNICODE) ?>;

    let allEvents  = [];
    let allHorarios = [];
    let viewMode   = 'lista';
    const today    = new Date();
    let calYear    = today.getFullYear();
    let calMonth   = today.getMonth();

    function eColor(ministerioId) {
        if (!ministerioId) return 'var(--app-primary)';
        return PALETTE[((parseInt(ministerioId) - 1) % PALETTE.length)];
    }

    function parseEvDate(s) {
        if (!s) return null;
        const [date, time] = s.split(' ');
        const [y, m, d] = date.split('-').map(Number);
        const [hh, mm] = (time || '00:00').split(':').map(Number);
        return new Date(y, m - 1, d, hh, mm);
    }

    function fmtTime(s) {
        if (!s) return '';
        const parts = s.includes(' ') ? s.split(' ')[1] : s; // handle both DATETIME and TIME
        const [hh, mm] = parts.split(':').map(Number);
        if (hh === 0 && mm === 0) return '';
        return `${String(hh).padStart(2,'0')}h${mm > 0 ? String(mm).padStart(2,'0') : ''}`;
    }

    function esc(str) {
        if (str == null) return '';
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    // ── Fetch ────────────────────────────────────────────────
    async function fetchData() {
        try {
            const res = await fetch('api/agenda_geral.php');
            const data = res.ok ? await res.json() : {};
            allEvents   = Array.isArray(data.events)   ? data.events   : [];
            allHorarios = Array.isArray(data.horarios) ? data.horarios : [];
        } catch(e) { allEvents = []; allHorarios = []; }

        document.getElementById('skeleton').classList.add('hidden');

        if (allEvents.length === 0 && allHorarios.length === 0) {
            const el = document.getElementById('empty-state');
            el.classList.remove('hidden'); el.classList.add('flex');
            return;
        }
        // On desktop both panels are always visible — render both
        if (isDesktop()) {
            renderList();
            renderCalendar();
        } else {
            renderCurrentView();
        }
        lucide.createIcons();
    }

    // ── View switching ───────────────────────────────────────
    function isDesktop() { return window.innerWidth >= 768; }

    function setView(v) {
        viewMode = v;
        // On desktop CSS keeps both panels always visible; only toggle on mobile
        if (!isDesktop()) {
            document.getElementById('view-lista').classList.toggle('hidden', v !== 'lista');
            document.getElementById('view-calendario').classList.toggle('hidden', v !== 'calendario');
        }
        const tl = document.getElementById('tab-lista');
        const tc = document.getElementById('tab-cal');
        tl.classList.toggle('active', v === 'lista');
        tc.classList.toggle('active', v === 'calendario');
        tl.style.color = v === 'lista' ? 'var(--app-primary-text)' : 'var(--app-muted)';
        tc.style.color = v === 'calendario' ? 'var(--app-primary-text)' : 'var(--app-muted)';
        renderCurrentView();
        lucide.createIcons();
    }

    function renderCurrentView() {
        if (viewMode === 'lista') renderList();
        else renderCalendar();
    }

    // ── List View ─────────────────────────────────────────────
    function renderList() {
        const container = document.getElementById('view-lista');
        if (!allEvents.length && !allHorarios.length && !allPgms.length) { container.innerHTML = ''; return; }

        const groups = {};
        allEvents.forEach(ev => {
            const d = parseEvDate(ev.data_evento);
            if (!d) return;
            const key = `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}`;
            if (!groups[key]) groups[key] = { year: d.getFullYear(), month: d.getMonth(), events: [], horarios: [] };
            groups[key].events.push(ev);
        });

        // Add a single entry per month for horarios/PGMs (show under each upcoming month)
        if (allHorarios.length > 0 || allPgms.length > 0) {
            const now = new Date();
            for (let i = 0; i < 3; i++) {
                const yr = now.getFullYear() + Math.floor((now.getMonth() + i) / 12);
                const mo = (now.getMonth() + i) % 12;
                const key = `${yr}-${String(mo+1).padStart(2,'0')}`;
                if (!groups[key]) groups[key] = { year: yr, month: mo, events: [], horarios: [] };
                groups[key].horarios = allHorarios;
            }
        }

        let html = '';
        Object.keys(groups).sort().forEach(key => {
            const { year, month, events, horarios } = groups[key];
            html += `<div class="mb-8">
                <div class="flex items-center gap-3 mb-3">
                    <span class="text-[11px] font-bold uppercase tracking-widest whitespace-nowrap" style="color: var(--app-muted);">${MESES[month]} ${year}</span>
                    <div class="flex-1 h-px" style="background-color: var(--app-border);"></div>
                </div>
                <div class="space-y-2">`;

            events.forEach(ev => {
                const d = parseEvDate(ev.data_evento);
                const dia = d.getDate();
                const diaAbr = DIAS_ABR[d.getDay()];
                const hora = fmtTime(ev.data_evento);
                const cor = eColor(ev.ministerio_id);
                html += eventCard(ev.id, ev.tipo, cor, dia, diaAbr, ev.titulo, ev.ministerio_nome || 'Igreja', hora, ev.local_evento, false);
            });

            if (horarios.length > 0 || allPgms.length > 0) {
                html += `<div class="rounded-xl overflow-hidden mt-3" style="border: 1px solid var(--app-border);">
                    <div class="px-3 py-2 flex items-center gap-2" style="background-color: color-mix(in srgb, var(--app-primary) 6%, transparent);">
                        <i data-lucide="repeat" class="w-3.5 h-3.5 flex-shrink-0" style="color: var(--app-muted);"></i>
                        <span class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--app-muted);">Horários Fixos</span>
                    </div>`;
                horarios.forEach(h => {
                    const cor = eColor(h.ministerio_id);
                    html += `<div class="item-card flex items-center gap-3 px-3 py-2.5 border-t"
                                  style="border-color: var(--app-border);"
                                  onclick="openHorarioDetail(${h.id})">
                        <div class="w-1 self-stretch rounded-full flex-shrink-0" style="background-color:${cor};"></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-semibold leading-snug" style="color: var(--app-text);">${esc(h.titulo)}</p>
                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">
                                <span class="text-[11px] font-medium" style="color:${cor};">${esc(h.ministerio_nome)}</span>
                                <span class="text-[11px]" style="color: var(--app-muted);">${horarioOcorrencia(h)}${h.horario ? ' • ' + fmtTime(h.horario) : ''}</span>
                                ${h.local_evento ? `<span class="text-[11px] truncate max-w-[140px]" style="color: var(--app-muted);">${esc(h.local_evento)}</span>` : ''}
                            </div>
                        </div>
                        <i data-lucide="chevron-right" class="w-4 h-4 flex-shrink-0" style="color: var(--app-muted);"></i>
                    </div>`;
                });
                // PGMs: visível para todos (detalhes variam por nível de acesso)
                if (allPgms.length > 0) {
                    html += `<div class="px-3 py-2 flex items-center gap-2 border-t" style="background-color: color-mix(in srgb, var(--app-accent) 6%, transparent); border-color: var(--app-border);">
                        <i data-lucide="users" class="w-3.5 h-3.5 flex-shrink-0" style="color: var(--app-accent);"></i>
                        <span class="text-[11px] font-semibold uppercase tracking-wide" style="color: var(--app-accent);">Pequenos Grupos (PGMs)</span>
                    </div>`;
                    allPgms.forEach(p => {
                        const subInfo = IS_LOGGED_IN
                            ? `${p.lider_pgm ? '<span class="text-[11px] font-medium" style="color:var(--app-accent);">' + esc(p.lider_pgm) + '</span>' : ''}
                               <span class="text-[11px]" style="color: var(--app-muted);">Todo(a) ${esc(p.dia_semana)}${p.horario ? ' • ' + p.horario : ''}</span>`
                            : `<span class="text-[11px]" style="color: var(--app-muted);">Todo(a) ${esc(p.dia_semana)}${p.horario ? ' • ' + p.horario : ''}</span>`;
                        html += `<div class="item-card flex items-center gap-3 px-3 py-2.5 border-t"
                                      style="border-color: var(--app-border);"
                                      onclick="openPgmDetail(${p.id})">
                            <div class="w-1 self-stretch rounded flex-shrink-0" style="background-color:var(--app-accent);"></div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold leading-snug" style="color: var(--app-text);">${esc(p.nome_grupo)}</p>
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 mt-0.5">${subInfo}</div>
                            </div>
                            <i data-lucide="chevron-right" class="w-4 h-4 flex-shrink-0" style="color: var(--app-muted);"></i>
                        </div>`;
                    });
                }
                html += `</div>`;
            }

            html += `</div></div>`;
        });

        container.innerHTML = html;
    }

    function fmtSemana(s) {
        const ord = {1:'1º',2:'2º',3:'3º',4:'4º'};
        return s ? (ord[s] || s+'º') + ' ' : '';
    }
    function horarioOcorrencia(h) {
        return h.semana_do_mes
            ? `${fmtSemana(h.semana_do_mes)}${h.dia_semana} de cada mês`
            : `Todo(a) ${h.dia_semana}`;
    }
    function dayMatchesHorario(day, year, month, hor) {
        if (!hor.semana_do_mes) return true; // every week
        return Math.ceil(day / 7) === parseInt(hor.semana_do_mes);
    }

    function eventCard(id, tipo, cor, dia, diaAbr, titulo, ministerioNome, hora, local, compact) {
        return `<div class="item-card flex gap-3 rounded-2xl p-3"
                     style="background-color: var(--app-card);"
                     onclick="openEventDetail(${id}, '${tipo}')">
            <div class="flex-shrink-0 w-12 h-14 rounded-xl flex flex-col items-center justify-center"
                 style="background-color: color-mix(in srgb, ${cor} 14%, transparent);">
                <span class="text-xl font-bold leading-none" style="color: ${cor};">${dia}</span>
                <span class="text-[10px] font-semibold uppercase tracking-wide mt-0.5" style="color: ${cor};">${diaAbr}</span>
            </div>
            <div class="flex-1 min-w-0 py-0.5">
                <p class="font-semibold text-sm leading-snug mb-1.5 pr-2" style="color: var(--app-text);">${esc(titulo)}</p>
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-full"
                          style="background-color: color-mix(in srgb, ${cor} 12%, transparent); color: ${cor};">${esc(ministerioNome)}</span>
                    ${hora ? `<span class="text-[11px] flex items-center gap-0.5" style="color: var(--app-muted);"><i data-lucide="clock" class="w-3 h-3"></i> ${hora}</span>` : ''}
                    ${local ? `<span class="text-[11px] flex items-center gap-0.5 max-w-[150px] truncate" style="color: var(--app-muted);"><i data-lucide="map-pin" class="w-3 h-3"></i> ${esc(local)}</span>` : ''}
                </div>
            </div>
            <div class="flex-shrink-0 self-center" style="color: var(--app-muted);">
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
            </div>
        </div>`;
    }

    // ── Calendar View ─────────────────────────────────────────
    function prevMonth() { calMonth--; if (calMonth < 0) { calMonth=11; calYear--; } renderCalendar(); lucide.createIcons(); }
    function nextMonth() { calMonth++; if (calMonth > 11) { calMonth=0; calYear++; } renderCalendar(); lucide.createIcons(); }

    function renderCalendar() {
        document.getElementById('cal-month-label').textContent = `${MESES[calMonth]} ${calYear}`;

        const firstDay    = new Date(calYear, calMonth, 1).getDay();
        const daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

        // event map: day → [events]
        const evMap = {};
        allEvents.forEach(ev => {
            const d = parseEvDate(ev.data_evento);
            if (!d || d.getFullYear() !== calYear || d.getMonth() !== calMonth) return;
            const day = d.getDate();
            if (!evMap[day]) evMap[day] = [];
            evMap[day].push(ev);
        });

        // horario map: weekday → [horarios]
        const horMap = {};
        allHorarios.forEach(h => {
            const wday = DIA_NUM[h.dia_semana];
            if (wday === undefined) return;
            if (!horMap[wday]) horMap[wday] = [];
            horMap[wday].push(h);
        });

        // pgm map: weekday → [pgms] (visível para todos)
        const pgmMap = {};
        allPgms.forEach(p => {
            const wday = DIA_NUM[p.dia_semana];
            if (wday === undefined) return;
            if (!pgmMap[wday]) pgmMap[wday] = [];
            pgmMap[wday].push(p);
        });

        const tDay = today.getDate(), tMon = today.getMonth(), tYr = today.getFullYear();
        let html = '';

        for (let i = 0; i < firstDay; i++) html += `<div></div>`;

        for (let day = 1; day <= daysInMonth; day++) {
            const isToday  = day === tDay && calMonth === tMon && calYear === tYr;
            const dayEvs   = evMap[day] || [];
            const wday     = new Date(calYear, calMonth, day).getDay();
            const dayHors  = (horMap[wday] || []).filter(hor => dayMatchesHorario(day, calYear, calMonth, hor));
            const dayPgms  = pgmMap[wday] || [];
            const hasEvs   = dayEvs.length > 0;
            const hasHors  = dayHors.length > 0;
            const hasPgms  = dayPgms.length > 0;
            const clickable = hasEvs || hasHors || hasPgms;

            // Badge style
            let badgeClass = 'plain';
            let badgeStyle = '';
            if (isToday) {
                badgeClass = 'today-badge';
            } else if (hasEvs) {
                badgeClass = 'event-badge';
            }

            // Dots for events (filled) and horarios (hollow)
            let dots = '';
            const evColors = [...new Set(dayEvs.map(e => eColor(e.ministerio_id)))].slice(0,3);
            const horColors = [...new Set(dayHors.map(h => eColor(h.ministerio_id)))].slice(0, hasEvs ? 0 : 3);

            evColors.forEach(c => {
                dots += `<div class="dot" style="background-color:${c};"></div>`;
            });
            horColors.forEach(c => {
                dots += `<div class="dot-hollow" style="border-color:${c};"></div>`;
            });
            if (hasPgms) {
                dots += `<div class="dot-pgm" style="background-color:var(--app-accent);"></div>`;
            }

            // Cell background
            let cellBg = '';
            if (hasEvs && !isToday) cellBg = `background-color: color-mix(in srgb, var(--app-primary) 6%, transparent);`;

            html += `<div class="cal-day ${clickable ? 'clickable' : ''} flex flex-col items-center justify-center gap-1 py-1.5 min-h-[46px]"
                style="${cellBg}"
                ${clickable ? `onclick="openDaySheet(${day},${calMonth},${calYear})"` : ''}>
                <div class="day-badge ${badgeClass}" style="display:flex; align-items:center; justify-content:center; ${badgeStyle}">${day}</div>
                <div class="flex gap-0.5 items-center min-h-[6px]">${dots}</div>
            </div>`;
        }

        document.getElementById('cal-grid').innerHTML = html;

        // Legend
        const minis = {};
        allEvents.forEach(ev => {
            const d = parseEvDate(ev.data_evento);
            if (d && d.getFullYear() === calYear && d.getMonth() === calMonth)
                minis[ev.ministerio_id || 'ig'] = { nome: ev.ministerio_nome || 'Igreja', id: ev.ministerio_id, type: 'event' };
        });
        allHorarios.forEach(h => {
            if (!minis[h.ministerio_id]) minis[h.ministerio_id] = { nome: h.ministerio_nome, id: h.ministerio_id, type: 'horario' };
        });

        const legendItems = Object.values(minis);
        if (legendItems.length > 0) {
            let leg = `<div class="flex flex-wrap gap-2">`;
            legendItems.forEach(m => {
                const cor = eColor(m.id);
                const dotHtml = m.type === 'event'
                    ? `<span class="dot flex-shrink-0" style="background-color:${cor};"></span>`
                    : `<span class="dot-hollow flex-shrink-0" style="border-color:${cor};"></span>`;
                leg += `<span class="flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-1 rounded-full"
                    style="background-color: color-mix(in srgb, ${cor} 10%, transparent); color: ${cor};">
                    ${dotHtml} ${esc(m.nome)}
                </span>`;
            });
            if (allPgms.length > 0) {
                leg += `<span class="flex items-center gap-1.5 text-[11px] font-medium px-2.5 py-1 rounded-full"
                    style="background-color: color-mix(in srgb, var(--app-accent) 12%, transparent); color: var(--app-accent);">
                    <span class="dot-pgm flex-shrink-0" style="background-color:var(--app-accent);"></span> PGMs
                </span>`;
            }
            leg += `</div>`;
            const pgmNote = allPgms.length > 0 ? ' &nbsp;■ PGM' : '';
            leg += `<p class="text-[10px] mt-2" style="color: var(--app-muted);">● evento específico &nbsp;○ horário fixo${pgmNote}</p>`;
            document.getElementById('cal-legend').innerHTML = leg;
        } else {
            document.getElementById('cal-legend').innerHTML = '';
        }
    }

    // ── Day Sheet ─────────────────────────────────────────────
    function openDaySheet(day, month, year) {
        const d     = new Date(year, month, day);
        const wday  = d.getDay();
        document.getElementById('day-sheet-title').textContent =
            `${day} de ${MESES[month]} — ${DIAS_FULL[wday]}`;

        const dayEvs = allEvents.filter(ev => {
            const ed = parseEvDate(ev.data_evento);
            return ed && ed.getDate() === day && ed.getMonth() === month && ed.getFullYear() === year;
        });
        const dayHors = allHorarios.filter(h =>
            DIA_NUM[h.dia_semana] === wday && dayMatchesHorario(day, year, month, h)
        );
        const dayPgms = allPgms.filter(p => DIA_NUM[p.dia_semana] === wday);

        let html = '';

        if (dayEvs.length > 0) {
            html += `<p class="text-[10px] font-bold uppercase tracking-widest mb-2" style="color: var(--app-muted);">Eventos</p>`;
            dayEvs.forEach(ev => {
                const cor  = eColor(ev.ministerio_id);
                const hora = fmtTime(ev.data_evento);
                html += `<div class="item-card flex gap-3 rounded-xl p-3 mb-2" style="background-color: var(--app-bg);"
                    onclick="openEventDetail(${ev.id}, '${ev.tipo}')">
                    <div class="w-1 rounded-full flex-shrink-0 self-stretch" style="background-color:${cor};"></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm" style="color: var(--app-text);">${esc(ev.titulo)}</p>
                        <div class="flex flex-wrap gap-2 mt-0.5">
                            <span class="text-[11px] font-medium" style="color:${cor};">${esc(ev.ministerio_nome || 'Igreja')}</span>
                            ${hora ? `<span class="text-[11px]" style="color: var(--app-muted);">${hora}</span>` : ''}
                            ${ev.local_evento ? `<span class="text-[11px] truncate max-w-[140px]" style="color: var(--app-muted);">${esc(ev.local_evento)}</span>` : ''}
                        </div>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 flex-shrink-0 self-center" style="color: var(--app-muted);"></i>
                </div>`;
            });
        }

        if (dayHors.length > 0) {
            html += `<p class="text-[10px] font-bold uppercase tracking-widest mt-3 mb-2" style="color: var(--app-muted);">Horários Fixos</p>`;
            dayHors.forEach(h => {
                const cor = eColor(h.ministerio_id);
                html += `<div class="item-card flex gap-3 rounded-xl p-3 mb-2" style="background-color: var(--app-bg);"
                    onclick="openHorarioDetail(${h.id})">
                    <div class="w-1 rounded-full flex-shrink-0 self-stretch" style="background-color:${cor}; opacity:0.6;"></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm" style="color: var(--app-text);">${esc(h.titulo)}</p>
                        <div class="flex flex-wrap gap-2 mt-0.5">
                            <span class="text-[11px] font-medium" style="color:${cor};">${esc(h.ministerio_nome)}</span>
                            ${h.horario ? `<span class="text-[11px]" style="color: var(--app-muted);">${fmtTime(h.horario)}</span>` : ''}
                            ${h.local_evento ? `<span class="text-[11px] truncate max-w-[130px]" style="color: var(--app-muted);">${esc(h.local_evento)}</span>` : ''}
                        </div>
                    </div>
                    <i data-lucide="repeat" class="w-4 h-4 flex-shrink-0 self-center" style="color: var(--app-muted);"></i>
                </div>`;
            });
        }

        if (dayPgms.length > 0) {
            html += `<p class="text-[10px] font-bold uppercase tracking-widest mt-3 mb-2" style="color: var(--app-accent);">Pequenos Grupos (PGMs)</p>`;
            dayPgms.forEach(p => {
                html += `<div class="item-card flex gap-3 rounded-xl p-3 mb-2" style="background-color: var(--app-bg);"
                    onclick="openPgmDetail(${p.id})">
                    <div class="w-1 rounded-full flex-shrink-0 self-stretch dot-pgm" style="background-color:var(--app-accent); border-radius: 2px;"></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm" style="color: var(--app-text);">${esc(p.nome_grupo)}</p>
                        <div class="flex flex-wrap gap-2 mt-0.5">
                            <span class="text-[11px] font-medium" style="color:var(--app-accent);">${esc(p.lider_pgm)}</span>
                            ${p.horario ? `<span class="text-[11px]" style="color: var(--app-muted);">${p.horario}</span>` : ''}
                            ${p.endereco ? `<span class="text-[11px] truncate max-w-[130px]" style="color: var(--app-muted);">${esc(p.endereco)}</span>` : ''}
                        </div>
                    </div>
                    <i data-lucide="users" class="w-4 h-4 flex-shrink-0 self-center" style="color: var(--app-muted);"></i>
                </div>`;
            });
        }

        document.getElementById('day-sheet-list').innerHTML = html;
        document.getElementById('day-overlay').classList.add('open');
        document.getElementById('day-sheet').classList.add('open');
        lucide.createIcons();
    }

    function closeDaySheet() {
        document.getElementById('day-overlay').classList.remove('open');
        document.getElementById('day-sheet').classList.remove('open');
    }

    // ── Event Detail ──────────────────────────────────────────
    function openEventDetail(id, tipo) {
        const ev = allEvents.find(e => String(e.id) === String(id) && e.tipo === tipo);
        if (!ev) return;

        const cor = eColor(ev.ministerio_id);
        const hora = fmtTime(ev.data_evento);
        const d = parseEvDate(ev.data_evento);
        const diaTexto = d
            ? `${DIAS_FULL[d.getDay()]}, ${d.getDate()} de ${MESES[d.getMonth()]} de ${d.getFullYear()}${hora ? ' às ' + hora : ''}`
            : '';

        let extras = '';
        if (ev.valor && String(ev.valor).trim() && String(ev.valor) !== '0')
            extras += detailRow('ticket', 'Valor', ev.valor);
        if (ev.vestimenta)   extras += detailRow('shirt', 'Vestimenta', ev.vestimenta);
        if (ev.o_que_levar)  extras += detailRow('package', 'O que levar', ev.o_que_levar);

        const inscBtn = ev.link_inscricao
            ? `<a href="${esc(ev.link_inscricao)}" target="_blank" rel="noopener"
                  class="flex items-center justify-center gap-2 mt-3 rounded-xl px-4 py-3 text-sm font-semibold text-white"
                  style="background-color:${cor};">
                  <i data-lucide="external-link" class="w-4 h-4"></i> Inscrições / Link
               </a>` : '';

        const minBtn = ev.ministerio_slug
            ? `<a href="ministerio.php?slug=${esc(ev.ministerio_slug)}"
                  class="flex items-center justify-center gap-2 mt-2 rounded-xl px-4 py-3 text-sm font-semibold"
                  style="background-color: color-mix(in srgb,${cor} 12%,transparent); color:${cor};">
                  <i data-lucide="arrow-right" class="w-4 h-4"></i> Ver Ministério
               </a>` : '';

        showDetail(`
            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full inline-block mb-3"
                  style="background-color: color-mix(in srgb,${cor} 12%,transparent); color:${cor};">
                ${esc(ev.ministerio_nome || 'Igreja')}
            </span>
            <h2 class="text-xl font-bold leading-snug mb-4" style="color: var(--app-text);">${esc(ev.titulo)}</h2>
            <div class="rounded-xl overflow-hidden mb-1" style="border:1px solid var(--app-border);">
                ${diaTexto ? detailRow('calendar','Data',diaTexto) : ''}
                ${ev.local_evento ? detailRow('map-pin','Local',ev.local_evento) : ''}
                ${extras}
            </div>
            ${ev.descricao ? `<p class="text-sm leading-relaxed mt-4" style="color: var(--app-text);">${esc(ev.descricao).replace(/\n/g,'<br>')}</p>` : ''}
            ${inscBtn}${minBtn}
        `);
    }

    // ── Horario Detail ────────────────────────────────────────
    function openHorarioDetail(id) {
        const h = allHorarios.find(r => String(r.id) === String(id));
        if (!h) return;

        const cor  = eColor(h.ministerio_id);
        const hora = fmtTime(h.horario);

        const minBtn = h.ministerio_slug
            ? `<a href="ministerio.php?slug=${esc(h.ministerio_slug)}"
                  class="flex items-center justify-center gap-2 mt-3 rounded-xl px-4 py-3 text-sm font-semibold"
                  style="background-color: color-mix(in srgb,${cor} 12%,transparent); color:${cor};">
                  <i data-lucide="arrow-right" class="w-4 h-4"></i> Ver Ministério
               </a>` : '';

        showDetail(`
            <span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full inline-block mb-1"
                  style="background-color: color-mix(in srgb,${cor} 12%,transparent); color:${cor};">
                ${esc(h.ministerio_nome)}
            </span>
            <span class="text-[10px] font-semibold uppercase tracking-wider px-2 py-0.5 rounded-full inline-block mb-3 ml-1"
                  style="background-color: color-mix(in srgb, var(--app-muted) 15%, transparent); color: var(--app-muted);">
                Recorrente
            </span>
            <h2 class="text-xl font-bold leading-snug mb-4" style="color: var(--app-text);">${esc(h.titulo)}</h2>
            <div class="rounded-xl overflow-hidden mb-1" style="border:1px solid var(--app-border);">
                ${detailRow('repeat', 'Dia', horarioOcorrencia(h))}
                ${hora ? detailRow('clock', 'Horário', hora) : ''}
                ${h.local_evento ? detailRow('map-pin','Local',h.local_evento) : ''}
                ${h.observacao ? detailRow('info','Observação',h.observacao) : ''}
            </div>
            ${minBtn}
        `);
    }

    // ── PGM Detail ────────────────────────────────────────────
    function openPgmDetail(id) {
        const p = allPgms.find(r => String(r.id) === String(id));
        if (!p) return;

        const tag = `<span class="text-[11px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full inline-block mb-3"
              style="background-color: color-mix(in srgb,var(--app-accent) 15%,transparent); color:var(--app-accent);">
            Pequeno Grupo
        </span>`;
        const title = `<h2 class="text-xl font-bold leading-snug mb-4" style="color: var(--app-text);">${esc(p.nome_grupo)}</h2>`;
        const quando = detailRow('repeat', 'Quando', 'Todo(a) ' + p.dia_semana + (p.horario ? ' às ' + p.horario : ''));

        if (IS_LOGGED_IN) {
            // Membro: mostra tudo
            const mapsBtn = p.link_maps
                ? `<a href="${esc(p.link_maps)}" target="_blank" rel="noopener"
                      class="flex items-center justify-center gap-2 mt-3 rounded-xl px-4 py-3 text-sm font-semibold"
                      style="background-color:var(--app-accent); color:#1a1a1a;">
                      <i data-lucide="map-pin" class="w-4 h-4"></i> Ver no Maps
                   </a>` : '';
            const waBtn = p.telefone_lider
                ? `<a href="https://wa.me/55${p.telefone_lider.replace(/\D/g,'')}" target="_blank" rel="noopener"
                      class="flex items-center justify-center gap-2 mt-2 rounded-xl px-4 py-3 text-sm font-semibold"
                      style="background-color:#25d366; color:#fff;">
                      <i data-lucide="message-circle" class="w-4 h-4"></i> WhatsApp do Líder
                   </a>` : '';
            showDetail(`${tag}${title}
                <div class="rounded-xl overflow-hidden mb-1" style="border:1px solid var(--app-border);">
                    ${p.lider_pgm ? detailRow('user','Líder',p.lider_pgm) : ''}
                    ${quando}
                    ${p.endereco ? detailRow('map-pin','Endereço',p.endereco) : ''}
                    ${p.telefone_lider ? detailRow('phone','Telefone',p.telefone_lider) : ''}
                </div>
                ${mapsBtn}${waBtn}
            `);
        } else {
            // Visitante: nome + dia + botão WhatsApp da IGREJA
            const waBtn = CHURCH_WPP
                ? `<a href="${esc(CHURCH_WPP)}" target="_blank" rel="noopener"
                      class="flex items-center justify-center gap-2 mt-3 rounded-xl px-4 py-3 text-sm font-semibold"
                      style="background-color:#25d366; color:#fff;">
                      <i data-lucide="message-circle" class="w-4 h-4"></i> Falar com a Igreja
                   </a>` : '';
            const loginMsg = `<a href="login.php"
                class="flex items-center justify-center gap-2 mt-2 rounded-xl px-4 py-3 text-sm font-semibold border"
                style="border-color:var(--app-border); color:var(--app-primary);">
                <i data-lucide="log-in" class="w-4 h-4"></i> Fazer login para ver detalhes
            </a>`;
            showDetail(`${tag}${title}
                <div class="rounded-xl overflow-hidden mb-1" style="border:1px solid var(--app-border);">
                    ${quando}
                </div>
                ${waBtn}
                ${loginMsg}
            `);
        }
    }

    function detailRow(icon, label, value) {
        return `<div class="flex items-start gap-3 px-4 py-3 border-b last:border-b-0" style="border-color: var(--app-border);">
            <i data-lucide="${icon}" class="w-4 h-4 flex-shrink-0 mt-0.5" style="color: var(--app-muted);"></i>
            <div class="min-w-0">
                <p class="text-[10px] uppercase tracking-wide font-semibold mb-0.5" style="color: var(--app-muted);">${label}</p>
                <p class="text-sm" style="color: var(--app-text);">${esc(String(value))}</p>
            </div>
        </div>`;
    }

    function showDetail(html) {
        document.getElementById('detail-body').innerHTML = `<div>${html}</div>`;
        document.getElementById('detail-overlay').classList.add('open');
        document.getElementById('detail-sheet').classList.add('open');
        lucide.createIcons();
    }

    function closeDetail() {
        document.getElementById('detail-overlay').classList.remove('open');
        document.getElementById('detail-sheet').classList.remove('open');
    }

    // ── Init ──────────────────────────────────────────────────
    fetchData();
    </script>
</body>
</html>
