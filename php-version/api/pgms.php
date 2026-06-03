<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }

    // GET por id — para painel admin (editar PGM)
    if ($id) {
        if (!is_admin($user['role'])) {
            json_error('Acesso negado.', 403);
        }
        $pgm = db_row('SELECT * FROM pgms WHERE id = ?', [$id]);
        if (!$pgm) json_error('PGM não encontrado.', 404);
        json_ok($pgm);
    }

    // GET ?mine=1 — retorna PGMs onde o usuário é líder
    if (isset($_GET['mine'])) {
        $pgms = db_query(
            'SELECT * FROM pgms WHERE lider_user_id = ? AND ativo = 1 ORDER BY nome_grupo',
            [$user['id']]
        );
        json_ok($pgms);
    }

    // GET todos os PGMs ativos (app público) — filtrado por unidade
    $uid  = isset($_GET['unidade_id']) ? (int)$_GET['unidade_id'] : get_current_unidade_id();
    $pgms = db_query(
        'SELECT * FROM pgms WHERE ativo = 1 AND unidade_id = ? ORDER BY dia_semana, horario',
        [$uid]
    );
    json_ok($pgms);
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) json_error('Não autenticado.', 401);
    if (!is_admin($user['role'])) json_error('Acesso negado. Somente administradores podem criar PGMs.', 403);

    $body = get_json_body();

    $nome_grupo = trim($body['nome_grupo'] ?? '');
    $lider_pgm  = trim($body['lider_pgm']  ?? '');
    $endereco   = trim($body['endereco']   ?? '');
    $dia_semana = trim($body['dia_semana'] ?? '');
    $horario    = trim($body['horario']    ?? '');

    if ($nome_grupo === '') json_error('O campo "nome_grupo" é obrigatório.', 400);
    if ($lider_pgm  === '') json_error('O campo "lider_pgm" é obrigatório.', 400);
    if ($endereco   === '') json_error('O campo "endereco" é obrigatório.', 400);
    if ($dia_semana === '') json_error('O campo "dia_semana" é obrigatório.', 400);
    if ($horario    === '') json_error('O campo "horario" é obrigatório.', 400);
    if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $horario)) {
        json_error('Formato de "horario" inválido. Use HH:MM.', 400);
    }

    $telefone_lider = isset($body['telefone_lider']) && $body['telefone_lider'] !== '' ? trim($body['telefone_lider']) : null;
    $link_maps    = $body['link_maps']    ?? null;
    $ativo        = isset($body['ativo']) ? (int)(bool) $body['ativo'] : 1;
    $lider_user_id = isset($body['lider_user_id']) && $body['lider_user_id'] !== '' && $body['lider_user_id'] !== null
        ? (int) $body['lider_user_id'] : null;

    // Valida usuário líder
    if ($lider_user_id) {
        $lu = db_row('SELECT id, role FROM users WHERE id = ?', [$lider_user_id]);
        if (!$lu) json_error('Usuário líder não encontrado.', 404);
    }

    $unidade_id = get_admin_unidade_id($user) ?? 1;

    // telefone_lider pode não existir ainda (migration pendente) — tenta com, faz fallback sem
    try {
        $new_id = db_insert(
            'INSERT INTO pgms (nome_grupo, lider_pgm, telefone_lider, endereco, link_maps, dia_semana, horario, ativo, lider_user_id, unidade_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$nome_grupo, $lider_pgm, $telefone_lider, $endereco, $link_maps, $dia_semana, $horario, $ativo, $lider_user_id, $unidade_id]
        );
    } catch (\Throwable $e) {
        $new_id = db_insert(
            'INSERT INTO pgms (nome_grupo, lider_pgm, endereco, link_maps, dia_semana, horario, ativo, lider_user_id, unidade_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
            [$nome_grupo, $lider_pgm, $endereco, $link_maps, $dia_semana, $horario, $ativo, $lider_user_id, $unidade_id]
        );
    }

    // Promove usuário para lider se ainda for membro
    if ($lider_user_id) {
        db_execute(
            "UPDATE users SET role = 'lider' WHERE id = ? AND role = 'membro'",
            [$lider_user_id]
        );
    }

    json_ok(['success' => true, 'id' => $new_id], 201);
}

// ── PUT ───────────────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = get_session_user();
    if (!$user) json_error('Não autenticado.', 401);

    if (!$id) json_error('Parâmetro "id" é obrigatório.', 400);

    $existing = db_row('SELECT id, lider_user_id FROM pgms WHERE id = ?', [$id]);
    if (!$existing) json_error('PGM não encontrado.', 404);

    // Lider só pode editar o próprio PGM
    if (!is_admin($user['role'])) {
        if ((int)$existing['lider_user_id'] !== $user['id']) {
            json_error('Acesso negado. Você não é o líder deste PGM.', 403);
        }
    }

    $body = get_json_body();
    if (empty($body)) json_error('Nenhum dado enviado para atualização.', 400);

    // Admin pode alterar todos os campos; lider só os campos do PGM (não lider_user_id, ativo)
    if (is_admin($user['role'])) {
        $allowed = ['nome_grupo', 'lider_pgm', 'telefone_lider', 'endereco', 'link_maps', 'dia_semana', 'horario', 'ativo', 'lider_user_id'];
    } else {
        $allowed = ['nome_grupo', 'lider_pgm', 'telefone_lider', 'endereco', 'link_maps', 'dia_semana', 'horario'];
    }

    $sets   = [];
    $params = [];
    $new_lider_user_id = null;

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) continue;
        $value = $body[$field];

        if ($field === 'horario' && $value !== null) {
            if (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $value)) {
                json_error('Formato de "horario" inválido. Use HH:MM.', 400);
            }
        }
        if ($field === 'ativo') {
            $value = (int)(bool) $value;
        }
        if ($field === 'lider_user_id') {
            $value = ($value !== '' && $value !== null) ? (int) $value : null;
            // Valida se o usuário existe
            if ($value !== null) {
                $lu = db_row('SELECT id FROM users WHERE id = ?', [$value]);
                if (!$lu) json_error('Usuário líder não encontrado.', 404);
            }
            $new_lider_user_id = $value;
        }

        $sets[]   = "`{$field}` = ?";
        $params[] = $value;
    }

    if (empty($sets)) json_error('Nenhum campo válido para atualizar.', 400);

    $params[] = $id;
    db_execute('UPDATE pgms SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    // Promove novo líder se for membro
    if ($new_lider_user_id !== null) {
        db_execute(
            "UPDATE users SET role = 'lider' WHERE id = ? AND role = 'membro'",
            [$new_lider_user_id]
        );
    }

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) json_error('Não autenticado.', 401);
    if (!is_admin($user['role'])) json_error('Acesso negado. Somente administradores podem excluir PGMs.', 403);
    if (!$id) json_error('Parâmetro "id" é obrigatório.', 400);

    $existing = db_row('SELECT id FROM pgms WHERE id = ?', [$id]);
    if (!$existing) json_error('PGM não encontrado.', 404);

    db_execute('DELETE FROM pgms WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
