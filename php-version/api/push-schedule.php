<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/push.php';

// GET — retorna timing_keys agendados (não enviados) para um banner
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $banner_id = isset($_GET['banner_id']) ? (int) $_GET['banner_id'] : 0;
    if (!$banner_id) json_error('banner_id obrigatório.', 400);
    $rows = db_query(
        'SELECT timing_key FROM push_scheduled_notifications WHERE banner_id = ? AND sent = 0 AND timing_key IS NOT NULL',
        [$banner_id]
    );
    $keys = array_filter(array_column($rows, 'timing_key'));
    json_ok(['timings' => array_values($keys)]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

api_require_admin();

$body = get_json_body();

$banner_id      = isset($body['banner_id'])      ? (int) $body['banner_id']      : null;
$titulo         = trim($body['titulo']           ?? '');
$local_evento   = trim($body['local_evento']     ?? '');
$data_evento    = trim($body['data_evento']      ?? '');
$data_inscricao = trim($body['data_inscricao']   ?? '');
$timings        = $body['timings']               ?? [];
$custom_send_at = trim($body['custom_send_at']   ?? '');
$custom_body    = trim($body['custom_body']      ?? '');

if (empty($titulo)) {
    json_error('O campo "titulo" é obrigatório.', 400);
}
if (!is_array($timings) || empty($timings)) {
    json_error('O campo "timings" deve ser um array não vazio.', 400);
}

// Parse data_evento into a DateTime (São Paulo timezone)
$tz = new DateTimeZone('America/Sao_Paulo');
$dt_evento = null;
if ($data_evento !== '') {
    try {
        $dt_evento = new DateTimeImmutable($data_evento, $tz);
    } catch (\Throwable) {
        json_error('Formato de "data_evento" inválido.', 400);
    }
}

// Se custom_send_at for fornecido (agendamento manual), insere direto e retorna
if ($custom_send_at !== '') {
    $notif_body_manual = $custom_body !== '' ? $custom_body : 'Confira os detalhes no app.';
    try {
        $send_at_dt = new DateTimeImmutable($custom_send_at, $tz);
    } catch (\Throwable) {
        json_error('Formato de "custom_send_at" inválido.', 400);
    }
    db_execute(
        'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, sent, created_at)
         VALUES (?, ?, ?, ?, ?, 0, NOW())',
        [$banner_id, $titulo, $notif_body_manual, '/index.php', $send_at_dt->format('Y-m-d H:i:s')]
    );
    json_ok(['scheduled' => 1, 'sent_now' => 0]);
}

// Build notification body text
if ($dt_evento && $local_evento !== '') {
    $date_br = $dt_evento->format('d/m/Y \à\s H:i');
    $notif_body = "📅 {$date_br} · 📍 {$local_evento}";
} elseif ($dt_evento) {
    $date_br = $dt_evento->format('d/m/Y \à\s H:i');
    $notif_body = "📅 {$date_br}";
} elseif ($local_evento !== '') {
    $notif_body = "📍 {$local_evento}";
} else {
    $notif_body = 'Confira os detalhes no app.';
}

// Delete existing unset scheduled notifications for this banner_id
if ($banner_id !== null) {
    db_execute(
        'DELETE FROM push_scheduled_notifications WHERE banner_id = ? AND sent = 0',
        [$banner_id]
    );
}

$now = new DateTimeImmutable('now', $tz);

$offsets = [
    '14d' => '-14 days',
    '7d'  => '-7 days',
    '3d'  => '-3 days',
    '2d'  => '-2 days',
    '1d'  => '-1 day',
    '2h'  => '-2 hours',
    '1h'  => '-1 hour',
    '30m' => '-30 minutes',
    // Inscrição: 'insc_14d','insc_7d','insc_3d','insc_2d','insc_1d','insc_1h','insc_close'
    // tratados separadamente abaixo usando data_inscricao
];

$scheduled_count = 0;
$sent_now        = 0;

foreach ($timings as $timing) {
    $timing = (string) $timing;

    if ($timing === 'now') {
        $send_at = $now->format('Y-m-d H:i:s');
        db_execute(
            'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, timing_key, sent, sent_at, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())',
            [$banner_id, $titulo, $notif_body, '/eventos.php', $send_at, 'now']
        );
        $subs = db_query('SELECT * FROM push_subscriptions', []);
        foreach ($subs as $sub) {
            if (push_send($sub, $titulo, $notif_body, ['url' => '/eventos.php'])) {
                $sent_now++;
            }
        }
        $scheduled_count++;
        continue;
    }

    // Timings relativos à data de inscrição
    $insc_offsets = [
        'insc_14d'   => '-14 days',
        'insc_7d'    => '-7 days',
        'insc_3d'    => '-3 days',
        'insc_2d'    => '-2 days',
        'insc_1d'    => '-1 day',
        'insc_1h'    => '-1 hour',
        'insc_close' => '+0 seconds',
    ];

    if (isset($insc_offsets[$timing])) {
        if ($data_inscricao === '') continue;
        try {
            $dt_insc = new DateTimeImmutable($data_inscricao, $tz);
        } catch (\Throwable) { continue; }
        $send_at_dt = $dt_insc->modify($insc_offsets[$timing]);
        if ($send_at_dt <= $now) continue;
        $insc_body = $timing === 'insc_close'
            ? "⏰ As inscrições para \"{$titulo}\" encerram hoje!"
            : "⚠️ Inscrições encerram em breve — {$titulo}";
        db_execute(
            'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, timing_key, sent, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, NOW())',
            [$banner_id, $titulo, $insc_body, '/eventos.php', $send_at_dt->format('Y-m-d H:i:s'), $timing]
        );
        $scheduled_count++;
        continue;
    }

    if (!isset($offsets[$timing])) continue;
    if ($dt_evento === null) continue;

    $send_at_dt = $dt_evento->modify($offsets[$timing]);
    if ($send_at_dt <= $now) continue;

    db_execute(
        'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, timing_key, sent, created_at)
         VALUES (?, ?, ?, ?, ?, ?, 0, NOW())',
        [$banner_id, $titulo, $notif_body, '/eventos.php', $send_at_dt->format('Y-m-d H:i:s'), $timing]
    );
    $scheduled_count++;
}

json_ok(['scheduled' => $scheduled_count, 'sent_now' => $sent_now]);
