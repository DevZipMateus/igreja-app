<?php
require_once __DIR__ . '/db.php';

function json_ok(mixed $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $status = 400): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

function get_json_body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

function get_client_ip(): string {
    return $_SERVER['HTTP_X_FORWARDED_FOR']
        ?? $_SERVER['HTTP_CLIENT_IP']
        ?? $_SERVER['REMOTE_ADDR']
        ?? '0.0.0.0';
}

function get_tema(): array {
    $tema = db_row('SELECT * FROM tema_visual WHERE id = 1');
    if (!$tema) {
        return [
            'bg'                 => '#F8FAFC',
            'header'             => '#FFFFFF',
            'header_text'        => '#1E3A8A',
            'primary_color'      => '#1D4ED8',
            'primary_text'       => '#FFFFFF',
            'card'               => '#FFFFFF',
            'border_color'       => '#E2E8F0',
            'accent'             => '#F59E0B',
            'text_color'         => '#1E293B',
            'text_muted'         => '#64748B',
            'logo_url'           => null,
            'nome_igreja'        => APP_NAME,
            'exibir_nome'        => true,
            'login_bg_url'       => null,
            'login_bg_color'     => '#1E3A8A',
            'section_bg_color'   => null,
            'section_bg_url'     => null,
            'section_text_color' => '#FFFFFF',
        ];
    }
    return $tema;
}

function tema_css_vars(array $tema): string {
    $login_bg = $tema['login_bg_url'] ? "url('" . addslashes($tema['login_bg_url']) . "')" : 'none';
    $section_bg = $tema['section_bg_url'] ? "url('" . addslashes($tema['section_bg_url']) . "')" : 'none';
    return "
        --app-bg: {$tema['bg']};
        --app-header: {$tema['header']};
        --app-header-text: {$tema['header_text']};
        --app-primary: {$tema['primary_color']};
        --app-primary-text: {$tema['primary_text']};
        --app-card: {$tema['card']};
        --app-border: {$tema['border_color']};
        --app-accent: {$tema['accent']};
        --app-text: {$tema['text_color']};
        --app-muted: {$tema['text_muted']};
        --app-login-bg: {$login_bg};
        --app-login-bg-color: {$tema['login_bg_color']};
        --app-section-bg: {$section_bg};
        --app-section-bg-color: " . ($tema['section_bg_color'] ?? 'transparent') . ";
        --app-section-text: {$tema['section_text_color']};
    ";
}

function h(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function format_date_br(?string $date): string {
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('d/m/Y \à\s H:i', $ts) : '';
}

function format_date_only(?string $date): string {
    if (!$date) return '';
    $ts = strtotime($date);
    return $ts ? date('d/m/Y', $ts) : '';
}

function dias_semana(): array {
    return ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
}

function validate_image_base64(string $data): bool {
    if (!preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/i', $data)) {
        return false;
    }
    $base64 = preg_replace('/^data:image\/[a-z]+;base64,/i', '', $data);
    return strlen(base64_decode($base64, true)) <= MAX_IMAGE_SIZE;
}

function encrypt_password(string $plain): string {
    if ($plain === '') return '';
    $key    = substr(hash('sha256', ENCRYPTION_KEY, true), 0, 32);
    $iv     = random_bytes(12);
    $tag    = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $cipher);
}

function decrypt_password(string $encrypted): string {
    if ($encrypted === '') return '';
    try {
        $key  = substr(hash('sha256', ENCRYPTION_KEY, true), 0, 32);
        $data = base64_decode($encrypted, true);
        if (!$data || strlen($data) < 28) return '';
        $result = openssl_decrypt(substr($data, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16));
        return $result ?: '';
    } catch (\Throwable) {
        return '';
    }
}

function favicon_tag(array $tema): string {
    if (!empty($tema['logo_url'])) {
        return '<link rel="icon" href="' . h($tema['logo_url']) . '">';
    }
    return '';
}

function pwa_meta_tags(array $tema): string {
    $primary = h($tema['primary_color'] ?? '#166534');
    $nome    = h($tema['nome_igreja']   ?? 'Igreja');
    return implode("\n    ", [
        '<link rel="manifest" href="/manifest.php">',
        '<meta name="theme-color" content="' . $primary . '">',
        '<meta name="mobile-web-app-capable" content="yes">',
        '<meta name="apple-mobile-web-app-capable" content="yes">',
        '<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">',
        '<meta name="apple-mobile-web-app-title" content="' . $nome . '">',
        '<link rel="apple-touch-icon" href="/api/pwa-icon.php?size=192">',
        '<script>if("serviceWorker"in navigator)navigator.serviceWorker.register("/sw.js");</script>',
    ]);
}

function get_current_unidade_id(): int {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
    // Seleção explícita (seletor de unidade) tem prioridade
    if (isset($_SESSION['unidade_id'])) {
        return (int) $_SESSION['unidade_id'];
    }
    // Fallback: unidade atribuída ao usuário logado
    $user = $_SESSION['user'] ?? null;
    if ($user && isset($user['unidade_id'])) {
        return (int) $user['unidade_id'];
    }
    return 1;
}

function is_master_admin(array $user): bool {
    if ($user['login'] === 'HztDavi') return true;
    if ($user['role'] !== 'admin_master') return false;
    $row = db_row('SELECT unidade_id FROM users WHERE id = ?', [$user['id']]);
    return (int)($row['unidade_id'] ?? 1) === 1; // admin da sede vê tudo
}

function get_admin_unidade_id(array $user): ?int {
    if (is_master_admin($user)) {
        // Master admins (HztDavi + admin da sede) respeitam o filtro de sessão
        if (session_status() === PHP_SESSION_NONE) { session_name(SESSION_NAME); session_start(); }
        $filter = (int)($_SESSION['admin_unidade_filter'] ?? 0);
        return $filter > 0 ? $filter : null; // null = ver todas
    }
    $row = db_row('SELECT unidade_id FROM users WHERE id = ?', [$user['id']]);
    return (int) ($row['unidade_id'] ?? 1);
}

function slugify(string $text): string {
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}
