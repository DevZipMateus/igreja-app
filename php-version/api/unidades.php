<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ── GET — público (lista unidades ativas para seletor no app) ─────────────────
if ($method === 'GET') {
    $unidades = db_query('SELECT id, nome, whatsapp, endereco FROM unidades WHERE ativa = 1 ORDER BY id ASC');
    json_ok($unidades);
}

// Todas as operações de escrita exigem HztDavi
function require_superadmin(): array {
    $user = get_session_user();
    if (!$user) json_error('Não autenticado.', 401);
    if ($user['login'] !== 'HztDavi') json_error('Acesso restrito ao administrador master.', 403);
    return $user;
}

// ── POST — criar unidade ──────────────────────────────────────────────────────
if ($method === 'POST') {
    require_superadmin();
    $body = get_json_body();

    $nome = trim($body['nome'] ?? '');
    if ($nome === '') json_error('O campo "nome" é obrigatório.', 400);

    $new_id = db_insert(
        'INSERT INTO unidades (nome, whatsapp, endereco, ativa) VALUES (?, ?, ?, 1)',
        [$nome, $body['whatsapp'] ?? null, $body['endereco'] ?? null]
    );
    json_ok(['success' => true, 'id' => $new_id], 201);
}

// ── PUT — editar unidade ──────────────────────────────────────────────────────
if ($method === 'PUT') {
    require_superadmin();
    if (!$id) json_error('ID obrigatório.', 400);

    $existing = db_row('SELECT id FROM unidades WHERE id = ?', [$id]);
    if (!$existing) json_error('Unidade não encontrada.', 404);

    $body = get_json_body();
    $allowed = ['nome', 'whatsapp', 'endereco', 'ativa'];
    $sets = []; $params = [];

    foreach ($allowed as $f) {
        if (!array_key_exists($f, $body)) continue;
        $sets[]   = "`{$f}` = ?";
        $params[] = $f === 'ativa' ? (int)(bool)$body[$f] : $body[$f];
    }
    if (empty($sets)) json_error('Nenhum campo válido.', 400);

    $params[] = $id;
    db_execute('UPDATE unidades SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
    json_ok(['success' => true]);
}

// ── DELETE — excluir unidade (nunca id=1) ────────────────────────────────────
if ($method === 'DELETE') {
    require_superadmin();
    if (!$id) json_error('ID obrigatório.', 400);
    if ($id === 1) json_error('A unidade principal não pode ser excluída.', 403);

    $existing = db_row('SELECT id FROM unidades WHERE id = ?', [$id]);
    if (!$existing) json_error('Unidade não encontrada.', 404);

    // Reatribui conteúdo órfão para a sede (unidade 1)
    foreach (['users', 'ministerios', 'banners', 'pgms', 'pagina_sobre'] as $t) {
        db_execute("UPDATE `{$t}` SET unidade_id = 1 WHERE unidade_id = ?", [$id]);
    }
    db_execute('DELETE FROM unidades WHERE id = ?', [$id]);
    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
