<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$user   = api_require_membro();
$uid    = get_current_unidade_id();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
// ministerio_id=0 → geral; ministerio_id=X → pedidos do ministério X
$mid    = isset($_GET['ministerio_id']) ? (int)$_GET['ministerio_id'] : 0;

// GET — lista pedidos ativos (geral ou por ministério)
if ($method === 'GET') {
    if ($mid > 0) {
        $pedidos = db_query(
            'SELECT p.id, p.user_id, p.texto, p.created_at, p.expira_at,
                    u.nome_completo AS autor_nome, u.foto_url AS autor_foto,
                    (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id) AS orando_count,
                    (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id AND user_id = ?) AS eu_orando
               FROM pedidos_oracao p
               INNER JOIN users u ON u.id = p.user_id
              WHERE p.unidade_id = ? AND p.ministerio_id = ? AND p.expira_at > NOW()
              ORDER BY p.created_at DESC',
            [$user['id'], $uid, $mid]
        );
    } else {
        $pedidos = db_query(
            'SELECT p.id, p.user_id, p.texto, p.created_at, p.expira_at,
                    u.nome_completo AS autor_nome, u.foto_url AS autor_foto,
                    (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id) AS orando_count,
                    (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id AND user_id = ?) AS eu_orando
               FROM pedidos_oracao p
               INNER JOIN users u ON u.id = p.user_id
              WHERE p.unidade_id = ? AND p.ministerio_id IS NULL AND p.expira_at > NOW()
              ORDER BY p.created_at DESC',
            [$user['id'], $uid]
        );
    }
    foreach ($pedidos as &$p) {
        $p['orando_count'] = (int)$p['orando_count'];
        $p['eu_orando']    = (bool)(int)$p['eu_orando'];
    }
    json_ok($pedidos);
}

// POST — criar pedido (geral ou vinculado a ministério)
if ($method === 'POST') {
    $body  = get_json_body();
    $texto = trim($body['texto'] ?? '');
    if ($texto === '')           json_error('O texto é obrigatório.', 400);
    if (mb_strlen($texto) > 1000) json_error('Máximo 1000 caracteres.', 400);

    $ministerio_id = isset($body['ministerio_id']) && $body['ministerio_id'] > 0
        ? (int)$body['ministerio_id'] : null;
    $expira = date('Y-m-d H:i:s', strtotime('+14 days'));
    $new_id = db_insert(
        'INSERT INTO pedidos_oracao (user_id, unidade_id, ministerio_id, texto, expira_at) VALUES (?, ?, ?, ?, ?)',
        [$user['id'], $uid, $ministerio_id, $texto, $expira]
    );
    json_ok(['success' => true, 'id' => $new_id], 201);
}

// PUT — toggle orando
if ($method === 'PUT') {
    if (!$id) json_error('ID obrigatório.', 400);
    $pedido = db_row('SELECT id FROM pedidos_oracao WHERE id = ? AND expira_at > NOW()', [$id]);
    if (!$pedido) json_error('Pedido não encontrado.', 404);

    $ja = db_row('SELECT pedido_id FROM pedidos_orando WHERE pedido_id = ? AND user_id = ?', [$id, $user['id']]);
    if ($ja) {
        db_execute('DELETE FROM pedidos_orando WHERE pedido_id = ? AND user_id = ?', [$id, $user['id']]);
        $orando = false;
    } else {
        db_execute('INSERT INTO pedidos_orando (pedido_id, user_id) VALUES (?, ?)', [$id, $user['id']]);
        $orando = true;
    }
    $count = (int)(db_row('SELECT COUNT(*) AS c FROM pedidos_orando WHERE pedido_id = ?', [$id])['c'] ?? 0);
    json_ok(['orando' => $orando, 'count' => $count]);
}

// PATCH — editar texto (autor ou admin)
if ($method === 'PATCH') {
    if (!$id) json_error('ID obrigatório.', 400);
    $pedido = db_row('SELECT id, user_id FROM pedidos_oracao WHERE id = ?', [$id]);
    if (!$pedido) json_error('Pedido não encontrado.', 404);
    if ((int)$pedido['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin_master') json_error('Acesso negado.', 403);
    $body  = get_json_body();
    $texto = trim($body['texto'] ?? '');
    if ($texto === '')             json_error('O texto é obrigatório.', 400);
    if (mb_strlen($texto) > 1000) json_error('Máximo 1000 caracteres.', 400);
    db_execute('UPDATE pedidos_oracao SET texto = ? WHERE id = ?', [$texto, $id]);
    json_ok(['success' => true]);
}

// DELETE — autor ou admin
if ($method === 'DELETE') {
    if (!$id) json_error('ID obrigatório.', 400);
    $pedido = db_row('SELECT id, user_id FROM pedidos_oracao WHERE id = ?', [$id]);
    if (!$pedido) json_error('Pedido não encontrado.', 404);
    if ((int)$pedido['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin_master') json_error('Acesso negado.', 403);
    db_execute('DELETE FROM pedidos_orando WHERE pedido_id = ?', [$id]);
    db_execute('DELETE FROM pedidos_oracao WHERE id = ?', [$id]);
    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
