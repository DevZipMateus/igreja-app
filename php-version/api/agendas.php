<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method        = $_SERVER['REQUEST_METHOD'];
$id            = isset($_GET['id'])            ? (int) $_GET['id']            : null;
$ministerio_id = isset($_GET['ministerio_id']) ? (int) $_GET['ministerio_id'] : null;

/**
 * Verifica se o usuário líder (não admin) é líder do ministério informado.
 */
function check_lider_ministerio(int $user_id, int $ministerio_id): bool {
    $row = db_row(
        'SELECT id FROM lideres_ministerios WHERE user_id = ? AND ministerio_id = ?',
        [$user_id, $ministerio_id]
    );
    return $row !== null;
}

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Single by ID
    if ($id) {
        $agenda = db_row('SELECT * FROM agendas WHERE id = ?', [$id]);
        if (!$agenda) {
            json_error('Agenda não encontrada.', 404);
        }
        if ($agenda['extras'] !== null) {
            $agenda['extras'] = json_decode($agenda['extras'], true);
        }
        json_ok($agenda);
    }

    // List (future events)
    $sql    = 'SELECT * FROM agendas WHERE data_evento >= NOW()';
    $params = [];

    if ($ministerio_id) {
        $sql     .= ' AND ministerio_id = ?';
        $params[] = $ministerio_id;
    }

    $sql .= ' ORDER BY data_evento ASC';

    $agendas = db_query($sql, $params);
    foreach ($agendas as &$agenda) {
        if ($agenda['extras'] !== null) {
            $agenda['extras'] = json_decode($agenda['extras'], true);
        }
    }
    unset($agenda);

    json_ok($agendas);
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_lider($user['role'])) {
        json_error('Acesso negado. Somente líderes ou administradores podem criar agendas.', 403);
    }

    $body = get_json_body();

    // Required fields
    $min_id     = isset($body['ministerio_id']) ? (int) $body['ministerio_id'] : 0;
    $titulo     = trim($body['titulo']     ?? '');
    $data_evento = trim($body['data_evento'] ?? '');

    if (!$min_id) {
        json_error('O campo "ministerio_id" é obrigatório.', 400);
    }
    if ($titulo === '') {
        json_error('O campo "titulo" é obrigatório.', 400);
    }
    if ($data_evento === '') {
        json_error('O campo "data_evento" é obrigatório.', 400);
    }
    if (!strtotime($data_evento)) {
        json_error('Formato de "data_evento" inválido.', 400);
    }

    // Lider (não admin) deve ser líder do ministério
    if (!is_admin($user['role']) && !check_lider_ministerio((int) $user['id'], $min_id)) {
        json_error('Você não é líder deste ministério.', 403);
    }

    // Optional fields
    $descricao      = $body['descricao']      ?? null;
    $local_evento   = $body['local_evento']   ?? null;
    $imagem_url     = $body['imagem_url']     ?? null;
    $valor          = isset($body['valor'])   ? (float) $body['valor'] : null;
    $vestimenta     = $body['vestimenta']     ?? null;
    $o_que_levar    = $body['o_que_levar']    ?? null;
    $link_inscricao = $body['link_inscricao'] ?? null;
    $extras         = isset($body['extras'])  ? json_encode($body['extras'], JSON_UNESCAPED_UNICODE) : null;

    $new_id = db_insert(
        'INSERT INTO agendas
            (ministerio_id, titulo, descricao, data_evento, local_evento, imagem_url,
             valor, vestimenta, o_que_levar, link_inscricao, extras, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [$min_id, $titulo, $descricao, $data_evento, $local_evento, $imagem_url,
         $valor, $vestimenta, $o_que_levar, $link_inscricao, $extras]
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
        json_error('Acesso negado. Somente líderes ou administradores podem editar agendas.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT * FROM agendas WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Agenda não encontrada.', 404);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    // Determine ministerio_id for auth check
    $check_min_id = isset($body['ministerio_id']) ? (int) $body['ministerio_id'] : (int) $existing['ministerio_id'];
    if (!is_admin($user['role']) && !check_lider_ministerio((int) $user['id'], $check_min_id)) {
        json_error('Você não é líder deste ministério.', 403);
    }

    $allowed = [
        'ministerio_id', 'titulo', 'descricao', 'data_evento', 'local_evento',
        'imagem_url', 'valor', 'vestimenta', 'o_que_levar', 'link_inscricao', 'extras'
    ];
    $sets   = [];
    $params = [];

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        $value = $body[$field];
        if ($field === 'data_evento' && $value !== null && !strtotime($value)) {
            json_error('Formato de "data_evento" inválido.', 400);
        }
        if ($field === 'extras' && $value !== null) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if ($field === 'valor' && $value !== null) {
            $value = (float) $value;
        }
        $sets[]   = "`{$field}` = ?";
        $params[] = $value;
    }

    if (empty($sets)) {
        json_error('Nenhum campo válido para atualizar.', 400);
    }

    $params[] = $id;
    db_execute('UPDATE agendas SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_lider($user['role'])) {
        json_error('Acesso negado. Somente líderes ou administradores podem excluir agendas.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT * FROM agendas WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Agenda não encontrada.', 404);
    }

    // Lider (não admin) deve ser líder do ministério da agenda
    if (!is_admin($user['role']) && !check_lider_ministerio((int) $user['id'], (int) $existing['ministerio_id'])) {
        json_error('Você não é líder deste ministério.', 403);
    }

    db_execute('DELETE FROM agendas WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
