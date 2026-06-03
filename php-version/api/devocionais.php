<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$user   = api_require_membro();
$uid    = get_current_unidade_id();
$id     = isset($_GET['id']) ? (int)$_GET['id'] : null;
$mid    = isset($_GET['ministerio_id']) ? (int)$_GET['ministerio_id'] : 0;

// Download como .txt
if ($method === 'GET' && $id && isset($_GET['download'])) {
    $dev = db_row(
        'SELECT d.titulo, d.conteudo, d.created_at, u.nome_completo AS autor
           FROM devocionais d
           INNER JOIN users u ON u.id = d.user_id
          WHERE d.id = ? AND d.unidade_id = ? AND d.expira_at > NOW()',
        [$id, $uid]
    );
    if (!$dev) { http_response_code(404); echo 'Não encontrado.'; exit; }
    $fname = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $dev['titulo']) . '.txt';
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    echo $dev['titulo'] . "\n";
    echo str_repeat('=', mb_strlen($dev['titulo'])) . "\n\n";
    echo 'Autor: ' . $dev['autor'] . "\n";
    echo 'Data:  ' . date('d/m/Y', strtotime($dev['created_at'])) . "\n\n";
    echo str_repeat('-', 40) . "\n\n";
    echo $dev['conteudo'];
    exit;
}

// GET — lista ou único
if ($method === 'GET') {
    $fields = 'd.id, d.titulo, d.conteudo, d.created_at, d.expira_at, d.ministerio_id, u.nome_completo AS autor_nome';

    if ($id) {
        $dev = db_row("SELECT {$fields} FROM devocionais d INNER JOIN users u ON u.id = d.user_id
                        WHERE d.id = ? AND d.unidade_id = ? AND d.expira_at > NOW()", [$id, $uid]);
        if (!$dev) json_error('Não encontrado.', 404);
        json_ok($dev);
    }

    if ($mid > 0) {
        $rows = db_query("SELECT {$fields} FROM devocionais d INNER JOIN users u ON u.id = d.user_id
                           WHERE d.unidade_id = ? AND d.ministerio_id = ? AND d.expira_at > NOW()
                           ORDER BY d.created_at DESC", [$uid, $mid]);
    } else {
        $rows = db_query("SELECT {$fields} FROM devocionais d INNER JOIN users u ON u.id = d.user_id
                           WHERE d.unidade_id = ? AND d.ministerio_id IS NULL AND d.expira_at > NOW()
                           ORDER BY d.created_at DESC", [$uid]);
    }
    json_ok($rows);
}

// POST — criar
if ($method === 'POST') {
    if (!in_array($user['role'], ['admin_master', 'lider'])) json_error('Acesso negado.', 403);
    $body     = get_json_body();
    $titulo   = trim($body['titulo']   ?? '');
    $conteudo = trim($body['conteudo'] ?? '');
    if ($titulo === '')   json_error('O título é obrigatório.', 400);
    if ($conteudo === '') json_error('O conteúdo é obrigatório.', 400);
    if (mb_strlen($titulo) > 255) json_error('Título muito longo (máx. 255).', 400);

    $ministerio_id = isset($body['ministerio_id']) && $body['ministerio_id'] > 0
        ? (int)$body['ministerio_id'] : null;

    if ($user['role'] === 'lider' && $ministerio_id === null) {
        json_error('Líderes devem vincular o devocional a um ministério.', 400);
    }

    $expira = date('Y-m-d H:i:s', strtotime('+30 days'));
    $new_id = db_insert(
        'INSERT INTO devocionais (user_id, unidade_id, ministerio_id, titulo, conteudo, expira_at) VALUES (?, ?, ?, ?, ?, ?)',
        [$user['id'], $uid, $ministerio_id, $titulo, $conteudo, $expira]
    );
    json_ok(['success' => true, 'id' => $new_id], 201);
}

// DELETE — admin
if ($method === 'DELETE') {
    if ($user['role'] !== 'admin_master') json_error('Acesso negado.', 403);
    if (!$id) json_error('ID obrigatório.', 400);
    db_execute('DELETE FROM devocionais WHERE id = ? AND unidade_id = ?', [$id, $uid]);
    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
