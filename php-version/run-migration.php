<?php
// Executa a migração do banco e se auto-deleta depois
// Acesse: https://seusite.com.br/run-migration.php
// ATENÇÃO: este arquivo se apaga sozinho após executar com sucesso

require_once __DIR__ . '/includes/db.php';

$sql = file_get_contents(__DIR__ . '/includes/migration_push.sql');

// Remove comentários e divide em statements
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    fn($s) => $s !== '' && !str_starts_with(ltrim($s), '--')
);

$errors  = [];
$success = [];

foreach ($statements as $stmt) {
    try {
        get_db()->exec($stmt);
        // Pega o nome da tabela do CREATE TABLE
        if (preg_match('/CREATE TABLE.*?`?(\w+)`?\s*\(/i', $stmt, $m)) {
            $success[] = 'Tabela <strong>' . htmlspecialchars($m[1]) . '</strong> criada (ou já existia).';
        }
    } catch (\PDOException $e) {
        $errors[] = htmlspecialchars($e->getMessage());
    }
}

// Auto-deleta este arquivo se tudo correu bem
if (empty($errors)) {
    @unlink(__FILE__);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Migração do banco</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 560px; margin: 60px auto; padding: 0 20px; }
        h1   { font-size: 1.25rem; margin-bottom: 1rem; }
        ul   { padding-left: 1.2rem; line-height: 2; }
        .ok  { color: #166534; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 14px 18px; border-radius: 10px; }
        .err { color: #991b1b; background: #fef2f2; border: 1px solid #fecaca; padding: 14px 18px; border-radius: 10px; }
        .note { font-size: .85rem; color: #6b7280; margin-top: 1rem; }
    </style>
</head>
<body>
    <h1>Migração — Notificações Push</h1>

    <?php if (!empty($success)): ?>
    <div class="ok">
        <strong>✅ Concluído!</strong>
        <ul><?php foreach ($success as $s) echo "<li>{$s}</li>"; ?></ul>
        <p class="note">Este arquivo foi apagado automaticamente do servidor.</p>
    </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="err">
        <strong>❌ Erros:</strong>
        <ul><?php foreach ($errors as $e) echo "<li>{$e}</li>"; ?></ul>
    </div>
    <?php endif; ?>
</body>
</html>
