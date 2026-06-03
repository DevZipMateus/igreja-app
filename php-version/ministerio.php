<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = get_session_user();
$tema = get_tema();

// Validate slug
$slug = trim($_GET['slug'] ?? '');
if ($slug === '' || !preg_match('/^[a-z0-9\-]+$/', $slug)) {
    header('Location: index.php');
    exit;
}

// Fetch ministerio
$ministerio = db_row(
    'SELECT * FROM ministerios WHERE slug = ? AND ativo = 1',
    [$slug]
);
if (!$ministerio) {
    header('Location: index.php');
    exit;
}

// Fetch horarios and upcoming agendas in parallel
$horarios = db_query(
    "SELECT * FROM horarios_ministerios
     WHERE ministerio_id = ? AND ativo = 1
     ORDER BY
         CASE dia_semana
             WHEN 'Segunda' THEN 1 WHEN 'Terça'  THEN 2 WHEN 'Quarta'  THEN 3
             WHEN 'Quinta'  THEN 4 WHEN 'Sexta'  THEN 5 WHEN 'Sábado'  THEN 6
             WHEN 'Domingo' THEN 7 ELSE 8
         END, horario ASC",
    [$ministerio['id']]
);

$agendas = db_query(
    "SELECT * FROM agendas
     WHERE ministerio_id = ? AND data_evento >= NOW()
     ORDER BY data_evento ASC",
    [$ministerio['id']]
);

function fmt_event_date(string $date): string {
    $ts = strtotime($date);
    if (!$ts) return '';
    $meses = ['','jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'];
    $dias  = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];
    return $dias[(int)date('w',$ts)] . ', ' . date('d',$ts) . '/' . str_pad((int)date('n',$ts),2,'0',STR_PAD_LEFT) . ' às ' . date('H:i',$ts);
}

