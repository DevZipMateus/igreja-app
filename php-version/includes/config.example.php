<?php
// ── Configurações do banco de dados ──────────────────────────────────────────
define('DB_HOST',    '127.0.0.1');
define('DB_NAME',    'SEU_BANCO_AQUI');
define('DB_USER',    'SEU_USUARIO_AQUI');
define('DB_PASS',    'SUA_SENHA_AQUI');
define('DB_CHARSET', 'utf8mb4');

// ── Configurações da aplicação ────────────────────────────────────────────────
define('APP_NAME', 'Nome da Igreja');
define('BASE_URL', ''); // '' para raiz, '/pasta' para subpasta

// ── Segurança ─────────────────────────────────────────────────────────────────
define('SESSION_NAME',       'igreja_sess');
define('ENCRYPTION_KEY',     'CHAVE_ALEATORIA_LONGA_AQUI'); // mínimo 32 caracteres
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_MINUTES', 15);

// ── Upload de imagens ─────────────────────────────────────────────────────────
define('MAX_IMAGE_SIZE', 4 * 1024 * 1024); // 4 MB

// ── Web Push / VAPID ──────────────────────────────────────────────────────────
// Gere suas chaves VAPID em: https://web-push-codelab.glitch.me/
// ou execute: php generate_vapid.php
define('VAPID_PUBLIC_KEY',  'SUA_VAPID_PUBLIC_KEY_BASE64URL');
define('VAPID_PRIVATE_PEM', 'SUA_VAPID_PRIVATE_PEM_BASE64_ENCODED');
define('VAPID_SUBJECT',     'mailto:contato@ibcamobi.com.br');
