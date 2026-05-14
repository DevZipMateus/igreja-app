<?php
// Cron: rodar a cada 30 minutos via painel Hostinger
// Comando: php /home/u938344528/public_html/cron/notify-schedules.php
// Envia notificação para membros 2 horas antes de cada horário fixo de ministério

define('CRON_CONTEXT', true);
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/push.php';

$dias_map = [
    'Domingo'  => 0, 'Segunda' => 1, 'Terça'  => 2,
    'Quarta'   => 3, 'Quinta'  => 4, 'Sexta'  => 5, 'Sábado' => 6,
];

$now      = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
$dow_now  = (int) $now->format('w');          // 0=Dom … 6=Sáb
$time_now = $now->format('H:i');

// Janela: horários que começam entre agora+1h45m e agora+2h15m (±15 min)
$window_start = $now->modify('+1 hour +45 minutes')->format('H:i');
$window_end   = $now->modify('+2 hours +15 minutes')->format('H:i');

$horarios = db_query(
    'SELECT h.*, m.nome AS ministerio_nome
     FROM horarios_ministerios h
     JOIN ministerios m ON m.id = h.ministerio_id
     WHERE h.ativo = 1',
    []
);

$sent_total = 0;

foreach ($horarios as $h) {
    $dow_h = $dias_map[$h['dia_semana']] ?? -1;
    if ($dow_h !== $dow_now) continue;

    $htime = substr($h['horario'], 0, 5); // HH:MM
    if ($htime < $window_start || $htime > $window_end) continue;

    // Avoid sending duplicate notifications within the same hour
    $lock_key = 'push_lock_' . $h['id'] . '_' . $now->format('Y-m-d_H');
    $lock = db_row('SELECT id FROM push_notification_log WHERE lock_key=?', [$lock_key]);
    if ($lock) continue;

    $title   = $h['titulo'] . ' — ' . $h['ministerio_nome'];
    $body    = 'Começa em 2 horas'
             . ($h['local_evento'] ? ' · ' . $h['local_evento'] : '')
             . '. Não perca!';
    $url     = '/ministerio.php?slug=' . urlencode(
        db_row('SELECT slug FROM ministerios WHERE id=?', [$h['ministerio_id']])['slug'] ?? ''
    );

    $count = push_send_to_ministry((int)$h['ministerio_id'], $title, $body, ['url' => $url], 'schedules');

    // Log to prevent duplicates
    db_execute(
        'INSERT INTO push_notification_log (lock_key, ministerio_id, sent_count, created_at) VALUES (?,?,?,NOW())',
        [$lock_key, $h['ministerio_id'], $count]
    );

    $sent_total += $count;
    echo "[{$now->format('H:i')}] {$title}: {$count} notificações enviadas\n";
}

echo "Total: {$sent_total} notificações\n";

// ── Notificações agendadas de banners/eventos ─────────────────────────────────
$pending = db_query(
    "SELECT * FROM push_scheduled_notifications WHERE sent = 0 AND send_at <= NOW()",
    []
);

$sched_total = 0;

foreach ($pending as $notif) {
    $subs  = db_query('SELECT * FROM push_subscriptions', []);
    $count = 0;
    foreach ($subs as $sub) {
        if (push_send($sub, $notif['title'], $notif['body'], ['url' => $notif['url'] ?? '/eventos.php'])) {
            $count++;
        }
    }

    db_execute(
        'UPDATE push_scheduled_notifications SET sent = 1, sent_at = NOW() WHERE id = ?',
        [(int) $notif['id']]
    );

    $sched_total += $count;
    echo "[{$now->format('H:i')}] Agendada #{$notif['id']} \"{$notif['title']}\": {$count} notificações enviadas\n";
}

if ($sched_total > 0) {
    echo "Agendadas: {$sched_total} notificações enviadas\n";
}