function fmt_valor(mixed $valor): string {
    if ($valor === null || $valor === '') return '';
    $n = (float)$valor;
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
    <title><?= h($ministerio['nome']) ?> — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
        @keyframes slideUp {
            from { transform: translateY(100%); opacity: 0; }
            to   { transform: translateY(0);    opacity: 1; }
        }
        .animate-slide-up { animation: slideUp 0.3s ease-out; }
    </style>
</head>
<body class="min-h-screen flex flex-col" style="background-color: #f8fafc;">

<!-- ═══ HERO CAPA ════════════════════════════════════════════════════════ -->
<div class="relative h-52 sm:h-72 md:h-80 lg:h-96 overflow-hidden" style="background-color: var(--app-primary);">
    <?php if (!empty($ministerio['imagem_capa'])): ?>
    <img src="<?= h($ministerio['imagem_capa']) ?>"
         alt="<?= h($ministerio['nome']) ?>"
         class="absolute inset-0 w-full h-full object-cover"
         loading="eager">
    <?php endif; ?>
    <div class="absolute inset-0" style="background: linear-gradient(to top, rgba(0,0,0,0.8) 0%, rgba(0,0,0,0.3) 50%, rgba(0,0,0,0.3) 100%);"></div>

    <!-- Botão voltar -->
    <div class="absolute top-0 left-0 right-0 px-3 pt-3">
        <a href="index.php"
           class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-white/20 backdrop-blur-sm text-white hover:bg-white/30 active:scale-95 transition"
           aria-label="Voltar">
            <i data-lucide="chevron-left" class="w-5 h-5"></i>
        </a>
    </div>

    <div class="absolute bottom-0 left-0 right-0 p-4 sm:p-5">
        <h1 class="text-xl sm:text-3xl font-bold text-white drop-shadow-lg leading-tight">
            <?= h($ministerio['nome']) ?>
        </h1>
        <?php if (!empty($ministerio['descricao'])): ?>
        <p class="text-white/80 text-xs sm:text-sm mt-1 line-clamp-2 max-w-2xl">
            <?= h($ministerio['descricao']) ?>
        </p>
        <?php endif; ?>
    </div>
</div>

<!-- ═══ CONTEÚDO ══════════════════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-5 space-y-7 max-w-2xl md:max-w-3xl lg:max-w-4xl w-full mx-auto">

    <!-- Notificações (só para membros logados) -->
    <?php if ($user): ?>
    <section id="notif-section" class="rounded-2xl border shadow-sm p-4"
             style="background-color: var(--app-card); border-color: var(--app-border);">
        <div class="flex items-center gap-2 mb-1">
            <i data-lucide="bell" class="w-4 h-4" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-base" style="color: var(--app-text);">Notificações deste ministério</h2>
        </div>
        <p class="text-xs mb-4" style="color: var(--app-muted);">Escolha o que deseja receber</p>

        <div class="space-y-3">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium" style="color: var(--app-text);">Novos eventos</p>
                    <p class="text-xs" style="color: var(--app-muted);">Quando um evento for adicionado aqui</p>
                </div>
                <div id="toggle-events-track" onclick="toggleNotif('events')"
                     class="relative w-11 h-6 rounded-full cursor-pointer flex-shrink-0 transition-colors duration-200"
                     style="background-color: var(--app-border);">
                    <div id="toggle-events-thumb" class="absolute left-0.5 top-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform duration-200"></div>
                </div>
            </div>
            <div>
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium" style="color: var(--app-text);">Lembrete de horários</p>
                        <p class="text-xs" style="color: var(--app-muted);">Antes dos horários fixos deste ministério</p>
                    </div>
                    <div id="toggle-schedules-track" onclick="toggleNotif('schedules')"
                         class="relative w-11 h-6 rounded-full cursor-pointer flex-shrink-0 transition-colors duration-200"
                         style="background-color: var(--app-border);">
                        <div id="toggle-schedules-thumb" class="absolute left-0.5 top-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform duration-200"></div>
                    </div>
                </div>
                <div id="schedules-timing-wrap" class="hidden mt-2 space-y-2">
                    <label class="text-xs mb-1 block" style="color: var(--app-muted);">Quanto tempo antes?</label>
                    <select id="schedules-antecedencia"
                            onchange="onAntecedenciaChange()"
                            class="text-sm rounded-lg border px-3 py-1.5 w-full"
                            style="background-color: var(--app-card); border-color: var(--app-border); color: var(--app-text);">
                        <option value="15">15 minutos antes</option>
                        <option value="30">30 minutos antes</option>
                        <option value="60">1 hora antes</option>
                        <option value="120" selected>2 horas antes</option>
                        <option value="1440">1 dia antes</option>
                        <option value="custom">Personalizado…</option>
                    </select>
                    <div id="antecedencia-custom-wrap" class="hidden">
                        <div class="flex items-center gap-2 flex-wrap">
                            <div class="flex items-center gap-1">
                                <input id="ant-dias" type="number" min="0" max="30" value="0"
                                       class="text-sm rounded-lg border px-2 py-1.5 w-14 text-center"
                                       style="background-color:var(--app-card);border-color:var(--app-border);color:var(--app-text);"
                                       oninput="saveAntecedencia()">
                                <span class="text-xs" style="color:var(--app-muted);">dias</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <input id="ant-horas" type="number" min="0" max="23" value="0"
                                       class="text-sm rounded-lg border px-2 py-1.5 w-14 text-center"
                                       style="background-color:var(--app-card);border-color:var(--app-border);color:var(--app-text);"
                                       oninput="saveAntecedencia()">
                                <span class="text-xs" style="color:var(--app-muted);">h</span>
                            </div>
                            <div class="flex items-center gap-1">
                                <input id="ant-mins" type="number" min="0" max="59" value="0"
                                       class="text-sm rounded-lg border px-2 py-1.5 w-14 text-center"
                                       style="background-color:var(--app-card);border-color:var(--app-border);color:var(--app-text);"
                                       oninput="saveAntecedencia()">
                                <span class="text-xs" style="color:var(--app-muted);">min antes</span>
                            </div>
                        </div>
                        <p id="ant-preview" class="text-xs mt-1.5" style="color:var(--app-primary);"></p>
                    </div>
                </div>
            </div>
        </div>
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-sm font-medium" style="color: var(--app-text);">Avisos do ministério</p>
                    <p class="text-xs" style="color: var(--app-muted);">Comunicados enviados pela liderança</p>
                </div>
                <div id="toggle-general-track" onclick="toggleNotif('general')"
                     class="relative w-11 h-6 rounded-full cursor-pointer flex-shrink-0 transition-colors duration-200"
                     style="background-color: var(--app-border);">
                    <div id="toggle-general-thumb" class="absolute left-0.5 top-0.5 w-5 h-5 rounded-full bg-white shadow transition-transform duration-200"></div>
                </div>
            </div>
        </div>
        <p id="notif-status" class="text-xs mt-3 min-h-[1rem]" style="color: var(--app-muted);"></p>
    </section>
    <?php endif; ?>

    <!-- Contatos dos líderes (WhatsApp) -->
    <?php
    $contatos = [];
    if (!empty($ministerio['contatos_json'])) {
        $contatos = json_decode($ministerio['contatos_json'], true) ?? [];
    }
    if (!empty($contatos)):
    ?>
    <section class="rounded-2xl border shadow-sm p-4"
             style="background-color: var(--app-card); border-color: var(--app-border);">
        <div class="flex items-center gap-2 mb-3">
            <i data-lucide="phone" class="w-4 h-4" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-base" style="color: var(--app-text);">Fale com os líderes</h2>
        </div>
        <div class="space-y-2">
        <?php foreach ($contatos as $c): ?>
            <?php if (empty($c['telefone'])) continue; ?>
            <a href="https://wa.me/<?= h(preg_replace('/\D/','',$c['telefone'])) ?>?text=Olá,+vim+pelo+app+<?= urlencode($ministerio['nome']) ?>"
               target="_blank" rel="noopener noreferrer"
               class="flex items-center gap-3 p-3 rounded-xl active:scale-[0.97] transition-transform"
               style="background-color: color-mix(in srgb, #25D366 10%, transparent);">
                <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0"
                     style="background-color: #25D366;">
                    <svg viewBox="0 0 24 24" class="w-5 h-5 fill-white"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold leading-tight" style="color: var(--app-text);"><?= h($c['nome'] ?? 'Líder') ?></p>
                    <p class="text-xs" style="color: var(--app-muted);">Toque para conversar no WhatsApp</p>
                </div>
                <i data-lucide="external-link" class="w-4 h-4 flex-shrink-0" style="color: var(--app-muted);"></i>
            </a>
        <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Descrição completa (se houver e for diferente do resumo do hero) -->
    <?php if (!empty($ministerio['descricao'])): ?>
    <section class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5"
             style="background-color: var(--app-card); border-color: var(--app-border);">
        <p class="text-slate-700 text-sm leading-relaxed whitespace-pre-line">
            <?= h($ministerio['descricao']) ?>
        </p>
    </section>
    <?php endif; ?>

    <!-- Horários fixos -->
    <section>
        <div class="flex items-center gap-2 mb-3">
            <i data-lucide="clock" class="w-5 h-5" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-slate-800 text-lg">Horários fixos</h2>
        </div>

        <?php if (!empty($horarios)): ?>
        <ul class="space-y-2">
            <?php foreach ($horarios as $hor): ?>
            <?php
            $diaAbrev = mb_substr($hor['dia_semana'], 0, 3);
            $horario  = substr($hor['horario'] ?? '', 0, 5);
            $hasExtra = !empty($hor['observacao']) || !empty($hor['local_evento']);
            ?>
            <li>
            <button type="button"
                onclick="openHorarioModal(<?= h(json_encode($hor, JSON_UNESCAPED_UNICODE)) ?>)"
                class="w-full text-left bg-white rounded-2xl border border-slate-100 shadow-sm p-3 sm:p-4 flex items-center gap-3 active:scale-[0.98] transition-transform"
                style="background-color: var(--app-card); border-color: var(--app-border);">
                <div class="flex-shrink-0 w-14 h-14 rounded-xl text-white flex flex-col items-center justify-center"
                     style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black));">
                    <span class="text-[10px] uppercase tracking-wide opacity-80"><?= h($diaAbrev) ?></span>
                    <span class="text-sm font-bold"><?= h($horario) ?></span>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold text-slate-800 text-sm sm:text-base leading-tight">
                        <?= h($hor['titulo'] ?? '') ?>
                    </p>
                    <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500 mt-0.5">
                        <span class="flex items-center gap-1">
                            <i data-lucide="clock" class="w-3 h-3"></i>
                            Toda <?= h(mb_strtolower($hor['dia_semana'])) ?>, <?= h($horario) ?>
                        </span>
                        <?php if (!empty($hor['local_evento'])): ?>
                        <span class="flex items-center gap-1 truncate max-w-[180px]">
                            <i data-lucide="map-pin" class="w-3 h-3 flex-shrink-0"></i>
                            <span class="truncate"><?= h($hor['local_evento']) ?></span>
                        </span>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($hor['observacao'])): ?>
                    <p class="text-xs text-slate-500 mt-1 line-clamp-1"><?= h($hor['observacao']) ?></p>
                    <?php endif; ?>
                </div>
                <?php if ($hasExtra): ?>
                <i data-lucide="chevron-right" class="w-4 h-4 flex-shrink-0 opacity-40" style="color: var(--app-muted);"></i>
                <?php endif; ?>
            </button>
            </li>
            <?php endforeach; ?>
        </ul>

        <?php else: ?>
        <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-400"
             style="background-color: var(--app-card);">
            <i data-lucide="clock" class="w-8 h-8 mx-auto mb-2 opacity-40"></i>
            <p class="text-sm">Nenhum horário fixo cadastrado</p>
        </div>
        <?php endif; ?>
    </section>

    <!-- Próximos eventos -->
    <section>
        <div class="flex items-center gap-2 mb-3">
            <i data-lucide="calendar" class="w-5 h-5" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-slate-800 text-lg">Próximos eventos</h2>
        </div>

        <?php if (!empty($agendas)): ?>
        <ul class="space-y-3">
            <?php foreach ($agendas as $idx => $agenda): ?>
            <?php
            $dt       = $agenda['data_evento'];
            $ts       = strtotime($dt);
            $eHoje    = is_hoje($dt);
            $isProx   = $idx === 0;
            $mes      = ['','jan','fev','mar','abr','mai','jun','jul','ago','set','out','nov','dez'][(int)date('n',$ts)];
            $diaNum   = date('d',$ts);
            $diaS     = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'][(int)date('w',$ts)];
            $hora     = date('H:i',$ts);
            $valorFmt = fmt_valor($agenda['valor'] ?? null);
            ?>
            <li>
                <button
                    type="button"
                    onclick="openAgendaModal('<?= h(addslashes(json_encode($agenda, JSON_UNESCAPED_UNICODE))) ?>')"
                    class="group block w-full text-left rounded-2xl overflow-hidden bg-white border shadow-sm active:scale-[0.98] transition-transform
                           <?= $eHoje ? 'border-yellow-300 ring-2 ring-yellow-300' : ($isProx ? 'ring-2' : 'border-slate-100') ?>"
                    style="background-color: var(--app-card);
                           <?= $isProx && !$eHoje ? 'border-color: var(--app-primary); --tw-ring-color: color-mix(in srgb, var(--app-primary) 40%, transparent);' : 'border-color: var(--app-border);' ?>"
                >
                    <div class="flex">
                        <!-- Data lateral -->
                        <div class="flex-shrink-0 w-20 sm:w-24 text-white flex flex-col items-center justify-center py-3"
                             style="<?= $eHoje ? 'background: linear-gradient(to bottom, #d97706, #b45309);' : 'background: linear-gradient(to bottom, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black));' ?>">
                            <span class="text-[10px] uppercase tracking-wide opacity-80"><?= $mes ?></span>
                            <span class="text-3xl font-bold leading-none"><?= $diaNum ?></span>
                            <span class="text-[10px] mt-1 opacity-80"><?= $diaS ?></span>
                        </div>

                        <div class="flex-1 p-3 sm:p-4 min-w-0">
                            <?php if ($eHoje || $isProx): ?>
                            <div class="flex items-start gap-2 mb-1">
                                <?php if ($eHoje): ?>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold bg-yellow-100 text-yellow-700">Hoje</span>
                                <?php elseif ($isProx): ?>
                                <span class="inline-block px-2 py-0.5 rounded-full text-[10px] font-bold" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: var(--app-primary);">Próximo</span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <h3 class="font-bold text-slate-800 text-sm sm:text-base leading-tight mb-1 line-clamp-2">
                                <?= h($agenda['titulo']) ?>
                            </h3>
                            <div class="flex flex-wrap gap-x-3 gap-y-0.5 text-xs text-slate-500">
                                <span class="flex items-center gap-1">
                                    <i data-lucide="clock" class="w-3.5 h-3.5"></i> <?= $hora ?>
                                </span>
                                <?php if (!empty($agenda['local_evento'])): ?>
                                <span class="flex items-center gap-1 truncate max-w-[140px]">
                                    <i data-lucide="map-pin" class="w-3.5 h-3.5 flex-shrink-0"></i>
                                    <span class="truncate"><?= h($agenda['local_evento']) ?></span>
                                </span>
                                <?php endif; ?>
                                <?php if ($valorFmt): ?>
                                <span class="flex items-center gap-1 font-medium text-emerald-700">
                                    <i data-lucide="tag" class="w-3.5 h-3.5"></i> <?= h($valorFmt) ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </button>
            </li>
            <?php endforeach; ?>
        </ul>

        <?php else: ?>
        <div class="bg-white rounded-2xl border border-dashed border-slate-200 p-6 text-center text-slate-400"
             style="background-color: var(--app-card);">
            <i data-lucide="calendar-x" class="w-8 h-8 mx-auto mb-2 opacity-40"></i>
            <p class="text-sm">Nenhum evento agendado</p>
            <p class="text-xs mt-0.5">Novidades em breve!</p>
        </div>
        <?php endif; ?>
    </section>

    <!-- Mural de Oração do Ministério -->
    <?php if ($user && ($tema['mod_comunidade'] ?? 0)): ?>
    <section>
        <div class="flex items-center gap-2 mb-3">
            <i data-lucide="hand-helping" class="w-5 h-5" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-slate-800 text-lg">Mural de Oração</h2>
        </div>

        <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-3"
             style="background-color: var(--app-card); border-color: var(--app-border);">
            <textarea id="oracao-texto" rows="3" maxlength="1000"
                placeholder="Compartilhe um pedido de oração para este ministério... (máx. 1000 caracteres)"
                class="w-full rounded-xl px-3 py-2.5 text-sm resize-none"
                style="background: color-mix(in srgb, var(--app-bg) 50%, var(--app-card) 50%); border: 1px solid var(--app-border); color: var(--app-text);"></textarea>
            <div class="flex items-center justify-between mt-2">
                <span id="oracao-char" class="text-xs" style="color: var(--app-muted);">0/500</span>
                <button onclick="enviarOracaoMin()" id="btn-oracao-enviar"
                        class="text-sm font-semibold px-4 py-2 rounded-xl flex items-center gap-2"
                        style="background: var(--app-primary); color: var(--app-primary-text);">
                    <i data-lucide="send" class="w-4 h-4"></i> Enviar
                </button>
            </div>
        </div>

        <div id="lista-oracao-min" class="space-y-3">
            <div class="text-center py-8 text-sm text-slate-400">Carregando...</div>
        </div>
    </section>
    <?php endif; ?>

