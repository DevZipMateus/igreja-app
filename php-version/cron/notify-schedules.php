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

$now     = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
$dow_now = (int) $now->format('w');

$horarios = db_query(
    'SELECT h.*, m.nome AS ministerio_nome, m.slug AS ministerio_slug
     FROM horarios_ministerios h
     JOIN ministerios m ON m.id = h.ministerio_id
     WHERE h.ativo = 1',
    []
);

// Load all distinct antecedencia values currently in use
$ant_rows = db_query('SELECT DISTINCT schedule_antecedencia FROM user_ministry_notify WHERE notify_schedules = 1', []);
$antecedencias = [];
foreach ($ant_rows as $row) {
    $m = (int) $row['schedule_antecedencia'];
    if ($m < 1) continue;
    if ($m >= 1440) {
        $label = round($m / 1440) . ' dia(s)';
    } elseif ($m >= 60) {
        $label = round($m / 60, 1) . 'h';
    } else {
        $label = $m . ' min';
    }
    $antecedencias[$m] = ['minutes' => $m, 'label' => $label];
}
if (empty($antecedencias)) $antecedencias[120] = ['minutes' => 120, 'label' => '2 horas'];

$sent_total = 0;

foreach ($horarios as $h) {
    $dow_h = $dias_map[$h['dia_semana']] ?? -1;
    // For 1-day antecedencia, check tomorrow's meetings; for others, today's
    foreach ($antecedencias as $ant_min => $ant_info) {
        $check_date = $ant_min >= 1440
            ? $now->modify('+1 day')
            : $now;
        if ((int)$check_date->format('w') !== $dow_h) continue;

        $htime        = substr($h['horario'], 0, 5);
        $window_start = $now->modify("+{$ant_min} minutes -15 minutes")->format('H:i');
        $window_end   = $now->modify("+{$ant_min} minutes +15 minutes")->format('H:i');

        if ($ant_min >= 1440) {
            // For 1 day: compare meeting time with now's time ±15min (meeting tomorrow same-ish time)
            $tomorrow_window_start = $now->modify('-15 minutes')->format('H:i');
            $tomorrow_window_end   = $now->modify('+15 minutes')->format('H:i');
            if ($htime < $tomorrow_window_start || $htime > $tomorrow_window_end) continue;
        } else {
            if ($htime < $window_start || $htime > $window_end) continue;
        }

        $lock_key = "push_lock_{$h['id']}_{$ant_min}_" . $now->format('Y-m-d_H');
        if (db_row('SELECT id FROM push_notification_log WHERE lock_key=?', [$lock_key])) continue;

        $title = $h['titulo'] . ' — ' . $h['ministerio_nome'];
        $body  = "Começa em {$ant_info['label']}"
               . ($h['local_evento'] ? ' · ' . $h['local_evento'] : '')
               . '. Não perca!';
        $url   = '/ministerio.php?slug=' . urlencode($h['ministerio_slug'] ?? '');

        // Send only to subscribers with this antecedencia preference
        $subs = db_query(
            'SELECT ps.* FROM push_subscriptions ps
             JOIN user_ministry_notify umn ON umn.user_id = ps.user_id
             WHERE umn.ministerio_id = ? AND umn.notify_schedules = 1 AND umn.schedule_antecedencia = ?',
            [(int)$h['ministerio_id'], $ant_min]
        );

        $count = 0;
        foreach ($subs as $sub) {
            if (push_send($sub, $title, $body, ['url' => $url])) $count++;
        }

        if ($count > 0) {
            db_execute(
                'INSERT INTO push_notification_log (lock_key, ministerio_id, sent_count, created_at) VALUES (?,?,?,NOW())',
                [$lock_key, $h['ministerio_id'], $count]
            );
            $sent_total += $count;
            echo "[{$now->format('H:i')}] {$title} ({$ant_info['label']}): {$count} notificações\n";
        }
    }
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
