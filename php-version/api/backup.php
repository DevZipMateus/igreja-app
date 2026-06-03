<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

if ($method !== 'POST') {
    json_error('Método não permitido.', 405);
}

// ── Auth ──────────────────────────────────────────────────────────────────────
$user = get_session_user();
if (!$user) {
    json_error('Não autenticado.', 401);
}
if (!is_admin($user['role'])) {
    json_error('Acesso negado. Somente administradores podem gerar backups.', 403);
}

// ── Ensure backups directory exists ──────────────────────────────────────────
$backups_dir = __DIR__ . '/../backups';
if (!is_dir($backups_dir)) {
    if (!mkdir($backups_dir, 0750, true)) {
        json_error('Não foi possível criar o diretório de backups.', 500);
    }
}

// ── Export tables ─────────────────────────────────────────────────────────────
$export = [];

// users — omit sensitive fields
$users = db_query('SELECT * FROM users');
$export['users'] = array_map(function (array $row): array {
    unset($row['senha_hash'], $row['senha_visivel']);
    return $row;
}, $users);

// Tables exported as-is
$plain_tables = [
    'ministerios',
    'agendas',
    'horarios_ministerios',
    'pgms',
    'banners',
    'pagina_sobre',
    'tema_visual',
];

foreach ($plain_tables as $table) {
    $rows = db_query("SELECT * FROM `{$table}`");
    // Decode JSON columns so the backup contains proper JSON, not strings
    $export[$table] = array_map(function (array $row) use ($table): array {
        $json_columns = [];
        if ($table === 'agendas') {
            $json_columns = ['extras'];
        } elseif ($table === 'pagina_sobre') {
            $json_columns = ['galeria'];
        }
        foreach ($json_columns as $col) {
            if (isset($row[$col]) && $row[$col] !== null) {
                $decoded = json_decode($row[$col], true);
                if (json_last_error() === JSON_ERROR_NONE) {
                    $row[$col] = $decoded;
                }
            }
        }
        return $row;
    }, $rows);
}

// ── Metadata ──────────────────────────────────────────────────────────────────
$export['_meta'] = [
    'gerado_em'     => date('Y-m-d H:i:s'),
    'gerado_por_id' => $user['id'],
    'gerado_por'    => $user['nome'],
    'versao'        => '1.0',
];

// ── Write file ────────────────────────────────────────────────────────────────
$filename  = 'backup_' . date('Y-m-d_H-i-s') . '.json';
$full_path = $backups_dir . '/' . $filename;

$json_output = json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($json_output === false) {
    json_error('Erro ao serializar os dados para JSON.', 500);
}

if (file_put_contents($full_path, $json_output) === false) {
    json_error('Erro ao salvar o arquivo de backup.', 500);
}

json_ok(['success' => true, 'filename' => $filename]);
