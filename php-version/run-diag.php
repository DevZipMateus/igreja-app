<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: text/html; charset=utf-8');

$checks = [];

// PHP version
$checks[] = ['ok', 'PHP: ' . PHP_VERSION];

// match() support (PHP 8.0+)
if (PHP_VERSION_ID >= 80000) {
    $checks[] = ['ok', 'match() suportado (PHP 8+)'];
} else {
    $checks[] = ['err', 'match() NÃO suportado — PHP 8.0+ obrigatório (atual: ' . PHP_VERSION . ')'];
}

// Tabela unidades
try {
    $r = db_row("SHOW TABLES LIKE 'unidades'");
    $checks[] = [$r ? 'ok' : 'err', 'Tabela unidades: ' . ($r ? 'existe' : 'NÃO EXISTE')];
} catch (Exception $e) {
    $checks[] = ['err', 'Erro ao checar tabela unidades: ' . $e->getMessage()];
}

// Colunas unidade_id
foreach (['users', 'pgms', 'ministerios', 'banners', 'pagina_sobre'] as $table) {
    try {
        $r = db_row("SHOW COLUMNS FROM `{$table}` LIKE 'unidade_id'");
        $checks[] = [$r ? 'ok' : 'err', "{$table}.unidade_id: " . ($r ? 'existe' : 'NÃO EXISTE')];
    } catch (Exception $e) {
        $checks[] = ['err', "Erro ao checar {$table}: " . $e->getMessage()];
    }
}

// Testa is_master_admin / get_admin_unidade_id com usuário fake
try {
    $fake_user = ['id' => 999999, 'login' => '__test__', 'role' => 'membro'];
    $result = is_master_admin($fake_user);
    $checks[] = ['ok', 'is_master_admin() funciona: ' . ($result ? 'true' : 'false')];
} catch (Throwable $e) {
    $checks[] = ['err', 'is_master_admin() erro: ' . $e->getMessage()];
}

try {
    $fake_user = ['id' => 999999, 'login' => '__test__', 'role' => 'membro'];
    $result = get_admin_unidade_id($fake_user);
    $checks[] = ['ok', 'get_admin_unidade_id() funciona: ' . var_export($result, true)];
} catch (Throwable $e) {
    $checks[] = ['err', 'get_admin_unidade_id() erro: ' . $e->getMessage()];
}

// Unidades ativas
try {
    $units = db_query("SELECT id, nome, ativa FROM unidades ORDER BY id ASC");
    foreach ($units as $u) {
        $checks[] = ['ok', "Unidade {$u['id']}: {$u['nome']} (ativa={$u['ativa']})"];
    }
    $checks[] = [count($units) > 1 ? 'ok' : 'err', count($units) . ' unidade(s) — tabs exigem 2+'];
} catch (Exception $e) {
    $checks[] = ['err', 'Erro ao listar unidades: ' . $e->getMessage()];
}

// Usuário da sessão atual
require_once __DIR__ . '/includes/auth.php';
$sess_user = get_session_user();
if ($sess_user) {
    $checks[] = ['ok', 'Sessão: ' . $sess_user['login'] . ' | role=' . $sess_user['role'] . ' | unidade_id_sessao=' . ($sess_user['unidade_id'] ?? '?')];
    // Pega unidade_id real do banco
    try {
        $db_row = db_row('SELECT unidade_id FROM users WHERE id = ?', [$sess_user['id']]);
        $uid_db = (int)($db_row['unidade_id'] ?? 0);
        $checks[] = [$uid_db === 1 ? 'ok' : 'err', 'unidade_id no banco: ' . $uid_db . ($uid_db === 1 ? ' (master admin ✓)' : ' (NÃO é master — deve ser 1 para ver tabs)')];
    } catch (Exception $e) {
        $checks[] = ['err', 'Erro ao buscar unidade_id do user: ' . $e->getMessage()];
    }
    try {
        $is_master = is_master_admin($sess_user);
        $checks[] = [$is_master ? 'ok' : 'err', 'is_master_admin(): ' . ($is_master ? 'true — deve ver tabs' : 'false — NÃO vê tabs')];
    } catch (Throwable $e) {
        $checks[] = ['err', 'is_master_admin() erro: ' . $e->getMessage()];
    }
} else {
    $checks[] = ['err', 'Sem sessão — faça login antes de acessar este diagnóstico'];
}

// Versão BD
try {
    $v = db_row("SELECT VERSION() AS v");
    $checks[] = ['ok', 'BD: ' . ($v['v'] ?? '?')];
} catch (Exception $e) {
    $checks[] = ['err', 'Erro ao checar versão BD'];
}
?>
<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Diagnóstico</title>
<script src="https://cdn.tailwindcss.com"></script></head>
<body class="p-8 bg-gray-50">
<div class="max-w-lg mx-auto bg-white rounded-2xl shadow p-8">
    <h1 class="text-xl font-bold mb-6">Diagnóstico Completo</h1>
    <ul class="space-y-2">
    <?php foreach ($checks as [$s, $msg]): ?>
        <li class="px-4 py-2 rounded-lg text-sm font-medium <?= $s === 'ok' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
            <?= $s === 'ok' ? '✅' : '❌' ?> <?= htmlspecialchars($msg) ?>
        </li>
    <?php endforeach; ?>
    </ul>
</div>
</body></html>
