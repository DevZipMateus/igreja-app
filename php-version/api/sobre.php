<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $sobre = db_row('SELECT * FROM pagina_sobre WHERE id = 1');
    if (!$sobre) {
        json_ok((object) []); // Return empty object if not configured yet
    }
    if ($sobre['galeria'] !== null) {
        $sobre['galeria'] = json_decode($sobre['galeria'], true);
    }
    if (!empty($sobre['pastores_json'])) {
        $sobre['pastores_json'] = json_decode($sobre['pastores_json'], true);
    }
    json_ok($sobre);
}

// ── PUT ───────────────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem editar a página Sobre.', 403);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = [
        'titulo', 'subtitulo', 'historia', 'missao', 'visao', 'valores',
        'endereco', 'telefone', 'email', 'instagram', 'facebook', 'youtube',
        'imagem_url', 'galeria', 'pastores_json'
    ];

    $updates = [];
    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        $value = $body[$field];
        if ($field === 'galeria' && $value !== null) {
            if (!is_array($value)) {
                json_error('O campo "galeria" deve ser um array.', 400);
            }
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if ($field === 'pastores_json' && $value !== null) {
            if (!is_array($value)) {
                json_error('O campo "pastores_json" deve ser um array.', 400);
            }
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }
        if ($field === 'email' && $value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            json_error('Endereço de e-mail inválido.', 400);
        }
        $updates[$field] = $value;
    }

    if (empty($updates)) {
        json_error('Nenhum campo válido para atualizar.', 400);
    }

    // Build INSERT ... ON DUPLICATE KEY UPDATE for fixed id = 1
    $columns      = array_keys($updates);
    $placeholders = array_fill(0, count($columns), '?');
    $values       = array_values($updates);

    // Add updated_at
    $columns[]      = 'updated_at';
    $placeholders[] = 'NOW()';

    $col_list = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
    $val_list = implode(', ', $placeholders);

    $update_pairs = implode(', ', array_map(
        fn($c) => $c === 'updated_at' ? '`updated_at` = NOW()' : "`{$c}` = VALUES(`{$c}`)",
        $columns
    ));

    $insert_columns = '`id`, ' . $col_list;
    $insert_values  = '1, ' . $val_list;

    db_execute(
        "INSERT INTO pagina_sobre ({$insert_columns}) VALUES ({$insert_values})
         ON DUPLICATE KEY UPDATE {$update_pairs}",
        $values
    );

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
