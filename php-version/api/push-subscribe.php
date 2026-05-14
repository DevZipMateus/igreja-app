<?php
// POST  — salva/atualiza subscription + preferências de ministérios
// DELETE — remove subscription do dispositivo atual
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = get_session_user();
if (!$user) json_error('Não autenticado.', 401);

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    $body = get_json_body();

    $endpoint = trim($body['endpoint'] ?? '');
    $p256dh   = trim($body['p256dh']   ?? '');
    $auth     = trim($body['auth']     ?? '');

    if (!$endpoint || !$p256dh || !$auth) json_error('Dados de subscription incompletos.', 400);

    // Upsert subscription
    $existing = db_row('SELECT id FROM push_subscriptions WHERE endpoint = ?', [$endpoint]);
    if ($existing) {
        db_execute(
            'UPDATE push_subscriptions SET user_id=?, p256dh=?, auth=? WHERE endpoint=?',
            [$user['id'], $p256dh, $auth, $endpoint]
        );
    } else {
        db_execute(
            'INSERT INTO push_subscriptions (user_id, endpoint, p256dh, auth, created_at) VALUES (?,?,?,?,NOW())',
            [$user['id'], $endpoint, $p256dh, $auth]
        );
    }

    json_ok(['success' => true]);
}

if ($method === 'DELETE') {
    $body     = get_json_body();
    $endpoint = trim($body['endpoint'] ?? '');
    if ($endpoint) {
        db_execute('DELETE FROM push_subscriptions WHERE endpoint = ? AND user_id = ?', [$endpoint, $user['id']]);
    }
    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
