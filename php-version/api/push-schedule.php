<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/push.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Método não permitido.', 405);
}

api_require_admin();

$body = get_json_body();

$banner_id      = isset($body['banner_id'])    ? (int) $body['banner_id']    : null;
$titulo         = trim($body['titulo']         ?? '');
$local_evento   = trim($body['local_evento']   ?? '');
$data_evento    = trim($body['data_evento']    ?? '');
$timings        = $body['timings']             ?? [];
$custom_send_at = trim($body['custom_send_at'] ?? ''); // para agendamento manual
$custom_body    = trim($body['custom_body']    ?? ''); // corpo customizado de aviso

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
    '7d'  => '-7 days',
    '3d'  => '-3 days',
    '1d'  => '-1 day',
    '2h'  => '-2 hours',
    '30m' => '-30 minutes',
];

$scheduled_count = 0;
$sent_now        = 0;

foreach ($timings as $timing) {
    $timing = (string) $timing;

    if ($timing === 'now') {
        // Always insert and send immediately
        $send_at = $now->format('Y-m-d H:i:s');
        db_execute(
            'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, sent, sent_at, created_at)
             VALUES (?, ?, ?, ?, ?, 1, NOW(), NOW())',
            [$banner_id, $titulo, $notif_body, '/eventos.php', $send_at]
        );

        // Send to all subscribers immediately
        $subs = db_query('SELECT * FROM push_subscriptions', []);
        foreach ($subs as $sub) {
            if (push_send($sub, $titulo, $notif_body, ['url' => '/eventos.php'])) {
                $sent_now++;
            }
        }
        $scheduled_count++;
        continue;
    }

    if (!isset($offsets[$timing])) {
        continue; // Unknown timing, skip
    }

    if ($dt_evento === null) {
        continue; // Can't compute relative time without event date
    }

    $send_at_dt = $dt_evento->modify($offsets[$timing]);

    // Only insert if send_at is in the future
    if ($send_at_dt <= $now) {
        continue;
    }

    $send_at = $send_at_dt->format('Y-m-d H:i:s');
    db_execute(
        'INSERT INTO push_scheduled_notifications (banner_id, title, body, url, send_at, sent, created_at)
         VALUES (?, ?, ?, ?, ?, 0, NOW())',
        [$banner_id, $titulo, $notif_body, '/eventos.php', $send_at]
    );
    $scheduled_count++;
}

json_ok(['scheduled' => $scheduled_count, 'sent_now' => $sent_now]);
