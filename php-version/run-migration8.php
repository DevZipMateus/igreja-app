<?php
require_once __DIR__ . '/includes/functions.php';
$steps = [];

// 1. Tabela devocionais
try {
    db_execute("CREATE TABLE IF NOT EXISTS devocionais (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        user_id       INT NOT NULL,
        unidade_id    INT NOT NULL DEFAULT 1,
        ministerio_id INT NULL DEFAULT NULL,
        titulo        VARCHAR(255) NOT NULL,
        conteudo      MEDIUMTEXT NOT NULL,
        created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        expira_at     DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $steps[] = ['ok', 'Tabela devocionais criada'];
} catch (Exception $e) {
    $steps[] = ['err', 'devocionais: ' . $e->getMessage()];
}

// 2. Colunas em tema_visual
$cols = [
    'yt_channel_id'  => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS yt_channel_id VARCHAR(100) NULL",
    'yt_api_key'     => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS yt_api_key VARCHAR(200) NULL",
    'yt_playlist_id' => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS yt_playlist_id VARCHAR(100) NULL",
    'spotify_url'    => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS spotify_url VARCHAR(255) NULL",
    'live_ativa'     => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS live_ativa TINYINT NOT NULL DEFAULT 0",
    'live_video_id'  => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS live_video_id VARCHAR(50) NULL",
    'cron_secret'    => "ALTER TABLE tema_visual ADD COLUMN IF NOT EXISTS cron_secret VARCHAR(64) NULL",
];
foreach ($cols as $name => $sql) {
    try {
        db_execute($sql);
        $steps[] = ['ok', "Coluna {$name} adicionada em tema_visual"];
    } catch (Exception $e) {
        $steps[] = ['err', "{$name}: " . $e->getMessage()];
    }
}

$all_ok = !in_array('err', array_column($steps, 0));
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><title>Migração 8</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="min-h-screen flex items-center justify-center p-4 bg-gray-50">
<div class="w-full max-w-lg rounded-2xl shadow-xl p-8 bg-white">
    <h1 class="text-2xl font-bold mb-1 text-gray-900">Migração 8 — Módulo Conteúdo</h1>
    <p class="text-sm mb-6 text-gray-500">Devocionais, Live, Sermões e Playlist.</p>
    <ul class="space-y-3">
    <?php foreach ($steps as [$s, $m]): ?>
        <li class="flex items-start gap-3 rounded-lg px-4 py-3 text-sm font-medium"
            style="background:<?= $s==='ok'?'#D1FAE5':'#FEE2E2' ?>;color:<?= $s==='ok'?'#065F46':'#991B1B' ?>;">
            <?= $s==='ok'?'✅':'❌' ?> <?= h($m) ?>
        </li>
    <?php endforeach; ?>
    </ul>
    <div class="mt-6 rounded-lg px-4 py-3 text-sm font-semibold text-center"
         style="background:<?= $all_ok?'#D1FAE5':'#FEE2E2' ?>;color:<?= $all_ok?'#065F46':'#991B1B' ?>;">
        <?= $all_ok?'✅ Concluído! Arquivo removido automaticamente.':'❌ Houve erros acima.' ?>
    </div>
</div></body></html>
