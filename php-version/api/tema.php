<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$method = $_SERVER['REQUEST_METHOD'];

// Default values used when no row exists yet
function tema_defaults(): array {
    return [
        'id'                 => 1,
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
        'nome_igreja'        => 'Sistema Igreja',
        'exibir_nome'        => 1,
        'login_bg_url'       => null,
        'login_bg_color'     => '#1E3A8A',
        'section_bg_color'   => null,
        'section_bg_url'     => null,
        'section_text_color' => '#FFFFFF',
        'updated_at'         => null,
    ];
}

// ── GET ───────────────────────────────────────────────────────────────────────
if ($method === 'GET') {
    $tema = db_row('SELECT * FROM tema_visual WHERE id = 1');
    if (!$tema) {
        $tema = tema_defaults();
    }
    json_ok($tema);
}

// ── PUT ───────────────────────────────────────────────────────────────────────
if ($method === 'PUT') {
    $user = get_session_user();
    if (!$user) {
        json_error('Não autenticado.', 401);
    }
    if (!is_admin($user['role'])) {
        json_error('Acesso negado. Somente administradores podem editar o tema visual.', 403);
    }

    $body = get_json_body();
    if (empty($body)) {
        json_error('Nenhum dado enviado para atualização.', 400);
    }

    $allowed = [
        'bg', 'header', 'header_text', 'primary_color', 'primary_text',
        'card', 'border_color', 'accent', 'text_color', 'text_muted',
        'logo_url', 'nome_igreja', 'exibir_nome',
        'login_bg_url', 'login_bg_color',
        'section_bg_color', 'section_bg_url', 'section_text_color'
    ];

    // Validate logo/image fields if provided
    $image_fields = ['logo_url', 'login_bg_url', 'section_bg_url'];

    $updates = [];
    foreach ($allowed as $field) {
        if (!array_key_exists($field, $body)) {
            continue;
        }
        $value = $body[$field];
        if (in_array($field, $image_fields) && $value !== null && $value !== '') {
            // Accept either a base64 data URI or a plain URL
            if (str_starts_with($value, 'data:')) {
                if (!validate_image_base64($value)) {
                    json_error("Imagem do campo \"{$field}\" inválida ou muito grande (máx 4 MB).", 400);
                }
            }
        }
        if ($field === 'exibir_nome') {
            $value = (int)(bool) $value;
        }
        $updates[$field] = $value;
    }

    if (empty($updates)) {
        json_error('Nenhum campo válido para atualizar.', 400);
    }

    // Build column lists for INSERT ... ON DUPLICATE KEY UPDATE
    $columns      = array_keys($updates);
    $placeholders = array_fill(0, count($columns), '?');
    $values       = array_values($updates);

    // Add updated_at
    $columns[]      = 'updated_at';
    $placeholders[] = 'NOW()';

    $col_list     = implode(', ', array_map(fn($c) => "`{$c}`", $columns));
    $val_list     = implode(', ', $placeholders);

    // ON DUPLICATE KEY: update all supplied fields + updated_at
    $update_pairs = implode(', ', array_map(
        fn($c) => $c === 'updated_at' ? "`updated_at` = NOW()" : "`{$c}` = VALUES(`{$c}`)",
        $columns
    ));

    // id = 1 must be in the INSERT
    $insert_columns = '`id`, ' . $col_list;
    $insert_values  = '1, ' . $val_list;

    db_execute(
        "INSERT INTO tema_visual ({$insert_columns}) VALUES ({$insert_values})
         ON DUPLICATE KEY UPDATE {$update_pairs}",
        $values
    );

    // Limpa cache de ícones PWA (serão regenerados com novo logo/cor)
    $cache_dir = __DIR__ . '/../cache';
    if (is_dir($cache_dir)) {
        foreach (glob($cache_dir . '/icon-*.png') as $f) @unlink($f);
    }

    json_ok(['success' => true]);
}

json_error('Método não permitido.', 405);
