<?php
require_once __DIR__ . '/includes/db.php';

$tables = [
    'push_subscriptions' => "CREATE TABLE IF NOT EXISTS push_subscriptions (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        user_id    INT NOT NULL,
        endpoint   TEXT NOT NULL,
        p256dh     VARCHAR(255) NOT NULL,
        auth       VARCHAR(255) NOT NULL,
        created_at DATETIME DEFAULT NOW(),
        UNIQUE KEY uq_endpoint (endpoint(191))
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'user_ministry_notify' => "CREATE TABLE IF NOT EXISTS user_ministry_notify (
        id               INT AUTO_INCREMENT PRIMARY KEY,
        user_id          INT NOT NULL,
        ministerio_id    INT NOT NULL,
        notify_events    TINYINT(1) NOT NULL DEFAULT 1,
        notify_schedules TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uq_user_min (user_id, ministerio_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'push_notification_log' => "CREATE TABLE IF NOT EXISTS push_notification_log (
        id            INT AUTO_INCREMENT PRIMARY KEY,
        lock_key      VARCHAR(100) NOT NULL,
        ministerio_id INT NOT NULL,
        sent_count    INT NOT NULL DEFAULT 0,
        created_at    DATETIME DEFAULT NOW(),
        UNIQUE KEY uq_lock (lock_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

    'push_scheduled_notifications' => "CREATE TABLE IF NOT EXISTS push_scheduled_notifications (
        id         INT AUTO_INCREMENT PRIMARY KEY,
        banner_id  INT NULL,
        title      VARCHAR(255) NOT NULL,
        body       TEXT NOT NULL,
        url        VARCHAR(500) DEFAULT '/eventos.php',
        send_at    DATETIME NOT NULL,
        sent       TINYINT(1) NOT NULL DEFAULT 0,
        sent_at    DATETIME NULL,
        created_at DATETIME DEFAULT NOW(),
        INDEX idx_pending (sent, send_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

$results = [];
foreach ($tables as $name => $sql) {
    try {
        get_db()->exec($sql);
        $results[$name] = 'ok';
    } catch (\PDOException $e) {
        $results[$name] = $e->getMessage();
    }
}

$all_ok = !in_array(false, array_map(fn($v) => $v === 'ok', $results), true);
if ($all_ok) @unlink(__FILE__);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><title>Migração</title>
<style>
body { font-family: system-ui,sans-serif; max-width:520px; margin:60px auto; padding:0 20px; }
h2   { font-size:1.1rem; margin-bottom:1rem; }
li   { padding: 4px 0; }
.ok  { color:#166534; }
.err { color:#991b1b; }
.box-ok  { background:#f0fdf4; border:1px solid #bbf7d0; padding:16px 20px; border-radius:10px; }
.box-err { background:#fef2f2; border:1px solid #fecaca; padding:16px 20px; border-radius:10px; }
small { color:#6b7280; }
</style></head>
<body>
<h2>Migração — Notificações Push</h2>
<div class="<?= $all_ok ? 'box-ok' : 'box-err' ?>">
    <ul style="list-style:none;padding:0;margin:0;">
    <?php foreach ($results as $table => $status): ?>
        <li class="<?= $status === 'ok' ? 'ok' : 'err' ?>">
            <?= $status === 'ok' ? '✅' : '❌' ?>
            <strong><?= htmlspecialchars($table) ?></strong>
            <?= $status !== 'ok' ? ' — ' . htmlspecialchars($status) : '' ?>
        </li>
    <?php endforeach; ?>
    </ul>
    <?php if ($all_ok): ?>
    <p style="margin:12px 0 0;"><small>Arquivo apagado automaticamente.</small></p>
    <?php endif; ?>
</div>
</body></html>
