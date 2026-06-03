<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$session_user = api_require_membro();
$method       = $_SERVER['REQUEST_METHOD'];

// POST — salvar nova foto
if ($method === 'POST') {
    $body = get_json_body();
    $foto = trim($body['foto'] ?? '');

    if ($foto === '') {
        json_error('Nenhuma foto enviada.', 400);
    }

    // Validate base64 data URI (jpeg, png, webp, gif)
    if (!preg_match('/^data:image\/(jpeg|png|webp|gif);base64,/', $foto)) {
        json_error('Formato de imagem inválido. Use JPG, PNG ou WEBP.', 400);
    }

    // Check size (base64 ~4/3 of original; 4 MB original = ~5.5 MB base64)
    if (strlen($foto) > 5_800_000) {
        json_error('A imagem deve ter no máximo 4 MB.', 400);
    }

    db_execute('UPDATE users SET foto_url = ? WHERE id = ?', [$foto, $session_user['id']]);

    // Update session
    $_SESSION['user']['foto_url'] = $foto;

    json_ok(['success' => true]);
}

// DELETE — remover foto
if ($method === 'DELETE') {
    db_execute('UPDATE users SET foto_url = NULL WHERE id = ?', [$session_user['id']]);
    $_SESSION['user']['foto_url'] = null;
    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
