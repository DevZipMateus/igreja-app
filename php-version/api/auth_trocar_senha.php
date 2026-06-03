<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

$session_user = api_require_membro();
$body         = get_json_body();

$senha_atual = $body['senha_atual'] ?? '';
$nova_senha  = $body['nova_senha']  ?? '';

if ($senha_atual === '' || $nova_senha === '') {
    json_error('Senha atual e nova senha são obrigatórias.', 400);
}

if (mb_strlen($nova_senha) < 6) {
    json_error('A nova senha deve ter pelo menos 6 caracteres.', 400);
}

// Fetch current user from DB to verify password
$user = db_row('SELECT * FROM users WHERE id = ?', [$session_user['id']]);

if (!$user) {
    json_error('Usuário não encontrado.', 404);
}

if (!password_verify($senha_atual, $user['senha_hash'])) {
    json_error('Senha atual incorreta.', 401);
}

$novo_hash     = password_hash($nova_senha, PASSWORD_BCRYPT, ['cost' => 10]);
$senha_visivel = encrypt_password($nova_senha);

db_execute(
    'UPDATE users SET senha_hash = ?, senha_visivel = ?, primeiro_acesso = 0 WHERE id = ?',
    [$novo_hash, $senha_visivel, $session_user['id']]
);

$_SESSION['user']['primeiro_acesso'] = false;

json_ok(['success' => true]);
