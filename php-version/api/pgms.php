<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado. Faça login para visualizar os PGMs.', 401);
    }

    $pgms = db_query(
        'SELECT * FROM pgms WHERE ativo = 1 ORDER BY dia_semana, horario'
    );
    json_ok($pgms);
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem criar PGMs.', 403);
    }

    $body = get_json_body();

    $nome_grupo = trim($body['nome_grupo'] ?? '');
    $lider_pgm  = trim($body['lider_pgm']  ?? '');
    $endereco   = trim($body['endereco']   ?? '');
    $dia_semana = trim($body['dia_semana'] ?? '');
    $horario    = trim($body['horario']    ?? '');

    if ($nome_grupo === '') {
        json_error('O campo "nome_grupo" é obrigatório.', 400);
    }
    if ($lider_pgm === '') {
        json_error('O campo "lider_pgm" é obrigatório.', 400);
    }
    if ($endereco === '') {
        json_error('O campo "endereco" é obrigatório.', 400);
    }
    if ($dia_semana === '') {
        json_error('O campo "dia_semana" é obrigatório.', 400);
    }
    if ($horario === '') {
        json_error('O campo "horario" é obrigatório.', 400);
    }
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horario)) {
        json_error('Formato de "horario" inválido. Use HH:MM.', 400);
    }

    $link_maps = $body['link_maps'] ?? null;
    $ativo     = isset($body['ativo']) ? (int)(bool) $body['ativo'] : 1;

    $new_id = db_insert(
        'INSERT INTO pgms (nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, NOW())',
        [$nome_grupo, $lider_pgm, $endereco, $link_maps, $dia_semana, $horario, $ativo]
    );

    json_ok(['success' => true, 'id' => $new_id], 201);
}

// ── PUT ───────────────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem editar PGMs.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM pgms WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('PGM não encontrado.', 404);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = ['nome_grupo', 'lider_pgm', 'endereco', 'link_maps', 'dia_semana', 'horario', 'ativo'];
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
    db_execute('UPDATE pgms SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem excluir PGMs.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM pgms WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('PGM não encontrado.', 404);
    }

    db_execute('DELETE FROM pgms WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
