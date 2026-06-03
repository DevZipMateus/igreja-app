<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/push.php';

$method = $_SERVER['REQUEST_METHOD'];
$tema   = get_tema();

// GET — status público
if ($method === 'GET') {
    json_ok([
        'live_ativa'    => (bool)($tema['live_ativa']    ?? 0),
        'live_video_id' => $tema['live_video_id'] ?? null,
    ]);
}

// POST — somente admin
$user = api_require_admin();

if ($method === 'POST') {
    $body   = get_json_body();
    $action = $body['action'] ?? '';

    // Ativar live (manual ou com video_id)
    if ($action === 'activate') {
        $video_id = trim($body['video_id'] ?? '');
        // Extrai ID de URL do YouTube se necessário
        if (preg_match('/(?:v=|youtu\.be\/|embed\/)([A-Za-z0-9_\-]{11})/', $video_id, $m)) {
            $video_id = $m[1];
        }
        if (strlen($video_id) !== 11) json_error('ID do vídeo inválido (deve ter 11 caracteres).', 400);
        db_execute('UPDATE tema_visual SET live_ativa = 1, live_video_id = ? WHERE id = 1', [$video_id]);
        json_ok(['success' => true]);
    }

    // Desativar live
    if ($action === 'deactivate') {
        db_execute('UPDATE tema_visual SET live_ativa = 0, live_video_id = NULL WHERE id = 1', []);
        json_ok(['success' => true]);
    }

    // Buscar live ativa no YouTube via API
    if ($action === 'fetch_youtube') {
        $channel_id = $tema['yt_channel_id'] ?? '';
        $api_key    = $tema['yt_api_key']    ?? '';
        if (!$channel_id || !$api_key) json_error('Canal e chave de API não configurados.', 400);

        $url  = "https://www.googleapis.com/youtube/v3/search?part=snippet&channelId={$channel_id}&type=video&eventType=live&key={$api_key}";
        $resp = @file_get_contents($url);
        if (!$resp) json_error('Falha ao consultar a API do YouTube.', 502);
        $data = json_decode($resp, true);

        $total    = $data['pageInfo']['totalResults'] ?? 0;
        $video_id = $total > 0 ? ($data['items'][0]['id']['videoId'] ?? null) : null;
        json_ok(['live_ativa' => $total > 0, 'video_id' => $video_id]);
    }

    // Enviar notificação push
    if ($action === 'notify') {
        $nome = $tema['nome_igreja'] ?? 'Igreja';
        $subs = db_query('SELECT endpoint, p256dh, auth FROM push_subscriptions');
        $sent = 0;
        foreach ($subs as $sub) {
            if (push_send($sub, '🔴 Ao Vivo agora!', "{$nome} está transmitindo ao vivo. Toque para assistir!",
                ['url' => '/ao-vivo.php'])) {
                $sent++;
            }
        }
        json_ok(['success' => true, 'sent' => $sent]);
    }

    // Salvar configurações
    if ($action === 'save_config') {
        $fields = ['yt_channel_id', 'yt_api_key', 'yt_playlist_id', 'spotify_url', 'cron_secret'];
        $sets   = [];
        $params = [];
        foreach ($fields as $f) {
            if (array_key_exists($f, $body)) {
                $sets[]   = "{$f} = ?";
                $params[] = $body[$f] === '' ? null : $body[$f];
            }
        }
        if (!empty($sets)) {
            db_execute('UPDATE tema_visual SET ' . implode(', ', $sets) . ' WHERE id = 1', $params);
        }
        json_ok(['success' => true]);
    }

    json_error('Ação inválida.', 400);
}

json_error('Método não permitido.', 405);
