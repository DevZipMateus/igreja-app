<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $uid   = isset($_GET['unidade_id']) ? (int)$_GET['unidade_id'] : get_current_unidade_id();
    $sobre = db_row('SELECT * FROM pagina_sobre WHERE unidade_id = ?', [$uid]);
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
        'endereco', 'whatsapp', 'telefone', 'email', 'instagram', 'facebook', 'youtube',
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

    $admin_uid = get_admin_unidade_id($user) ?? 1;

    // Check if row exists for this unit
    $existing_row = db_row('SELECT id FROM pagina_sobre WHERE unidade_id = ?', [$admin_uid]);

    $cols   = array_keys($updates);
    $vals   = array_values($updates);

    if ($existing_row) {
        $set_pairs = implode(', ', array_map(fn($c) => "`{$c}` = ?", $cols));
        $vals[]    = $existing_row['id'];
        db_execute("UPDATE pagina_sobre SET {$set_pairs}, updated_at = NOW() WHERE id = ?", $vals);
    } else {
        $cols[]    = 'unidade_id';
        $vals[]    = $admin_uid;
        $col_list  = implode(', ', array_map(fn($c) => "`{$c}`", $cols));
        $ph        = implode(', ', array_fill(0, count($vals), '?'));
        db_execute("INSERT INTO pagina_sobre ({$col_list}, updated_at) VALUES ({$ph}, NOW())", $vals);
    }

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
