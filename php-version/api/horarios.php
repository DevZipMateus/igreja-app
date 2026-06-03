<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method        = $_SERVER['REQUEST_METHOD'];
$id            = isset($_GET['id'])            ? (int) $_GET['id']            : null;
$ministerio_id = isset($_GET['ministerio_id']) ? (int) $_GET['ministerio_id'] : null;

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Single by ID
    if ($id) {
        $horario = db_row('SELECT * FROM horarios_ministerios WHERE id = ?', [$id]);
        if (!$horario) {
            json_error('Horário não encontrado.', 404);
        }
        json_ok($horario);
    }

    // List active horarios
    $sql    = 'SELECT * FROM horarios_ministerios WHERE ativo = 1';
    $params = [];

    if ($ministerio_id) {
        $sql     .= ' AND ministerio_id = ?';
        $params[] = $ministerio_id;
    }

    $sql .= ' ORDER BY dia_semana, horario';

    json_ok(db_query($sql, $params));
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_lider($user['role'])) {
        json_error('Acesso negado. Somente líderes ou administradores podem criar horários.', 403);
    }

    $body = get_json_body();

    $min_id     = isset($body['ministerio_id']) ? (int) $body['ministerio_id'] : 0;
    $titulo     = trim($body['titulo']     ?? '');
    $dia_semana = trim($body['dia_semana'] ?? '');
    $horario    = trim($body['horario']    ?? '');

    if (!$min_id) {
        json_error('O campo "ministerio_id" é obrigatório.', 400);
    }
    if ($titulo === '') {
        json_error('O campo "titulo" é obrigatório.', 400);
    }
    if ($dia_semana === '') {
        json_error('O campo "dia_semana" é obrigatório.', 400);
    }
    if ($horario === '') {
        json_error('O campo "horario" é obrigatório.', 400);
    }

    // Validate time format HH:MM or HH:MM:SS
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horario)) {
        json_error('Formato de "horario" inválido. Use HH:MM.', 400);
    }

    $local_evento  = $body['local_evento']  ?? null;
    $observacao    = $body['observacao']    ?? null;
    $ativo         = isset($body['ativo']) ? (int)(bool) $body['ativo'] : 1;
    $semana_do_mes = isset($body['semana_do_mes']) && $body['semana_do_mes'] !== '' && $body['semana_do_mes'] !== null
        ? (int) $body['semana_do_mes'] : null;

    $new_id = db_insert(
        'INSERT INTO horarios_ministerios
            (ministerio_id, titulo, dia_semana, horario, local_evento, observacao, ativo, semana_do_mes, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [$min_id, $titulo, $dia_semana, $horario, $local_evento, $observacao, $ativo, $semana_do_mes]
    );

    json_ok(['success' => true, 'id' => $new_id], 201);
}

// ── PUT ───────────────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_lider($user['role'])) {
        json_error('Acesso negado. Somente líderes ou administradores podem editar horários.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM horarios_ministerios WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Horário não encontrado.', 404);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = ['ministerio_id', 'titulo', 'dia_semana', 'horario', 'local_evento', 'observacao', 'ativo', 'semana_do_mes'];
    $sets    = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        $value = $body[$field];
        if ($field === 'horario' && $value !== null) {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
                json_error('Formato de "horario" inválido. Use HH:MM.', 400);
            }
        }
        if ($field === 'ativo') {
            $value = (int)(bool) $value;
        }
        $sets[]   = "`{$field}` = ?";
        $params[] = $value;
    }

    if (empty($sets)) {
        json_error('Nenhum campo válido para atualizar.', 400);
    }

    $params[] = $id;
    db_execute('UPDATE horarios_ministerios SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_lider($user['role'])) {
        json_error('Acesso negado. Somente líderes ou administradores podem excluir horários.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM horarios_ministerios WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Horário não encontrado.', 404);
    }

    db_execute('DELETE FROM horarios_ministerios WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
