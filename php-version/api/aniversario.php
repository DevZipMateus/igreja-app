<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = api_require_membro();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

$body = get_json_body();
$data = isset($body['data_aniversario']) ? trim($body['data_aniversario']) : null;

if ($data !== null && $data !== '') {
    $d = DateTime::createFromFormat('Y-m-d', $data);
    if (!$d || $d->format('Y-m-d') !== $data) {
        json_error('Data inválida.', 400);
    }
} else {
    $data = null;
}

db_execute('UPDATE users SET data_aniversario = ? WHERE id = ?', [$data, $user['id']]);
json_ok(['success' => true]);