</main>

<!-- ═══ MODAL HORÁRIO FIXO ════════════════════════════════════════════════ -->
<div id="horario-modal-overlay"
     class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm"
     onclick="closeHorarioModal()">
    <div id="horario-modal"
         class="bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl shadow-2xl max-h-[80vh] overflow-y-auto animate-slide-up"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">
        <div id="horario-modal-content"></div>
    </div>
</div>

<!-- ═══ MODAL DETALHE EVENTO ══════════════════════════════════════════════ -->
<div id="agenda-modal-overlay"
     class="fixed inset-0 z-50 hidden flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-sm overflow-y-auto"
     onclick="closeAgendaModal()">
    <div id="agenda-modal"
         class="bg-white w-full sm:max-w-lg sm:rounded-2xl rounded-t-2xl shadow-2xl max-h-[92vh] overflow-y-auto animate-slide-up"
         style="background-color: var(--app-card);"
         onclick="event.stopPropagation()">
        <div id="agenda-modal-content"></div>
    </div>
</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();

    function escHtml(str) {
        if (!str) return '';
        return String(str)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function fmt_valor_js(valor) {
        if (valor === null || valor === undefined || valor === '') return '';
        const n = parseFloat(valor);
        if (isNaN(n)) return '';
        if (n === 0) return 'Gratuito';
        return 'R$ ' + n.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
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

    function fmt_long_date(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(' ','T'));
        const dias  = ['Domingo','Segunda-feira','Terça-feira','Quarta-feira','Quinta-feira','Sexta-feira','Sábado'];
        const meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
        return `${dias[d.getDay()]}, ${String(d.getDate()).padStart(2,'0')} de ${meses[d.getMonth()]} de ${d.getFullYear()}`;
    }

    function fmt_hora_js(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(' ','T'));
        return String(d.getHours()).padStart(2,'0') + ':' + String(d.getMinutes()).padStart(2,'0');
    }

    function openAgendaModal(jsonStr) {
        const a  = JSON.parse(jsonStr);
        const dt = a.data_evento;
        const vFmt = fmt_valor_js(a.valor);
        const overlay = document.getElementById('agenda-modal-overlay');
        const content = document.getElementById('agenda-modal-content');

        let html = '';

        if (a.imagem_url) {
            html += `<div class="relative w-full aspect-video">
                <img src="${escHtml(a.imagem_url)}" alt="${escHtml(a.titulo)}" class="w-full h-full object-cover">
                <button type="button" onclick="closeAgendaModal()" aria-label="Fechar"
                    class="absolute top-3 right-3 w-9 h-9 rounded-full bg-black/55 hover:bg-black/75 text-white flex items-center justify-center">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>`;
        }

        html += `<div class="p-5 sm:p-6">`;

        if (!a.imagem_url) {
            html += `<button type="button" onclick="closeAgendaModal()" aria-label="Fechar"
                class="float-right -mr-2 -mt-2 w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 flex items-center justify-center">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>`;
        }

        html += `<h2 class="text-xl sm:text-2xl font-bold text-slate-800 leading-tight mb-3 pr-8">${escHtml(a.titulo)}</h2>`;

        if (dt) {
            html += `<div class="grid grid-cols-2 gap-2 mb-4">
                <div class="flex items-start gap-2 rounded-lg px-3 py-2" style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: color-mix(in srgb, var(--app-primary) 80%, black);">
                    <i data-lucide="calendar" class="w-4 h-4 mt-0.5 flex-shrink-0"></i>
                    <div class="text-sm">
                        <p class="font-semibold capitalize leading-tight">${escHtml(fmt_long_date(dt))}</p>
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
        if (a.local_evento)  html += detalhe('map-pin',  'Local',        escHtml(a.local_evento));
        if (vFmt)            html += detalhe('tag',       'Valor',        `<span class="${Number(a.valor)===0?'text-emerald-700 font-semibold':''}">${escHtml(vFmt)}</span>`);
        if (a.vestimenta)    html += detalhe('shirt',     'Vestimenta',   escHtml(a.vestimenta));
        if (a.o_que_levar)   html += detalhe('backpack',  'O que levar',  escHtml(a.o_que_levar));
        html += `</dl>`;

        if (a.descricao) {
            html += `<div class="mt-5 pt-5 border-t border-slate-100">
                <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-500 mb-2">Descrição</h3>
                <p class="text-slate-700 text-sm whitespace-pre-line leading-relaxed">${escHtml(a.descricao)}</p>
            </div>`;
        }

        if (a.link_inscricao) {
            html += `<div class="mt-6 flex flex-col gap-2">
                <a href="${escHtml(a.link_inscricao)}" target="_blank" rel="noopener noreferrer"
                    class="flex items-center justify-center gap-2 w-full rounded-lg px-4 py-2.5 font-semibold text-sm transition-opacity"
                    style="background-color: var(--app-primary); color: var(--app-primary-text);">
                    <i data-lucide="calendar-plus" class="w-5 h-5"></i> Fazer Inscrição
                </a>
                <button type="button" onclick="closeAgendaModal()"
                    class="w-full rounded-lg px-4 py-2.5 font-semibold text-sm border hover:bg-slate-50 transition-colors"
                    style="border-color: var(--app-border); color: var(--app-text);">
                    Fechar
                </button>
            </div>`;
        } else {
            html += `<button type="button" onclick="closeAgendaModal()"
                class="mt-6 w-full rounded-lg px-4 py-2.5 font-semibold text-sm transition-opacity"
                style="background-color: var(--app-primary); color: var(--app-primary-text);">
                Fechar
            </button>`;
        }

        html += `</div>`;
        content.innerHTML = html;
        overlay.classList.remove('hidden');
        overlay.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        lucide.createIcons();
    }

    function closeAgendaModal() {
        const overlay = document.getElementById('agenda-modal-overlay');
        overlay.classList.add('hidden');
        overlay.style.display = '';
        document.body.style.overflow = '';
    }

    function openHorarioModal(hor) {
        const overlay = document.getElementById('horario-modal-overlay');
        const content = document.getElementById('horario-modal-content');
        const horario = substr_hm(hor.horario);
        let html = `<div class="p-5 sm:p-6">
            <div class="flex items-start justify-between gap-3 mb-4">
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-xl text-white flex flex-col items-center justify-center flex-shrink-0"
                         style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black));">
                        <span class="text-[10px] uppercase tracking-wide opacity-80">${escHtml(hor.dia_semana?.substring(0,3)||'')}</span>
                        <span class="text-sm font-bold">${escHtml(horario)}</span>
                    </div>
                    <div>
                        <h2 class="text-lg font-bold leading-tight" style="color: var(--app-text);">${escHtml(hor.titulo||'')}</h2>
                        <p class="text-xs mt-0.5" style="color: var(--app-muted);">Toda ${escHtml((hor.dia_semana||'').toLowerCase())}, ${escHtml(horario)}</p>
                    </div>
                </div>
                <button onclick="closeHorarioModal()" class="p-1.5 rounded-full bg-slate-100 hover:bg-slate-200 flex-shrink-0" style="color: var(--app-muted);">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <dl class="space-y-3">`;
        if (hor.local_evento) html += detalhe('map-pin','Local', escHtml(hor.local_evento));
        if (hor.observacao)   html += detalhe('info',   'Observação', escHtml(hor.observacao));
        html += `</dl></div>`;
        content.innerHTML = html;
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

    function substr_hm(t) { return t ? String(t).substring(0,5) : ''; }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') { closeAgendaModal(); closeHorarioModal(); }
    });

    // ── Mural de Oração do Ministério ─────────────────────────────────────────
    <?php if ($user && ($tema['mod_comunidade'] ?? 0)): ?>
    const MIN_ORACAO_ID    = <?= (int)$ministerio['id'] ?>;
    const IS_ADMIN_ORACAO  = <?= $user['role'] === 'admin_master' ? 'true' : 'false' ?>;
    const CSRF_ORACAO      = '<?= h(csrf_token()) ?>';

    function escO(s) {
        return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }
    function fmtDateO(d) {
        if (!d) return '';
        const dt = new Date(d.replace(' ', 'T'));
        return dt.toLocaleDateString('pt-BR', { day:'2-digit', month:'2-digit' });
    }

    function renderOracao(pedidos) {
        const el = document.getElementById('lista-oracao-min');
        if (!pedidos.length) {
            el.innerHTML = `<div class="text-center py-10 text-sm text-slate-400">Nenhum pedido ainda. Seja o primeiro a compartilhar!</div>`;
            return;
        }
        el.innerHTML = pedidos.map(p => {
            const ini  = p.autor_nome ? p.autor_nome.charAt(0).toUpperCase() : '?';
            const foto = p.autor_foto
                ? `<img src="${escO(p.autor_foto)}" class="w-9 h-9 rounded-full object-cover flex-shrink-0">`
                : `<div class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm flex-shrink-0" style="background:color-mix(in srgb,var(--app-primary) 90%,transparent);color:var(--app-primary-text);">${ini}</div>`;
            const oStyle = p.eu_orando
                ? 'background-color:color-mix(in srgb,var(--app-primary) 15%,transparent);color:var(--app-primary);'
                : 'background-color:#f1f5f9;color:#6b7280;';
            const delBtn = IS_ADMIN_ORACAO
                ? `<button onclick="deleteOracaoMin(${p.id})" class="p-1.5 rounded-lg hover:bg-red-50 flex-shrink-0" style="color:#9ca3af;">
                      <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                   </button>`
                : '';
            return `
            <div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4" id="ormin-${p.id}"
                 style="background-color:var(--app-card);border-color:var(--app-border);">
                <div class="flex items-start gap-3">
                    ${foto}
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-semibold mb-1" style="color:var(--app-text);">${escO(p.autor_nome)}</p>
                        <p class="text-sm leading-relaxed" style="color:var(--app-muted);">${escO(p.texto)}</p>
                    </div>
                    ${delBtn}
                </div>
                <div class="flex items-center justify-between mt-3 pt-3" style="border-top:1px solid var(--app-border);">
                    <button onclick="toggleOracaoMin(${p.id}, this)"
                            class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition-all"
                            style="${oStyle}">
                        🙏 <span class="orando-c">${p.orando_count}</span> orando
                    </button>
                    <span class="text-xs" style="color:var(--app-muted);">${fmtDateO(p.created_at)}</span>
                </div>
            </div>`;
        }).join('');
    }

    async function carregarOracaoMin() {
        try {
            const r    = await fetch(`api/pedidos_oracao.php?ministerio_id=${MIN_ORACAO_ID}`);
            const data = await r.json();
            renderOracao(Array.isArray(data) ? data : []);
        } catch {
            document.getElementById('lista-oracao-min').innerHTML =
                `<div class="text-center py-8 text-sm text-slate-400">Erro ao carregar pedidos.</div>`;
        }
    }

    document.getElementById('oracao-texto')?.addEventListener('input', function() {
        document.getElementById('oracao-char').textContent = this.value.length + '/1000';
    });

    async function enviarOracaoMin() {
        const txt = document.getElementById('oracao-texto').value.trim();
        if (!txt) return;
        const btn = document.getElementById('btn-oracao-enviar');
        btn.disabled = true;
        try {
            const r = await fetch('api/pedidos_oracao.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_ORACAO },
                body: JSON.stringify({ texto: txt, ministerio_id: MIN_ORACAO_ID }),
            });
            const d = await r.json();
            if (!r.ok) throw new Error(d.error || 'Erro.');
            document.getElementById('oracao-texto').value = '';
            document.getElementById('oracao-char').textContent = '0/500';
            await carregarOracaoMin();
        } catch (e) {
            alert(e.message);
        } finally {
            btn.disabled = false;
        }
    }

    async function toggleOracaoMin(id, btn) {
        try {
            const r    = await fetch(`api/pedidos_oracao.php?id=${id}`, {
                method: 'PUT',
                headers: { 'X-CSRF-TOKEN': CSRF_ORACAO },
            });
            const data = await r.json();
            if (!r.ok) throw new Error(data.error);
            btn.querySelector('.orando-c').textContent = data.count;
            btn.style.cssText = data.orando
                ? 'background-color:color-mix(in srgb,var(--app-primary) 15%,transparent);color:var(--app-primary);'
                : 'background-color:#f1f5f9;color:#6b7280;';
        } catch (e) { alert(e.message); }
    }

    async function deleteOracaoMin(id) {
        if (!confirm('Excluir este pedido?')) return;
        try {
            const r = await fetch(`api/pedidos_oracao.php?id=${id}`, {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_ORACAO },
            });
            if (!r.ok) throw new Error('Erro ao excluir.');
            document.getElementById('ormin-' + id)?.remove();
        } catch (e) { alert(e.message); }
    }

    carregarOracaoMin();
    <?php endif; ?>

    // ── Push Notifications ────────────────────────────────────────────────────
    <?php if ($user): ?>
    const VAPID_PUB = '<?= VAPID_PUBLIC_KEY ?>';
    const MIN_ID    = <?= (int)$ministerio['id'] ?>;
    let notifPrefs  = { notify_events: 0, notify_schedules: 0, notify_general: 0 };

    function _b64u(b) {
        const pad = '='.repeat((4 - b.length % 4) % 4);
        const raw = atob((b + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from([...raw].map(c => c.charCodeAt(0)));
    }

    function setToggle(type, on) {
        const track = document.getElementById(`toggle-${type}-track`);
        const thumb = document.getElementById(`toggle-${type}-thumb`);
        if (!track) return;
        track.style.backgroundColor = on ? 'var(--app-primary)' : 'var(--app-border)';
        thumb.style.transform       = on ? 'translateX(20px)' : 'translateX(0)';
        if (type === 'schedules') {
            const wrap = document.getElementById('schedules-timing-wrap');
            if (wrap) wrap.classList.toggle('hidden', !on);
        }
    }

    function onAntecedenciaChange() {
        const sel  = document.getElementById('schedules-antecedencia');
        const wrap = document.getElementById('antecedencia-custom-wrap');
        if (sel.value === 'custom') {
            wrap.classList.remove('hidden');
        } else {
            wrap.classList.add('hidden');
            saveAntecedencia();
        }
    }

    let _antSaveTimer = null;
    async function saveAntecedencia() {
        const sel = document.getElementById('schedules-antecedencia');
        if (!sel) return;
        let minutes;
        if (sel.value === 'custom') {
            const dias  = parseInt(document.getElementById('ant-dias')?.value)  || 0;
            const horas = parseInt(document.getElementById('ant-horas')?.value) || 0;
            const mins  = parseInt(document.getElementById('ant-mins')?.value)  || 0;
            minutes = dias * 1440 + horas * 60 + mins;
            if (minutes < 1) return;
            // Preview label
            const preview = document.getElementById('ant-preview');
            if (preview) {
                const parts = [];
                if (dias)  parts.push(dias  + (dias  === 1 ? ' dia'   : ' dias'));
                if (horas) parts.push(horas + (horas === 1 ? ' hora'  : ' horas'));
                if (mins)  parts.push(mins  + ' min');
                preview.textContent = parts.length ? parts.join(' e ') + ' antes' : '';
            }
            clearTimeout(_antSaveTimer);
            _antSaveTimer = setTimeout(() => _doSaveAntecedencia(minutes), 800);
            return;
        }
        minutes = parseInt(sel.value);
        await _doSaveAntecedencia(minutes);
    }

    async function _doSaveAntecedencia(minutes) {
        const st = document.getElementById('notif-status');
        try {
            await fetch('/api/push-ministry-prefs.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ministerio_id: MIN_ID, schedule_antecedencia: minutes }),
            });
            if (st) { st.textContent = 'Preferência salva ✓'; st.style.color = 'var(--app-primary)'; }
        } catch(_) {
            if (st) { st.textContent = 'Erro ao salvar'; st.style.color = '#DC2626'; }
        }
        setTimeout(() => { if (st) { st.textContent = ''; st.style.color = ''; } }, 3000);
    }

    async function ensureSubscription() {
        if (!('serviceWorker' in navigator && 'PushManager' in window))
            throw new Error('Push não suportado neste navegador');
        const perm = await Notification.requestPermission();
        if (perm !== 'granted') throw new Error('Permissão de notificação negada');
        const reg = await navigator.serviceWorker.ready;
        let sub   = await reg.pushManager.getSubscription();
        if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: _b64u(VAPID_PUB) });
        const j = sub.toJSON();
        await fetch('/api/push-subscribe.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ endpoint: j.endpoint, p256dh: j.keys.p256dh, auth: j.keys.auth }),
        });
    }

    async function toggleNotif(type) {
        const st  = document.getElementById('notif-status');
        const key = type === 'events' ? 'notify_events' : (type === 'schedules' ? 'notify_schedules' : 'notify_general');
        const next = notifPrefs[key] ? 0 : 1;
        try {
            if (next) { st.textContent = 'Ativando…'; await ensureSubscription(); }
            const res  = await fetch('/api/push-ministry-prefs.php', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ministerio_id: MIN_ID, [key]: next }),
            });
            const data = await res.json();
            notifPrefs = { notify_events: data.notify_events, notify_schedules: data.notify_schedules, notify_general: data.notify_general };
            setToggle('events',    data.notify_events);
            setToggle('schedules', data.notify_schedules);
            setToggle('general',   data.notify_general);
            st.textContent = next ? 'Notificações ativadas ✓' : 'Notificações desativadas';
        } catch (err) {
            st.textContent = err.message;
        }
        setTimeout(() => { st.textContent = ''; }, 4000);
    }

    // Carrega estado atual
    fetch('/api/push-ministry-prefs.php?ministerio_id=' + MIN_ID)
        .then(r => r.json())
        .then(d => {
            notifPrefs = d;
            setToggle('events',    d.notify_events);
            setToggle('schedules', d.notify_schedules);
            setToggle('general',   d.notify_general);
            const sel = document.getElementById('schedules-antecedencia');
            if (sel && d.schedule_antecedencia) {
                const fixedVals = ['15','30','60','120','1440'];
                const v = String(d.schedule_antecedencia);
                if (fixedVals.includes(v)) {
                    sel.value = v;
                } else {
                    sel.value = 'custom';
                    document.getElementById('antecedencia-custom-wrap')?.classList.remove('hidden');
                    const total = parseInt(v);
                    const dias  = Math.floor(total / 1440);
                    const horas = Math.floor((total % 1440) / 60);
                    const mins  = total % 60;
                    const dEl = document.getElementById('ant-dias');
                    const hEl = document.getElementById('ant-horas');
                    const mEl = document.getElementById('ant-mins');
                    if (dEl) dEl.value = dias;
                    if (hEl) hEl.value = horas;
                    if (mEl) mEl.value = mins;
                    const preview = document.getElementById('ant-preview');
                    if (preview) {
                        const parts = [];
                        if (dias)  parts.push(dias  + (dias  === 1 ? ' dia'  : ' dias'));
                        if (horas) parts.push(horas + (horas === 1 ? ' hora' : ' horas'));
                        if (mins)  parts.push(mins  + ' min');
                        preview.textContent = parts.length ? parts.join(' e ') + ' antes' : '';
                    }
                }
            }
        })
        .catch(() => {});
    <?php endif; ?>
</script>
</body>
</html>
