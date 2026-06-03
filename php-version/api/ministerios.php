<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id'])   ? (int) $_GET['id']   : null;
$slug   = isset($_GET['slug']) ? trim($_GET['slug'])  : null;

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {

    // Single by ID
    if ($id) {
        $ministerio = db_row('SELECT * FROM ministerios WHERE id = ?', [$id]);
        if (!$ministerio) {
            json_error('Ministério não encontrado.', 404);
        }
        $ministerio['horarios'] = db_query(
            'SELECT * FROM horarios_ministerios WHERE ministerio_id = ? AND ativo = 1 ORDER BY dia_semana, horario',
            [$id]
        );
        json_ok($ministerio);
    }

    // Single by slug
    if ($slug !== null) {
        $ministerio = db_row('SELECT * FROM ministerios WHERE slug = ?', [$slug]);
        if (!$ministerio) {
            json_error('Ministério não encontrado.', 404);
        }
        $ministerio['horarios'] = db_query(
            'SELECT * FROM horarios_ministerios WHERE ministerio_id = ? AND ativo = 1 ORDER BY dia_semana, horario',
            [(int) $ministerio['id']]
        );
        json_ok($ministerio);
    }

    // List active filtered by unit
    $uid = isset($_GET['unidade_id']) ? (int)$_GET['unidade_id'] : get_current_unidade_id();
    $ministerios = db_query(
        'SELECT * FROM ministerios WHERE ativo = 1 AND unidade_id = ? ORDER BY nome ASC',
        [$uid]
    );
    json_ok($ministerios);
}

// ── POST ──────────────────────────────────────────────────────────────────────
if ($method === 'POST') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem criar ministérios.', 403);
    }

    $body = get_json_body();

    $nome = trim($body['nome'] ?? '');
    if ($nome === '') {
        json_error('O campo "nome" é obrigatório.', 400);
    }

    $descricao    = $body['descricao']    ?? null;
    $imagem_capa  = $body['imagem_capa']  ?? null;
    $slug_input   = isset($body['slug']) ? trim($body['slug']) : null;
    $ativo        = isset($body['ativo']) ? (int)(bool) $body['ativo'] : 1;

    // Validate image if provided
    if ($imagem_capa !== null && $imagem_capa !== '') {
        if (!validate_image_base64($imagem_capa)) {
            json_error('Imagem inválida ou muito grande (máx 4 MB).', 400);
        }
    }

    // Auto-generate slug
    $slug_final = ($slug_input !== '' && $slug_input !== null) ? slugify($slug_input) : slugify($nome);

    // Ensure slug uniqueness
    $existing = db_row('SELECT id FROM ministerios WHERE slug = ?', [$slug_final]);
    if ($existing) {
        $slug_final = $slug_final . '-' . time();
    }

    $unidade_id = get_admin_unidade_id($user) ?? 1;

    $new_id = db_insert(
        'INSERT INTO ministerios (nome, descricao, imagem_capa, slug, ativo, unidade_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())',
        [$nome, $descricao, $imagem_capa, $slug_final, $ativo, $unidade_id]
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
        json_error('Acesso negado. Somente líderes ou administradores podem editar ministérios.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM ministerios WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Ministério não encontrado.', 404);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = ['nome', 'descricao', 'imagem_capa', 'slug', 'ativo', 'contatos_json'];
    $sets    = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        if ($field === 'imagem_capa' && $body[$field] !== null && $body[$field] !== '') {
            if (!validate_image_base64($body[$field])) {
                json_error('Imagem inválida ou muito grande (máx 4 MB).', 400);
            }
        }
        if ($field === 'slug') {
            $body[$field] = slugify($body[$field]);
        }
        if ($field === 'ativo') {
            $body[$field] = (int)(bool) $body[$field];
        }
        $sets[]   = "`{$field}` = ?";
        $params[] = $body[$field];
    }

    if (empty($sets)) {
        json_error('Nenhum campo válido para atualizar.', 400);
    }

    $params[] = $id;
    db_execute('UPDATE ministerios SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ── DELETE ────────────────────────────────────────────────────────────────────
if ($method === 'DELETE') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem excluir ministérios.', 403);
    }

    if (!$id) {
        json_error('Parâmetro "id" é obrigatório.', 400);
    }

    $existing = db_row('SELECT id FROM ministerios WHERE id = ?', [$id]);
    if (!$existing) {
        json_error('Ministério não encontrado.', 404);
    }

    db_execute('DELETE FROM ministerios WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
