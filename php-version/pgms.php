<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

$pgms = db_query(
    "SELECT id, nome_grupo, lider_pgm, endereco, link_maps, dia_semana,
            TIME_FORMAT(horario, '%H:%i') AS horario, ativo
     FROM pgms
     WHERE ativo = 1
     ORDER BY
         CASE dia_semana
             WHEN 'Domingo'       THEN 1
             WHEN 'Segunda-feira' THEN 2
             WHEN 'Terça-feira'   THEN 3
             WHEN 'Quarta-feira'  THEN 4
             WHEN 'Quinta-feira'  THEN 5
             WHEN 'Sexta-feira'   THEN 6
             WHEN 'Sábado'        THEN 7
             ELSE 8
         END, horario ASC"
);

$diasAbrev = [
    'Domingo'       => 'Dom',
    'Segunda-feira' => 'Seg',
    'Terça-feira'   => 'Ter',
    'Quarta-feira'  => 'Qua',
    'Quinta-feira'  => 'Qui',
    'Sexta-feira'   => 'Sex',
    'Sábado'        => 'Sáb',
];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PGMs — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="min-h-screen flex flex-col overflow-x-hidden" style="background-color: var(--app-bg);">

<!-- ═══ HEADER ════════════════════════════════════════════════════════════ -->
<div class="text-white px-4 py-6 sm:py-10"
     style="background: linear-gradient(135deg, color-mix(in srgb, var(--app-primary) 80%, black), color-mix(in srgb, var(--app-primary) 60%, black));">
    <div class="max-w-4xl mx-auto">
        <a href="index.php" class="inline-flex items-center gap-1 text-white/70 hover:text-white text-xs sm:text-sm mb-3">
            <i data-lucide="chevron-left" class="w-4 h-4"></i> Voltar
        </a>
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 sm:w-12 sm:h-12 bg-white/10 rounded-xl flex items-center justify-center flex-shrink-0">
                <i data-lucide="lock" class="w-5 h-5 sm:w-6 sm:h-6" style="color: var(--app-accent);"></i>
            </div>
            <div class="min-w-0">
                <h1 class="text-xl sm:text-2xl font-bold leading-tight">PGMs</h1>
                <p class="text-white/70 text-xs sm:text-sm">Área exclusiva para membros</p>
            </div>
        </div>
    </div>
</div>

<!-- ═══ CONTEÚDO ══════════════════════════════════════════════════════════ -->
<main class="flex-1 px-4 py-5 sm:py-8">
    <div class="max-w-4xl mx-auto">

        <div class="flex items-center gap-2 mb-2">
            <i data-lucide="users" class="w-5 h-5" style="color: var(--app-primary);"></i>
            <h2 class="font-bold text-slate-800 text-base sm:text-lg">Pequenos Grupos de Membros</h2>
        </div>
        <p class="text-slate-500 mb-5 text-xs sm:text-sm">
            Encontre um PGM perto de você e faça parte da comunidade.
        </p>

        <?php if (!empty($pgms)): ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
            <?php foreach ($pgms as $pgm): ?>
            <?php $abrev = $diasAbrev[$pgm['dia_semana']] ?? mb_substr($pgm['dia_semana'], 0, 3); ?>
            <div class="rounded-2xl border shadow-sm hover:shadow-md transition-shadow p-5"
                 style="background-color: var(--app-card); border-color: var(--app-border);">

                <!-- Cabeçalho do card -->
                <div class="flex items-start justify-between gap-3 mb-4">
                    <div class="min-w-0">
                        <h3 class="font-bold text-slate-800 text-base"><?= h($pgm['nome_grupo']) ?></h3>
                        <div class="flex items-center gap-1 text-slate-500 text-sm mt-1">
                            <i data-lucide="user" class="w-4 h-4 flex-shrink-0"></i>
                            <span class="truncate"><?= h($pgm['lider_pgm']) ?></span>
                        </div>
                    </div>
                    <div class="flex flex-col items-center rounded-xl px-3 py-2 min-w-[56px] text-center flex-shrink-0"
                         style="background-color: color-mix(in srgb, var(--app-primary) 10%, white); color: var(--app-primary);">
                        <span class="text-xs font-semibold uppercase"><?= h($abrev) ?></span>
                        <span class="text-sm font-bold"><?= h($pgm['horario'] ?? '') ?></span>
                    </div>
                </div>

                <!-- Endereço -->
                <div class="flex items-start gap-2 text-sm text-slate-600 mb-3">
                    <i data-lucide="map-pin" class="w-4 h-4 mt-0.5 flex-shrink-0" style="color: var(--app-primary);"></i>
                    <span><?= h($pgm['endereco']) ?></span>
                </div>

                <!-- Dia e horário completo -->
                <div class="flex items-center gap-2 text-sm text-slate-500 mb-4">
                    <i data-lucide="clock" class="w-4 h-4 flex-shrink-0" style="color: var(--app-primary);"></i>
                    <span><?= h($pgm['dia_semana']) ?> às <?= h($pgm['horario'] ?? '') ?></span>
                </div>

                <!-- Link Maps -->
                <?php if (!empty($pgm['link_maps'])): ?>
                <a href="<?= h($pgm['link_maps']) ?>"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="w-full flex items-center justify-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold border transition-colors hover:bg-slate-50"
                   style="border-color: var(--app-border); color: var(--app-text);">
                    <i data-lucide="external-link" class="w-4 h-4"></i>
                    Ver no Maps
                </a>
                <?php endif; ?>

            </div>
            <?php endforeach; ?>
        </div>

        <?php else: ?>
        <div class="text-center py-12 text-slate-400 rounded-2xl border border-dashed border-slate-200"
             style="background-color: var(--app-card);">
            <i data-lucide="users" class="w-10 h-10 mx-auto mb-2 opacity-40"></i>
            <p class="font-medium text-sm">Nenhum PGM cadastrado</p>
            <p class="text-xs mt-1">Em breve haverá grupos disponíveis.</p>
        </div>
        <?php endif; ?>

    </div>
</main>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>lucide.createIcons();</script>
</body>
</html>
