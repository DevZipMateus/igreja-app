<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function get_session_user(): ?array {
    start_session();
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void {
    start_session();
    session_regenerate_id(true);
    $uid = (int) ($user['unidade_id'] ?? 1);
    $_SESSION['user'] = [
        'id'              => (int) $user['id'],
        'nome'            => $user['nome_completo'],
        'login'           => $user['login'],
        'role'            => $user['role'],
        'primeiro_acesso' => (bool) $user['primeiro_acesso'],
        'foto_url'        => $user['foto_url'] ?? null,
        'unidade_id'      => $uid,
    ];
    // Inicializa seleção pública com a unidade do usuário
    $_SESSION['unidade_id'] = $uid;
}

function logout_user(): void {
    start_session();
    $_SESSION = [];
    session_destroy();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
}

function require_auth(string $redirect = '/login.php'): array {
    $user = get_session_user();
    if (!$user) {
        header('Location: ' . BASE_URL . $redirect);
        exit;
    }
    return $user;
}

function require_admin(): array {
    $user = require_auth();
    if ($user['role'] !== 'admin_master') {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    return $user;
}

function require_lider(): array {
    $user = require_auth();
    if (!in_array($user['role'], ['lider', 'admin_master'])) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
    return $user;
}

function require_membro(): array {
    return require_auth();
}

function is_admin(?string $role): bool {
    return $role === 'admin_master';
}

function is_lider(?string $role): bool {
    return in_array($role, ['lider', 'admin_master']);
}

function is_membro(?string $role): bool {
    return in_array($role, ['membro', 'lider', 'admin_master']);
}

// ── CSRF ──────────────────────────────────────────────────────────────────────
function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token()) . '">';
}

function csrf_validate(): bool {
    start_session();
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

// ── Versões API (retornam JSON em vez de redirecionar) ────────────────────────
function api_json_error(string $message, int $status): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function api_require_admin(): array {
    start_session();
    $user = $_SESSION['user'] ?? null;
    if (!$user) api_json_error('Não autenticado.', 401);
    if ($user['role'] !== 'admin_master') api_json_error('Acesso negado.', 403);
    return $user;
}

function api_require_lider(): array {
    start_session();
    $user = $_SESSION['user'] ?? null;
    if (!$user) api_json_error('Não autenticado.', 401);
    if (!in_array($user['role'], ['lider', 'admin_master'])) api_json_error('Acesso negado.', 403);
    return $user;
}

function api_require_membro(): array {
    start_session();
    $user = $_SESSION['user'] ?? null;
    if (!$user) api_json_error('Não autenticado.', 401);
    return $user;
}

// ── Rate limiting de login ────────────────────────────────────────────────────
function check_login_rate_limit(string $ip, string $login): bool {
    $since = date('Y-m-d H:i:s', strtotime('-' . LOGIN_LOCKOUT_MINUTES . ' minutes'));
    $count = db_row(
        'SELECT COUNT(*) as c FROM login_attempts WHERE (ip = ? OR login = ?) AND sucesso = 0 AND created_at > ?',
        [$ip, $login, $since]
    );
    return (int) ($count['c'] ?? 0) < MAX_LOGIN_ATTEMPTS;
}

function record_login_attempt(string $ip, string $login, bool $sucesso): void {
    db_execute(
        'INSERT INTO login_attempts (ip, login, sucesso, created_at) VALUES (?, ?, ?, NOW())',
        [$ip, $login, $sucesso ? 1 : 0]
    );
}
