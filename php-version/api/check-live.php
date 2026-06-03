<?php
/**
 * Cron endpoint — verificar se o canal do YouTube está ao vivo.
 * Configure no Hostinger: */5 * * * * curl -s "https://SEU_DOMINIO/api/check-live.php?secret=SEU_SECRET"
 */
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/push.php';

header('Content-Type: text/plain');

$tema   = get_tema();
$secret = $tema['cron_secret'] ?? '';

// Validar secret (se configurado)
if ($secret !== '' && ($_GET['secret'] ?? '') !== $secret) {
    http_response_code(403);
    echo "Forbidden.\n";
    exit;
}

$api_key    = $tema['yt_api_key']    ?? '';
$channel_id = $tema['yt_channel_id'] ?? '';

if (!$api_key || !$channel_id) {
    echo "YouTube API key or Channel ID not configured.\n";
    exit;
}

// Consulta YouTube Data API v3
$url  = "https://www.googleapis.com/youtube/v3/search?part=snippet&channelId={$channel_id}&type=video&eventType=live&key={$api_key}";
$resp = @file_get_contents($url);

if ($resp === false) {
    echo "Error: failed to call YouTube API.\n";
    exit;
}

$data = json_decode($resp, true);

if (isset($data['error'])) {
    echo "YouTube API error: " . ($data['error']['message'] ?? 'unknown') . "\n";
    exit;
}

$total          = $data['pageInfo']['totalResults'] ?? 0;
$new_video_id   = $total > 0 ? ($data['items'][0]['id']['videoId'] ?? null) : null;
$stored_video   = $tema['live_video_id'] ?? null;
$was_live       = (bool)($tema['live_ativa']    ?? 0);

if ($new_video_id && $new_video_id !== $stored_video) {
    // Nova live detectada — atualiza DB e envia notificações
    db_execute('UPDATE tema_visual SET live_ativa = 1, live_video_id = ? WHERE id = 1', [$new_video_id]);

    $nome = $tema['nome_igreja'] ?? 'Igreja';
    $subs = db_query('SELECT endpoint, p256dh, auth FROM push_subscriptions');
    $sent = 0;
    foreach ($subs as $sub) {
        if (push_send($sub, '🔴 Ao Vivo agora!', "{$nome} está transmitindo ao vivo. Toque para assistir!",
            ['url' => '/ao-vivo.php'])) {
            $sent++;
        }
    }
    echo "Nova live detectada: {$new_video_id}. Notificações enviadas: {$sent}.\n";

} elseif (!$new_video_id && $was_live) {
    // Live encerrada
    db_execute('UPDATE tema_visual SET live_ativa = 0, live_video_id = NULL WHERE id = 1', []);
    echo "Live encerrada. DB atualizado.\n";

} else {
    echo "Sem alterações. Live: " . ($new_video_id ?? 'nenhuma') . "\n";
}
