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
        'SELECT notify_events, notify_schedules, notify_general, schedule_antecedencia FROM user_ministry_notify WHERE user_id=? AND ministerio_id=?',
        [$user['id'], $ministerio_id]
    );
    json_ok($pref ?? ['notify_events' => 0, 'notify_schedules' => 0, 'notify_general' => 0, 'schedule_antecedencia' => 120]);
}

if ($method === 'POST') {
    $body            = get_json_body();
    $min_id          = (int) ($body['ministerio_id']         ?? $ministerio_id);
    $notify_ev       = isset($body['notify_events'])          ? (int)(bool)$body['notify_events']    : null;
    $notify_sch      = isset($body['notify_schedules'])       ? (int)(bool)$body['notify_schedules'] : null;
    $notify_gen      = isset($body['notify_general'])         ? (int)(bool)$body['notify_general']   : null;
    $antecedencia = isset($body['schedule_antecedencia']) ? (int)$body['schedule_antecedencia'] : null;
    if ($antecedencia !== null && ($antecedencia < 1 || $antecedencia > 10080)) {
        $antecedencia = 120; // fallback se valor absurdo
    }

    if (!$min_id) json_error('ministerio_id obrigatório.', 400);

    $existing = db_row(
        'SELECT id, notify_events, notify_schedules, notify_general, schedule_antecedencia FROM user_ministry_notify WHERE user_id=? AND ministerio_id=?',
        [$user['id'], $min_id]
    );

    if ($existing) {
        $ev  = $notify_ev    ?? $existing['notify_events'];
        $sch = $notify_sch   ?? $existing['notify_schedules'];
        $gen = $notify_gen   ?? $existing['notify_general'];
        $ant = $antecedencia ?? $existing['schedule_antecedencia'] ?? 120;
        db_execute(
            'UPDATE user_ministry_notify SET notify_events=?, notify_schedules=?, notify_general=?, schedule_antecedencia=? WHERE id=?',
            [$ev, $sch, $gen, $ant, $existing['id']]
        );
    } else {
        $ev  = $notify_ev    ?? 1;
        $sch = $notify_sch   ?? 1;
        $gen = $notify_gen   ?? 1;
        $ant = $antecedencia ?? 120;
        db_execute(
            'INSERT INTO user_ministry_notify (user_id, ministerio_id, notify_events, notify_schedules, notify_general, schedule_antecedencia) VALUES (?,?,?,?,?,?)',
            [$user['id'], $min_id, $ev, $sch, $gen, $ant]
        );
    }

    json_ok(['success' => true, 'notify_events' => $ev, 'notify_schedules' => $sch, 'notify_general' => $gen, 'schedule_antecedencia' => $ant]);
}

json_error('Método não permitido.', 405);
