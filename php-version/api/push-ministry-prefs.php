<?php
// GET  — retorna preferências do usuário logado para um ministério
// POST — salva/atualiza preferência (toggle eventos e/ou horários)
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = get_session_user();
if (!$user) json_error('Não autenticado.', 401);

$method        = $_SERVER['REQUEST_METHOD'];
$ministerio_id = isset($_GET['ministerio_id']) ? (int) $_GET['ministerio_id'] : 0;

if ($method === 'GET') {
    if (!$ministerio_id) json_error('ministerio_id obrigatório.', 400);
    $pref = db_row(
        'SELECT notify_events, notify_schedules FROM user_ministry_notify WHERE user_id=? AND ministerio_id=?',
        [$user['id'], $ministerio_id]
    );
    json_ok($pref ?? ['notify_events' => 0, 'notify_schedules' => 0]);
}

if ($method === 'POST') {
    $body          = get_json_body();
    $min_id        = (int) ($body['ministerio_id']  ?? $ministerio_id);
    $notify_ev     = isset($body['notify_events'])    ? (int)(bool)$body['notify_events']    : null;
    $notify_sch    = isset($body['notify_schedules']) ? (int)(bool)$body['notify_schedules'] : null;

    if (!$min_id) json_error('ministerio_id obrigatório.', 400);

    $existing = db_row(
        'SELECT id, notify_events, notify_schedules FROM user_ministry_notify WHERE user_id=? AND ministerio_id=?',
        [$user['id'], $min_id]
    );

    if ($existing) {
        $ev  = $notify_ev  ?? $existing['notify_events'];
        $sch = $notify_sch ?? $existing['notify_schedules'];
        db_execute(
            'UPDATE user_ministry_notify SET notify_events=?, notify_schedules=? WHERE id=?',
            [$ev, $sch, $existing['id']]
        );
    } else {
        $ev  = $notify_ev  ?? 1;
        $sch = $notify_sch ?? 1;
        db_execute(
            'INSERT INTO user_ministry_notify (user_id, ministerio_id, notify_events, notify_schedules) VALUES (?,?,?,?)',
            [$user['id'], $min_id, $ev, $sch]
        );
    }

    json_ok(['success' => true, 'notify_events' => $ev, 'notify_schedules' => $sch]);
}

json_error('Método não permitido.', 405);
