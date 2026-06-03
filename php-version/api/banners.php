<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Single by ID
    if ($id) {
        $banner = db_row('SELECT * FROM banners WHERE id = ?', [$id]);
        if (!$banner) {
            json_error('Banner não encontrado.', 404);
        }
        json_ok($banner);
    }

    // List active banners filtered by unit
    $uid = isset($_GET['unidade_id']) ? (int)$_GET['unidade_id'] : get_current_unidade_id();
    json_ok(db_query(
        'SELECT * FROM banners WHERE ativo = 1 AND unidade_id = ? ORDER BY ordem ASC, created_at DESC',
        [$uid]
    ));
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem criar banners.', 403);
    }

    $body = get_json_body();

    $titulo     = trim($body['titulo']     ?? '');
    $imagem_url = trim($body['imagem_url'] ?? '');

    if ($titulo === '') {
        json_error('O campo "titulo" é obrigatório.', 400);
    }
    if ($imagem_url === '') {
        json_error('O campo "imagem_url" é obrigatório.', 400);
    }
    if (!validate_image_base64($imagem_url)) {
        json_error('Imagem inválida ou muito grande (máx 4 MB).', 400);
    }

    $descricao       = $body['descricao']       ?? null;
    $link_url        = $body['link_url']        ?? null;
    $ordem           = isset($body['ordem'])    ? (int) $body['ordem'] : 0;
    $ativo           = isset($body['ativo'])    ? (int)(bool) $body['ativo'] : 1;
    $data_evento     = $body['data_evento']     ?? null;
    $local_evento    = $body['local_evento']    ?? null;
    $valor           = isset($body['valor'])    ? (float) $body['valor'] : null;
    $vestimenta      = $body['vestimenta']      ?? null;
    $o_que_levar     = $body['o_que_levar']     ?? null;
    $link_inscricao  = $body['link_inscricao']  ?? null;
    $data_inscricao  = $body['data_inscricao']  ?? null;

    if ($data_evento !== null && !strtotime($data_evento)) {
        json_error('Formato de "data_evento" inválido.', 400);
    }
    if ($data_inscricao !== null && !strtotime($data_inscricao)) {
        json_error('Formato de "data_inscricao" inválido.', 400);
    }

    $unidade_id = get_admin_unidade_id($user) ?? 1;

    $new_id = db_insert(
        'INSERT INTO banners
            (titulo, descricao, imagem_url, link_url, ordem, ativo,
             data_evento, local_evento, valor, vestimenta, o_que_levar, link_inscricao, data_inscricao, unidade_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
        [$titulo, $descricao, $imagem_url, $link_url, $ordem, $ativo,
         $data_evento, $local_evento, $valor, $vestimenta, $o_que_levar, $link_inscricao, $data_inscricao, $unidade_id]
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
        json_error('Acesso negado. Somente administradores podem editar banners.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM banners WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Banner não encontrado.', 404);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = [
        'titulo', 'descricao', 'imagem_url', 'link_url', 'ordem', 'ativo',
        'data_evento', 'local_evento', 'valor', 'vestimenta', 'o_que_levar', 'link_inscricao', 'data_inscricao'
    ];
    $sets   = [];
    $params = [];

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        $value = $body[$field];
        if ($field === 'imagem_url' && $value !== null && $value !== '') {
            if (!validate_image_base64($value)) {
                json_error('Imagem inválida ou muito grande (máx 4 MB).', 400);
            }
        }
        if ($field === 'data_evento' && $value !== null && !strtotime($value)) {
            json_error('Formato de "data_evento" inválido.', 400);
        }
        if ($field === 'data_inscricao' && $value !== null && !strtotime($value)) {
            json_error('Formato de "data_inscricao" inválido.', 400);
        }
        if ($field === 'ativo') {
            $value = (int)(bool) $value;
        }
        if ($field === 'ordem') {
            $value = (int) $value;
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
    db_execute('UPDATE banners SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem excluir banners.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM banners WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Banner não encontrado.', 404);
    }

    db_execute('DELETE FROM banners WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
