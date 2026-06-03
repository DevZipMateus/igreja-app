<?php
// POST — admin envia notificação manual para subscribers de um ministério
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/push.php';

$user = get_session_user();
if (!$user) json_error('Não autenticado.', 401);
if (!in_array($user['role'], ['admin_master', 'lider'])) json_error('Acesso negado.', 403);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_error('Método não permitido.', 405);

$body          = get_json_body();
$ministerio_id = (int) ($body['ministerio_id'] ?? 0);
$title         = trim($body['title'] ?? '');
$message       = trim($body['body']  ?? '');
$url           = trim($body['url']   ?? '/eventos.php');

if (!$title || !$message) json_error('Título e mensagem são obrigatórios.', 400);

if ($ministerio_id) {
    $min = db_row('SELECT nome FROM ministerios WHERE id=?', [$ministerio_id]);
    if (!$min) json_error('Ministério não encontrado.', 404);
    $count = push_send_to_ministry($ministerio_id, $title, $message, ['url' => $url], 'general');
} else {
    // Envia para todos os subscribers
    $subs  = db_query('SELECT * FROM push_subscriptions');
    $count = 0;
    foreach ($subs as $sub) {
        if (push_send($sub, $title, $message, ['url' => $url])) $count++;
    }
}

json_ok(['success' => true, 'sent' => $count]);
