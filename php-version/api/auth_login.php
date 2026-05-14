<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

$body = get_json_body();

$login = trim($body['login'] ?? '');
$senha = $body['senha'] ?? '';

if ($login === '' || $senha === '') {
    json_error('Login e senha são obrigatórios.', 400);
}

$ip = get_client_ip();

// Check rate limit before doing anything else
if (!check_login_rate_limit($ip, $login)) {
    json_error('Muitas tentativas de login. Tente novamente em ' . LOGIN_LOCKOUT_MINUTES . ' minuto(s).', 429);
}

// Fetch user
$user = db_row('SELECT * FROM users WHERE login = ?', [$login]);

if (!$user || !password_verify($senha, $user['senha_hash'])) {
    record_login_attempt($ip, $login, false);
    json_error('Login ou senha inválidos.', 401);
}

record_login_attempt($ip, $login, true);
login_user($user);

$_SESSION['show_notif_prompt'] = true;

json_ok([
    'success'        => true,
    'primeiro_acesso' => (bool) $user['primeiro_acesso'],
    'role'           => $user['role'],
]);
