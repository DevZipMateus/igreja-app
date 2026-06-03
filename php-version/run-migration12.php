<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = get_session_user();
if (!$user || $user['role'] !== 'admin_master') {
    http_response_code(403); die('Acesso negado.');
}

try {
    db_execute("ALTER TABLE pgms ADD COLUMN telefone_lider VARCHAR(20) NULL DEFAULT NULL AFTER lider_pgm");
    echo '<p style="color:green;font-family:monospace;">✔ Coluna telefone_lider adicionada à tabela pgms.</p>';
} catch (\Throwable $e) {
    if (str_contains($e->getMessage(), 'Duplicate column')) {
        echo '<p style="color:orange;font-family:monospace;">⚠ Coluna telefone_lider já existe.</p>';
    } else {
        echo '<p style="color:red;font-family:monospace;">✘ Erro: ' . htmlspecialchars($e->getMessage()) . '</p>';
        exit;
    }
}

// Auto-delete após sucesso
@unlink(__FILE__);
echo '<p style="color:green;font-family:monospace;">✔ Arquivo de migração removido.</p>';
