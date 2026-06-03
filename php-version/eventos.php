<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = get_session_user();
$tema = get_tema();

// Fetch all active banners ordered smartly: upcoming first, no-date second, past last
$banners = db_query(
    "SELECT * FROM banners WHERE ativo = 1
     ORDER BY
         CASE
             WHEN data_evento IS NULL THEN 1
             WHEN data_evento >= NOW() THEN 0
             ELSE 2
         END,
         data_evento ASC,
         ordem ASC,
         created_at DESC"
);

$futuros = array_filter($banners, fn($b) => empty($b['data_evento']) || strtotime($b['data_evento']) >= time());
$passados = array_filter($banners, fn($b) => !empty($b['data_evento']) && strtotime($b['data_evento']) < time());

// Helper: format event date in PT-BR
function fmt_evento_date(string $date): string {
    $ts = strtotime($date);
    if (!$ts) return '';
    setlocale(LC_TIME, 'pt_BR.UTF-8', 'Portuguese_Brazil.1252', 'pt_BR');
    $dias  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
    $meses = ['','janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
    $diaSem = $dias[(int) date('w', $ts)];
    $dia    = date('d', $ts);
    $mes    = $meses[(int) date('n', $ts)];
    $ano    = date('Y', $ts);
    $hora   = date('H:i', $ts);
    return "{$diaSem}, {$dia} de {$mes} de {$ano} às {$hora}";
}

function fmt_short_date(string $date): string {
    $ts = strtotime($date);
    if (!$ts) return '';
    $meses = ['','jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
    return date('d', $ts) . ' de ' . $meses[(int) date('n', $ts)];
}

function fmt_hora(string $date): string {
    $ts = strtotime($date);
    return $ts ? date('H:i', $ts) : '';
}

function fmt_valor(mixed $valor): string {
    if ($valor === null || $valor === '') return '';
    $n = (float) $valor;
    if ($n === 0.0) return 'Gratuito';
    return 'R$ ' . number_format($n, 2, ',', '.');
}

function is_hoje(string $date): bool {
    return date('Y-m-d', strtotime($date)) === date('Y-m-d');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Eventos — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        body { font-family: 'Plus Jakarta Sans', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        /* Bottom tab bar */
        .bottom-nav-link { color: var(--app-muted); transition: color .18s, background-color .18s; -webkit-tap-highlight-color: transparent; }
        .bottom-nav-link.active { color: var(--app-primary); background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); }
        /* Fade-in on scroll */
        .js .fade-in-up { opacity: 0; transform: translateY(16px); transition: opacity .45s ease, transform .45s ease; }
        .js .fade-in-up.visible { opacity: 1; transform: translateY(0); }
    </style>
    <script>document.documentElement.classList.add('js')</script>
    <style>
        @keyframes slideUp {
            from { transform: translateY(100%); opacity: 0; }
            to   { transform: translateY(0);    opacity: 1; }
        }
        .animate-slide-up { animation: slideUp 0.3s ease-out; }

        /* ── Event card image: natural sizing, no crop, no margin ── */
        .event-img-wrap { position: relative; overflow: hidden; }
        .event-img-wrap img { width: 100%; height: auto; display: block; }

        /* ── Modal responsive ── */
        @media (min-width: 768px) {
            #event-modal { max-width: 42rem; border-radius: 1rem; }
        }
        @media (min-width: 1024px) {
            #event-modal { max-width: 52rem; }
        }
        @media (min-width: 1280px) {
            #event-modal { max-width: 60rem; }
        }
    </style>
</head>
<body class="min-h-screen flex flex-col" style="background-color: var(--app-bg);">

<!-- ═══ HEADER ════════════════════════════════════════════════════════════ -->
<div class="text-white px-4 py-5 sm:py-8"
     style="background: linear-gradient(135deg, color-mix(in srgb, var(--app-primary) 80%, black), color-mix(in srgb, var(--app-primary) 60%, black));">
    <div class="max-w-4xl mx-auto">
        <a href="index.php" class="inline-flex items-center gap-1 text-white/70 hover:text-white text-xs sm:text-sm mb-3">
            <i data-lucide="chevron-left" class="w-4 h-4"></i> Voltar
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 sm:w-12 sm:h-12 bg-white/10 rounded-xl flex items-center justify-center flex-shrink-0">
                <i data-lucide="calendar" class="w-5 h-5 sm:w-6 sm:h-6" style="color: var(--app-accent);"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold leading-tight">Eventos</h1>
                <p class="text-white/70 text-xs sm:text-sm">Agenda e destaques da igreja</p>
            </div>
        </div>
    </div>
</div>

<!-- ═══ CONTEÚDO ══════════════════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-5 pb-28 sm:pb-8">
    <div class="max-w-4xl mx-auto space-y-7">

        <?php if (empty($banners)): ?>
        <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-10 text-center text-slate-400" style="background-color: var(--app-card);">
            <i data-lucide="calendar-x" class="w-12 h-12 mx-auto mb-3 opacity-40"></i>
            <p class="font-semibold text-base">Nenhum evento publicado</p>
            <p class="text-xs mt-1">Os eventos cadastrados pelo administrador aparecerão aqui.</p>
        </div>

        <?php else: ?>

            <?php if (!empty($futuros)): ?>
            <section>
                <h2 class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-3">Em destaque</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4">
                    <?php foreach ($futuros as $b): ?>
                    <?php
                    $dt     = !empty($b['data_evento']) ? $b['data_evento'] : null;
                    $eHoje  = $dt && is_hoje($dt);
                    $eFuturo = $dt && strtotime($dt) > time();
                    $valorFmt = fmt_valor($b['valor'] ?? null);
                    ?>
                    <button
                        type="button"
                        onclick="openModal('<?= h(addslashes(json_encode($b, JSON_UNESCAPED_UNICODE))) ?>')"
                        class="fade-in-up group block w-full text-left rounded-2xl overflow-hidden border shadow-sm active:scale-[0.98] transition-transform"
                        style="background-color: var(--app-card); border-color: var(--app-border);"
                    >
                        <!-- Imagem em tamanho natural, sem corte nem margens -->
                        <div class="event-img-wrap">
                            <?php if (!empty($b['imagem_url'])): ?>
                            <img src="<?= h($b['imagem_url']) ?>" alt="<?= h($b['titulo']) ?>"
                                 class="group-hover:scale-105 transition-transform duration-500"
                                 loading="lazy">
                            <?php else: ?>
                            <div class="flex items-center justify-center py-12"
                                 style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black));">
                                <i data-lucide="calendar" class="w-12 h-12 opacity-40 text-white"></i>
                            </div>
                            <?php endif; ?>

                            <?php if ($dt): ?>
                            <div class="absolute top-2 left-2">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide
                                    <?= $eHoje ? 'bg-yellow-400 text-slate-900' : ($eFuturo ? 'bg-white/90 text-blue-800' : 'bg-slate-700/80 text-white') ?>">
                                    <i data-lucide="calendar" class="w-3 h-3"></i>
                                    <?= $eHoje ? 'Hoje' : ($eFuturo ? h(fmt_short_date($dt)) : 'Encerrado') ?>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Texto abaixo da imagem -->
                        <div class="px-3 py-3 sm:px-4 sm:py-3.5">
                            <h3 class="font-bold text-sm sm:text-base leading-snug line-clamp-2" style="color: var(--app-text);">
                                <?= h($b['titulo']) ?>
                            </h3>
                            <?php if ($dt): ?>
                            <p class="text-xs mt-1.5 flex items-center gap-1" style="color: var(--app-muted);">
                                <i data-lucide="clock" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                <?= h(fmt_evento_date($dt)) ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

            <?php if (!empty($passados)): ?>
            <section>
                <h2 class="text-xs uppercase tracking-wide text-slate-500 font-semibold mb-3">Eventos anteriores</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3 sm:gap-4 opacity-80">
                    <?php foreach ($passados as $b): ?>
                    <?php $dt = $b['data_evento']; $valorFmt = fmt_valor($b['valor'] ?? null); ?>
                    <button
                        type="button"
                        onclick="openModal('<?= h(addslashes(json_encode($b, JSON_UNESCAPED_UNICODE))) ?>')"
                        class="fade-in-up group block w-full text-left rounded-2xl overflow-hidden border shadow-sm active:scale-[0.98] transition-transform"
                        style="background-color: var(--app-card); border-color: var(--app-border);"
                    >
                        <div class="event-img-wrap">
                            <?php if (!empty($b['imagem_url'])): ?>
                            <img src="<?= h($b['imagem_url']) ?>" alt="<?= h($b['titulo']) ?>"
                                 class="group-hover:scale-105 transition-transform duration-500" loading="lazy">
                            <?php else: ?>
                            <div class="flex items-center justify-center py-12"
                                 style="background: linear-gradient(135deg, #475569, #1e293b);">
                                <i data-lucide="calendar" class="w-12 h-12 opacity-30 text-white"></i>
                            </div>
                            <?php endif; ?>
                            <div class="absolute top-2 left-2">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold uppercase tracking-wide bg-slate-700/80 text-white">
                                    <i data-lucide="calendar" class="w-3 h-3"></i> Encerrado
                                </span>
                            </div>
                        </div>
                        <div class="px-3 py-3 sm:px-4 sm:py-3.5">
                            <h3 class="font-bold text-sm leading-snug line-clamp-2" style="color: var(--app-text);">
                                <?= h($b['titulo']) ?>
                            </h3>
                            <?php if ($dt): ?>
                            <p class="text-xs mt-1.5 flex items-center gap-1" style="color: var(--app-muted);">
                                <i data-lucide="clock" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                <?= h(fmt_evento_date($dt)) ?>
                            </p>
                            <?php endif; ?>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</main>

<!-- ═══ MODAL DE DETALHE ══════════════════════════════════════════════════ -->
<div id="event-modal-overlay" class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-black/70 backdrop-blur-sm overflow-y-auto p-0 sm:p-4"
     onclick="closeModal()">
    <div id="event-modal" class="bg-white w-full sm:w-full rounded-t-2xl sm:rounded-2xl shadow-2xl max-h-[94vh] sm:max-h-[90vh] overflow-y-auto animate-slide-up"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">
        <div id="modal-content"></div>
    </div>
</div>

<!-- ═══ BOTTOM TAB BAR (mobile) ══════════════════════════════════════════ -->
<nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 border-t"
     style="background-color: var(--app-card); border-color: var(--app-border); padding-bottom: env(safe-area-inset-bottom, 0px);">
    <div class="grid grid-cols-5 h-16">
        <a href="index.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="home" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Home</span>
        </a>
        <a href="eventos.php" class="bottom-nav-link active flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="calendar" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Eventos</span>
        </a>
        <a href="calendario-geral.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="calendar-days" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Calendário</span>
        </a>
        <a href="pgms.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="users" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">PGMs</span>
        </a>
        <a href="sobre.php" class="bottom-nav-link flex flex-col items-center justify-center gap-0.5 mx-0.5 my-1 rounded-xl">
            <i data-lucide="info" class="w-4 h-4"></i>
            <span class="text-[9px] font-medium leading-none">Sobre</span>
        </a>
    </div>
</nav>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();

    // Fade-in on scroll
    document.documentElement.classList.add('js');
    const fadeEls = document.querySelectorAll('.fade-in-up');
    if ('IntersectionObserver' in window) {
        const io = new IntersectionObserver((entries) => {
            entries.forEach(e => { if (e.isIntersecting) e.target.classList.add('visible'); });
        }, { threshold: 0.06 });
        fadeEls.forEach((el, i) => { el.style.transitionDelay = (i * 40) + 'ms'; io.observe(el); });
    } else {
        fadeEls.forEach(el => el.classList.add('visible'));
    }

    function fmt_valor(valor) {
        if (valor === null || valor === undefined || valor === '') return '';
        const n = parseFloat(valor);
        if (isNaN(n)) return '';
        if (n === 0) return 'Gratuito';
        return 'R$ ' + n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }

    function fmt_evento_date_js(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(' ', 'T'));
        const dias  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
        const meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
        const dia = String(d.getDate()).padStart(2,'0');
        const hora = String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
        return `${dias[d.getDay()]}, ${dia} de ${meses[d.getMonth()]} de ${d.getFullYear()} às ${hora}`;
    }

    function fmt_hora_js(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(' ', 'T'));
        return String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
    }

    function openModal(jsonStr) {
        const b = JSON.parse(jsonStr);
        const overlay = document.getElementById('event-modal-overlay');
        const content = document.getElementById('modal-content');
        const dt      = b.data_evento;
        const valorFmt = fmt_valor(b.valor);
        const ehoje = dt && (new Date(dt.replace(' ','T')).toDateString() === new Date().toDateString());

        let html = '';

        if (b.imagem_url) {
            html += `<div class="modal-img-wrap relative w-full overflow-hidden">
                <img src="${escHtml(b.imagem_url)}" alt="${escHtml(b.titulo)}" class="w-full h-auto block">
                <button type="button" onclick="closeModal()" aria-label="Fechar"
                    class="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/55 hover:bg-black/75 text-white flex items-center justify-center">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>`;
        }

        html += `<div class="p-5 sm:p-6">`;

        if (!b.imagem_url) {
            html += `<button type="button" onclick="closeModal()" aria-label="Fechar"
                class="float-right -mr-2 -mt-2 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>`;
        }

        html += `<h2 class="text-xl sm:text-2xl font-bold text-slate-800 leading-tight mb-3 pr-8">${escHtml(b.titulo)}</h2>`;

        if (dt) {
            html += `<div class="grid grid-cols-2 gap-2 mb-4">
                <div class="flex items-start gap-2 rounded-lg px-3 py-2" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: color-mix(in srgb, var(--app-primary) 80%, black);">
                    <i data-lucide="calendar" class="w-4 h-4 mt-0.5 flex-shrink-0"></i>
                    <div class="text-sm">
                        <p class="font-semibold capitalize leading-tight">${escHtml(fmt_evento_date_js(dt).split(' às')[0])}</p>
                        <p class="text-xs opacity-80">${new Date(dt.replace(' ','T')).getFullYear()}</p>
                    </div>
                </div>
                <div class="flex items-start gap-2 rounded-lg px-3 py-2" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: color-mix(in srgb, var(--app-primary) 80%, black);">
                    <i data-lucide="clock" class="w-4 h-4 mt-0.5 flex-shrink-0"></i>
                    <div class="text-sm">
                        <p class="font-semibold">${escHtml(fmt_hora_js(dt))}</p>
                        <p class="text-xs opacity-80">Horário</p>
                    </div>
                </div>
            </div>`;
        }

        html += `<dl class="space-y-3">`;
        if (b.local_evento) html += detalhe('map-pin', 'Local', escHtml(b.local_evento));
        if (valorFmt)       html += detalhe('tag',     'Valor', `<span class="${Number(b.valor)===0?'text-emerald-700 font-semibold':''}">${escHtml(valorFmt)}</span>`);
        if (b.vestimenta)   html += detalhe('shirt',   'Vestimenta', escHtml(b.vestimenta));
        if (b.o_que_levar)  html += detalhe('backpack','O que levar', escHtml(b.o_que_levar));
        html += `</dl>`;

        if (b.descricao) {
            html += `<div class="mt-5 pt-5 border-t border-slate-100">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Sobre o evento</h3>
                <p class="text-slate-700 text-sm whitespace-pre-line leading-relaxed">${escHtml(b.descricao)}</p>
            </div>`;
        }

        if (b.link_inscricao) {
            html += `<a href="${escHtml(b.link_inscricao)}" target="_blank" rel="noopener"
                class="mt-6 flex items-center justify-center gap-2 w-full rounded-lg px-4 py-2.5 font-semibold text-sm text-white transition-opacity"
                style="background-color: #059669;">
                <i data-lucide="calendar-plus" class="w-5 h-5"></i> Inscrever-se
                <i data-lucide="external-link" class="w-4 h-4"></i>
            </a>`;
        }

        html += `<button type="button" onclick="closeModal()"
            class="mt-2 w-full rounded-lg px-4 py-2.5 font-semibold text-sm border transition-colors hover:bg-slate-50"
            style="border-color: var(--app-border); color: var(--app-text);">
            Fechar
        </button>`;

        html += `</div>`;
        content.innerHTML = html;
        overlay.classList.remove('hidden');
        overlay.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        lucide.createIcons();
    }

    function closeModal() {
        const overlay = document.getElementById('event-modal-overlay');
        overlay.classList.add('hidden');
        overlay.style.display = '';
        document.body.style.overflow = '';
    }

    function detalhe(icon, label, valHtml) {
        return `<div class="flex items-start gap-3">
            <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                <i data-lucide="${icon}" class="w-4 h-4"></i>
            </div>
            <div class="flex-1 min-w-0">
                <dt class="text-xs uppercase tracking-wide text-slate-400 font-medium">${label}</dt>
                <dd class="text-sm text-slate-800 mt-0.5 whitespace-pre-line">${valHtml}</dd>
            </div>
        </div>`;
    }

    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
</script>
</body>
</html>
