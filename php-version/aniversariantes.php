<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_comunidade'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$uid = get_current_unidade_id();

$all_bdays = db_query(
    'SELECT id, nome_completo, foto_url,
            MONTH(data_aniversario) AS mes,
            DAY(data_aniversario)   AS dia
       FROM users
      WHERE data_aniversario IS NOT NULL AND unidade_id = ?
      ORDER BY MONTH(data_aniversario), DAY(data_aniversario)',
    [$uid]
);

$aniversariantes = [];
$hoje = new DateTime();
for ($i = 0; $i <= 6; $i++) {
    $dia_obj = (clone $hoje)->modify("+{$i} days");
    foreach ($all_bdays as $u) {
        if ((int)$u['mes'] === (int)$dia_obj->format('m') && (int)$u['dia'] === (int)$dia_obj->format('d')) {
            $u['data_fmt']      = $dia_obj->format('d/m');
            $u['dia_semana']    = ['Domingo','Segunda','Terça','Quarta','Quinta','Sexta','Sábado'][(int)$dia_obj->format('w')];
            $u['hoje']          = ($i === 0);
            $aniversariantes[]  = $u;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aniversariantes — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --font-display: 'Spectral', 'Georgia', serif;
            --font-body: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        body { font-family: var(--font-body); background-color: var(--app-bg); color: var(--app-text); -webkit-font-smoothing: antialiased; }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }
    </style>
</head>
<body class="min-h-screen pb-16">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <div class="max-w-2xl mx-auto px-4 pt-5 pb-10">

        <?php if (empty($aniversariantes)): ?>
        <div class="text-center py-24">
            <div class="text-6xl mb-4">🎂</div>
            <p class="font-semibold text-lg" style="color: var(--app-text);">Nenhum aniversariante essa semana</p>
            <p class="text-sm mt-1" style="color: var(--app-muted);">Volte em breve!</p>
        </div>

        <?php else: ?>
        <div class="space-y-3">
        <?php foreach ($aniversariantes as $a):
            $ringStyle = $a['hoje']
                ? 'box-shadow: 0 0 0 2px #f59e0b, 0 1px 4px rgba(0,0,0,0.06);'
                : 'box-shadow: 0 1px 3px rgba(0,0,0,0.04);';
        ?>
        <div class="flex items-center gap-4 p-4 rounded-2xl border"
             style="background:var(--app-card); border-color:<?= $a['hoje'] ? '#f59e0b' : 'var(--app-border)' ?>; <?= $ringStyle ?>">

            <!-- Avatar -->
            <?php if (!empty($a['foto_url'])): ?>
                <img src="<?= h($a['foto_url']) ?>" alt="<?= h($a['nome_completo']) ?>"
                     class="w-14 h-14 rounded-full object-cover flex-shrink-0">
            <?php else: ?>
                <div class="w-14 h-14 rounded-full flex items-center justify-center font-bold text-xl flex-shrink-0"
                     style="background: linear-gradient(135deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 60%, black)); color: var(--app-primary-text);">
                    <?= h(mb_strtoupper(mb_substr($a['nome_completo'], 0, 1))) ?>
                </div>
            <?php endif; ?>

            <!-- Info -->
            <div class="flex-1 min-w-0">
                <p class="font-bold text-base leading-tight truncate" style="color: var(--app-text);"><?= h($a['nome_completo']) ?></p>
                <div class="flex items-center gap-2 mt-1">
                    <?php if ($a['hoje']): ?>
                    <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-0.5 rounded-full"
                          style="background:#fef3c7; color:#92400e;">
                        🎉 Hoje!
                    </span>
                    <?php else: ?>
                    <span class="text-sm font-medium" style="color: var(--app-muted);">
                        <?= h($a['dia_semana']) ?>, <?= h($a['data_fmt']) ?>
                    </span>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Emoji -->
            <span class="text-2xl flex-shrink-0"><?= $a['hoje'] ? '🎉' : '🎂' ?></span>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
</body>
</html>
