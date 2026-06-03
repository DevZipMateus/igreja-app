<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = api_require_admin();

$method = $_SERVER['REQUEST_METHOD'];
$id     = isset($_GET['id']) ? (int) $_GET['id'] : null;

// ---------------------------------------------------------------------------
// GET — list all or single user
// ---------------------------------------------------------------------------
if ($method === 'GET') {
    $fields = 'id, nome_completo, login, role, telefone, primeiro_acesso, foto_url, created_at, senha_visivel, unidade_id';

    if ($id !== null) {
        $row = db_row("SELECT $fields FROM users WHERE id = ?", [$id]);
        if (!$row) {
            json_error('Usuário não encontrado.', 404);
        }
        $row['senha_plain'] = decrypt_password($row['senha_visivel'] ?? '');
        unset($row['senha_visivel']);
        json_ok($row);
    }

    $users = db_query("SELECT $fields FROM users ORDER BY nome_completo ASC");
    json_ok($users);
}

// ---------------------------------------------------------------------------
// POST — create user
// ---------------------------------------------------------------------------
if ($method === 'POST') {
    $body = get_json_body();

    $nome_completo = trim($body['nome_completo'] ?? '');
    $login         = trim($body['login']         ?? '');
    $telefone      = trim($body['telefone']      ?? '');
    $role          = trim($body['role']          ?? '');
    $senha         = $body['senha'] ?? 'Igreja2026';
    $unidade_id    = isset($body['unidade_id']) ? (int)$body['unidade_id'] : 1;

    if ($nome_completo === '') {
        json_error('O nome completo é obrigatório.', 400);
    }
    if ($login === '') {
        json_error('O login é obrigatório.', 400);
    }
    if ($role === '') {
        json_error('O perfil (role) é obrigatório.', 400);
    }

    // Check for duplicate login
    $count = db_row('SELECT COUNT(*) AS total FROM users WHERE login = ?', [$login]);
    if ((int) $count['total'] > 0) {
        json_error('Este login já está em uso.', 409);
    }

    if ($senha === '') $senha = 'Igreja2026';
    $senha_hash    = password_hash($senha, PASSWORD_BCRYPT, ['cost' => 10]);
    $senha_visivel = encrypt_password($senha);

    $new_id = db_insert(
        'INSERT INTO users (nome_completo, login, telefone, role, senha_hash, senha_visivel, primeiro_acesso, unidade_id) VALUES (?, ?, ?, ?, ?, ?, 1, ?)',
        [$nome_completo, $login, $telefone ?: null, $role, $senha_hash, $senha_visivel, $unidade_id]
    );

    json_ok(['success' => true, 'id' => $new_id], 201);
}

// ---------------------------------------------------------------------------
// PUT — update user
// ---------------------------------------------------------------------------
if ($method === 'PUT') {
    if ($id === null) {
        json_error('ID do usuário é obrigatório.', 400);
    }

    $body = get_json_body();

    $allowed = ['nome_completo', 'login', 'telefone', 'role', 'foto_url', 'unidade_id', 'data_aniversario'];
    $sets    = [];
    $params  = [];

    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $sets[]   = "$field = ?";
            $params[] = $body[$field] === '' ? null : $body[$field];
        }
    }

    if (empty($sets)) {
        json_error('Nenhum campo para atualizar foi fornecido.', 400);
    }

    // If changing login, ensure it is not already taken by another user
    if (isset($body['login'])) {
        $conflict = db_row(
            'SELECT COUNT(*) AS total FROM users WHERE login = ? AND id != ?',
            [$body['login'], $id]
        );
        if ((int) $conflict['total'] > 0) {
            json_error('Este login já está em uso por outro usuário.', 409);
        }
    }

    $params[] = $id;
    db_execute('UPDATE users SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);

    json_ok(['success' => true]);
}

// ---------------------------------------------------------------------------
// DELETE — delete user
// ---------------------------------------------------------------------------
if ($method === 'DELETE') {
    if ($id === null) {
        json_error('ID do usuário é obrigatório.', 400);
    }

    $user = db_row('SELECT id, login FROM users WHERE id = ?', [$id]);
    if (!$user) {
        json_error('Usuário não encontrado.', 404);
    }

    // Superadmin protegido — nunca pode ser excluído
    if ($user['login'] === 'HztDavi') {
        json_error('Este usuário não pode ser excluído.', 403);
    }

    db_execute('DELETE FROM users WHERE id = ?', [$id]);

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
