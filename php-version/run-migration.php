<?php
require_once __DIR__ . '/includes/db.php';

$sql = "CREATE TABLE IF NOT EXISTS push_scheduled_notifications (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

$error = null;
try {
    get_db()->exec($sql);
    @unlink(__FILE__);
} catch (\PDOException $e) {
    $error = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><title>Migração</title>
<style>body{font-family:system-ui,sans-serif;max-width:480px;margin:60px auto;padding:0 20px}
.ok{color:#166534;background:#f0fdf4;border:1px solid #bbf7d0;padding:16px;border-radius:10px}
.err{color:#991b1b;background:#fef2f2;border:1px solid #fecaca;padding:16px;border-radius:10px}</style>
</head>
<body>
<?php if (!$error): ?>
<div class="ok">
    ✅ <strong>Tabela criada com sucesso!</strong><br>
    <small>push_scheduled_notifications — arquivo apagado automaticamente.</small>
</div>
<?php else: ?>
<div class="err">❌ Erro: <?= htmlspecialchars($error) ?></div>
<?php endif; ?>
</body></html>
