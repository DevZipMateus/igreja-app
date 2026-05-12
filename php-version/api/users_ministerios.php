<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

api_require_admin();

$method = $_SERVER['REQUEST_METHOD'];

// ---------------------------------------------------------------------------
// GET — list ministérios of a user
// ---------------------------------------------------------------------------
if ($method === 'GET') {
    $user_id = isset($_GET['user_id']) ? (int) $_GET['user_id'] : null;

    if ($user_id === null) {
        json_error('O parâmetro user_id é obrigatório.', 400);
    }

    $ministerios = db_query(
        'SELECT m.id, m.nome
           FROM ministerios m
           JOIN lideres_ministerios lm ON m.id = lm.ministerio_id
          WHERE lm.user_id = ?
          ORDER BY m.nome ASC',
        [$user_id]
    );

    json_ok($ministerios);
}

// ---------------------------------------------------------------------------
// POST — associate user with ministério
// ---------------------------------------------------------------------------
if ($method === 'POST') {
    $body = get_json_body();

    $user_id       = isset($body['user_id'])       ? (int) $body['user_id']       : null;
    $ministerio_id = isset($body['ministerio_id']) ? (int) $body['ministerio_id'] : null;

    if ($user_id === null || $ministerio_id === null) {
        json_error('Os campos user_id e ministerio_id são obrigatórios.', 400);
    }

    // INSERT IGNORE silently skips duplicate entries
    db_execute(
        'INSERT IGNORE INTO lideres_ministerios (user_id, ministerio_id) VALUES (?, ?)',
        [$user_id, $ministerio_id]
    );

    json_ok(['success' => true], 201);
}

// ---------------------------------------------------------------------------
// DELETE — remove user from ministério
// ---------------------------------------------------------------------------
if ($method === 'DELETE') {
    $user_id       = isset($_GET['user_id'])       ? (int) $_GET['user_id']       : null;
    $ministerio_id = isset($_GET['ministerio_id']) ? (int) $_GET['ministerio_id'] : null;

    if ($user_id === null || $ministerio_id === null) {
        json_error('Os parâmetros user_id e ministerio_id são obrigatórios.', 400);
    }

    db_execute(
        'DELETE FROM lideres_ministerios WHERE user_id = ? AND ministerio_id = ?',
        [$user_id, $ministerio_id]
    );

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
