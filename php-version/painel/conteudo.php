<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

// Toggle mod_conteudo — only HztDavi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_conteudo'])) {
    if ($user['login'] === 'HztDavi') {
        $new = (int)!($tema['mod_conteudo'] ?? 0);
        db_execute('UPDATE tema_visual SET mod_conteudo = ? WHERE id = 1', [$new]);
    }
    header('Location: conteudo.php');
    exit;
}

$_is_superadmin = $user['login'] === 'HztDavi';
$ministerios    = db_query('SELECT id, nome FROM ministerios WHERE ativo = 1 ORDER BY nome ASC');

$devocionais = db_query(
    "SELECT d.id, d.titulo, d.created_at, d.expira_at, d.ministerio_id,
            m.nome AS ministerio_nome, u.nome_completo AS autor
       FROM devocionais d
       INNER JOIN users u ON u.id = d.user_id
       LEFT JOIN ministerios m ON m.id = d.ministerio_id
      WHERE d.expira_at > NOW()
      ORDER BY d.created_at DESC"
);

$page_title   = 'Conteúdo — Painel Admin';
$page_label   = 'Conteúdo';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-4xl mx-auto">

    <div class="mb-7">
        <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Módulo</div>
        <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Conteúdo</h1>
        <p class="text-sm mt-1" style="color: var(--app-muted);">Gerencie devocionais, transmissão ao vivo, sermões e playlist.</p>
    </div>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <!-- Ativação do módulo (HztDavi only) -->
    <?php if ($_is_superadmin): ?>
    <?php $mod_ativo = (bool)($tema['mod_conteudo'] ?? 0); ?>
    <div class="admin-card p-5 mb-6 flex items-center justify-between gap-4">
        <div>
            <p class="font-bold text-base" style="color: var(--app-text);">Módulo Conteúdo</p>
            <p class="text-sm mt-0.5" style="color: var(--app-muted);">
                Quando ativo, Devocionais, Ao Vivo, Sermões e Playlist ficam disponíveis no menu lateral do app.
            </p>
        </div>
        <form method="POST" class="flex-shrink-0">
            <input type="hidden" name="toggle_conteudo" value="1">
            <button type="submit"
                    class="relative inline-flex h-7 w-12 items-center rounded-full transition-colors flex-shrink-0"
                    style="background-color: <?= $mod_ativo ? 'var(--app-primary)' : '#D1D5DB' ?>;">
                <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition-transform"
                      style="transform: translateX(<?= $mod_ativo ? '22px' : '3px' ?>);"></span>
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Configurações de API -->
    <div class="admin-card p-6 mb-6">
        <h2 class="font-bold text-base mb-5" style="color: var(--app-text);">Configurações de API</h2>
        <div class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="admin-label">YouTube Channel ID</label>
                    <input id="yt-channel" type="text" class="admin-input" placeholder="UCxxxxxxxxxxxxxx"
                           value="<?= h($tema['yt_channel_id'] ?? '') ?>">
                </div>
                <div>
                    <label class="admin-label">YouTube API Key</label>
                    <input id="yt-key" type="password" class="admin-input" placeholder="AIza..."
                           value="<?= h($tema['yt_api_key'] ?? '') ?>">
                </div>
                <div>
                    <label class="admin-label">YouTube Playlist ID (Sermões)</label>
                    <input id="yt-playlist" type="text" class="admin-input" placeholder="PLxxxxxxxxxx"
                           value="<?= h($tema['yt_playlist_id'] ?? '') ?>">
                </div>
                <div>
                    <label class="admin-label">URL da Playlist Spotify</label>
                    <input id="spotify-url" type="url" class="admin-input" placeholder="https://open.spotify.com/playlist/..."
                           value="<?= h($tema['spotify_url'] ?? '') ?>">
                </div>
            </div>
            <div>
                <label class="admin-label">Cron Secret (verificação automática de live)</label>
                <input id="cron-secret" type="text" class="admin-input" placeholder="frase secreta aleatória"
                       value="<?= h($tema['cron_secret'] ?? '') ?>">
                <p class="text-xs mt-1.5" style="color: var(--app-muted);">
                    Configure no Hostinger (Cron Jobs):
                    <code class="inline-block mt-0.5 bg-gray-100 px-1.5 py-0.5 rounded text-xs break-all">*/5 * * * * curl -s "https://<?= h($_SERVER['HTTP_HOST'] ?? 'SEU_DOMINIO') ?>/api/check-live.php?secret=SEU_SECRET"</code>
                </p>
            </div>
            <div class="flex justify-end">
                <button onclick="saveConfig()" class="btn-primary">
                    <i data-lucide="save" class="w-4 h-4"></i> Salvar Configurações
                </button>
            </div>
        </div>
    </div>

    <!-- Transmissão ao Vivo -->
    <div class="admin-card p-6 mb-6">
        <div class="mb-5">
            <h2 class="font-bold text-base" style="color: var(--app-text);">Transmissão ao Vivo</h2>
            <p class="text-sm mt-0.5" style="color: var(--app-muted);">
                Status atual:
                <span id="live-status-text" class="font-semibold"
                      style="color: <?= ($tema['live_ativa'] ?? 0) ? '#ef4444' : 'var(--app-muted)' ?>;">
                    <?= ($tema['live_ativa'] ?? 0) ? '🔴 Ao vivo' : 'Offline' ?>
                </span>
                <?php if (!empty($tema['live_video_id'])): ?>
                    &nbsp;<code class="text-xs bg-gray-100 px-1 py-0.5 rounded"><?= h($tema['live_video_id']) ?></code>
                <?php endif; ?>
            </p>
        </div>

        <div class="space-y-4">
            <div class="flex flex-wrap gap-3">
                <button onclick="fetchYoutube()" class="btn-ghost">
                    <i data-lucide="youtube" class="w-4 h-4"></i> Verificar no YouTube
                </button>
                <button onclick="sendNotification()" class="btn-ghost">
                    <i data-lucide="bell" class="w-4 h-4"></i> Enviar Notificação Push
                </button>
                <button onclick="deactivateLive()" class="btn-danger">
                    <i data-lucide="circle-off" class="w-4 h-4"></i> Encerrar Live
                </button>
            </div>
            <div class="border-t pt-4" style="border-color: var(--app-border);">
                <label class="admin-label">Ativar manualmente (ID ou URL do YouTube)</label>
                <div class="flex gap-2">
                    <input id="live-video-id" type="text" class="admin-input"
                           placeholder="Ex: dQw4w9WgXcQ ou URL completa"
                           value="<?= h($tema['live_video_id'] ?? '') ?>">
                    <button onclick="activateLive()" class="btn-primary flex-shrink-0">
                        <i data-lucide="play" class="w-4 h-4"></i> Ativar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Devocionais -->
    <div class="admin-card p-6 mb-6">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h2 class="font-bold text-base" style="color: var(--app-text);">Devocionais Ativos</h2>
                <p class="text-sm mt-0.5" style="color: var(--app-muted);"><?= count($devocionais) ?> devocional(is)</p>
            </div>
            <button onclick="document.getElementById('form-dev').classList.toggle('hidden')" class="btn-primary">
                <i data-lucide="plus" class="w-4 h-4"></i> Novo
            </button>
        </div>

        <!-- Form adicionar -->
        <div id="form-dev" class="hidden mb-6 p-4 rounded-xl border" style="border-color: var(--app-border); background: var(--app-bg);">
            <h3 class="font-semibold text-sm mb-4" style="color: var(--app-text);">Novo Devocional</h3>
            <div class="space-y-3">
                <div>
                    <label class="admin-label">Título <span class="text-red-500">*</span></label>
                    <input id="dev-titulo" type="text" maxlength="255" class="admin-input" placeholder="Título do devocional">
                </div>
                <div>
                    <label class="admin-label">Conteúdo <span class="text-red-500">*</span></label>
                    <textarea id="dev-conteudo" rows="7" class="admin-input resize-y" placeholder="Escreva o devocional..."></textarea>
                </div>
                <div>
                    <label class="admin-label">Ministério (opcional — vazio = geral)</label>
                    <select id="dev-ministerio" class="admin-input">
                        <option value="">Geral (todos os membros)</option>
                        <?php foreach ($ministerios as $m): ?>
                        <option value="<?= (int)$m['id'] ?>"><?= h($m['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex justify-end gap-2">
                    <button onclick="document.getElementById('form-dev').classList.add('hidden')" class="btn-ghost">Cancelar</button>
                    <button onclick="addDevocional()" class="btn-primary">
                        <i data-lucide="send" class="w-4 h-4"></i> Publicar
                    </button>
                </div>
            </div>
        </div>

        <!-- Lista -->
        <?php if (empty($devocionais)): ?>
        <p class="text-sm text-center py-8" style="color: var(--app-muted);">Nenhum devocional ativo no momento.</p>
        <?php else: ?>
        <div class="space-y-3" id="dev-list">
        <?php foreach ($devocionais as $dev): ?>
        <div id="dev-<?= (int)$dev['id'] ?>" class="flex items-start justify-between gap-4 p-4 rounded-xl border"
             style="border-color: var(--app-border); background: var(--app-bg);">
            <div class="flex-1 min-w-0">
                <p class="font-semibold text-sm leading-snug" style="color: var(--app-text);"><?= h($dev['titulo']) ?></p>
                <div class="flex flex-wrap gap-x-3 gap-y-0.5 mt-1">
                    <span class="text-xs" style="color: var(--app-muted);"><?= h($dev['autor']) ?></span>
                    <?php if ($dev['ministerio_nome']): ?>
                    <span class="text-xs font-medium" style="color: var(--app-primary);"><?= h($dev['ministerio_nome']) ?></span>
                    <?php else: ?>
                    <span class="text-xs" style="color: var(--app-muted);">Geral</span>
                    <?php endif; ?>
                    <span class="text-xs" style="color: var(--app-muted);">
                        Criado <?= date('d/m/Y', strtotime($dev['created_at'])) ?> ·
                        Expira <?= date('d/m/Y', strtotime($dev['expira_at'])) ?>
                    </span>
                </div>
            </div>
            <button onclick="deleteDevocional(<?= (int)$dev['id'] ?>, this)" class="btn-danger flex-shrink-0 p-2">
                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
            </button>
        </div>
        <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div>

<script>
function toast(msg, ok = true) {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = 'fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ' + (ok ? 'bg-green-600' : 'bg-red-600');
    setTimeout(() => t.className = 'hidden', 3500);
}

async function api(url, body) {
    const r = await fetch(url, { method: 'POST', body: JSON.stringify(body) });
    return r.json();
}

async function saveConfig() {
    const d = await api('../api/live.php', {
        action:         'save_config',
        yt_channel_id:  document.getElementById('yt-channel').value.trim(),
        yt_api_key:     document.getElementById('yt-key').value.trim(),
        yt_playlist_id: document.getElementById('yt-playlist').value.trim(),
        spotify_url:    document.getElementById('spotify-url').value.trim(),
        cron_secret:    document.getElementById('cron-secret').value.trim(),
    });
    d.success ? toast('Configurações salvas!') : toast(d.error || 'Erro ao salvar.', false);
}

async function fetchYoutube() {
    const d = await api('../api/live.php', { action: 'fetch_youtube' });
    if (d.error) { toast(d.error, false); return; }
    const el = document.getElementById('live-status-text');
    if (d.live_ativa) {
        el.textContent = '🔴 Ao vivo — ' + d.video_id;
        el.style.color = '#ef4444';
        document.getElementById('live-video-id').value = d.video_id || '';
        toast('Live detectada: ' + d.video_id);
    } else {
        el.textContent = 'Offline';
        el.style.color = 'var(--app-muted)';
        toast('Nenhuma live ativa no YouTube agora.');
    }
}

async function activateLive() {
    const vid = document.getElementById('live-video-id').value.trim();
    if (!vid) { toast('Informe o ID ou URL do vídeo.', false); return; }
    const d = await api('../api/live.php', { action: 'activate', video_id: vid });
    if (d.success) {
        document.getElementById('live-status-text').textContent = '🔴 Ao vivo';
        document.getElementById('live-status-text').style.color = '#ef4444';
        toast('Live ativada!');
    } else {
        toast(d.error || 'Erro', false);
    }
}

async function deactivateLive() {
    if (!confirm('Encerrar a transmissão ao vivo?')) return;
    const d = await api('../api/live.php', { action: 'deactivate' });
    if (d.success) {
        document.getElementById('live-status-text').textContent = 'Offline';
        document.getElementById('live-status-text').style.color = 'var(--app-muted)';
        toast('Live encerrada.');
    } else {
        toast(d.error || 'Erro', false);
    }
}

async function sendNotification() {
    const d = await api('../api/live.php', { action: 'notify' });
    d.success
        ? toast('Notificação enviada para ' + d.sent + ' dispositivo(s)!')
        : toast(d.error || 'Erro', false);
}

async function addDevocional() {
    const titulo      = document.getElementById('dev-titulo').value.trim();
    const conteudo    = document.getElementById('dev-conteudo').value.trim();
    const mid         = parseInt(document.getElementById('dev-ministerio').value) || null;
    if (!titulo || !conteudo) { toast('Preencha título e conteúdo.', false); return; }

    const r = await fetch('../api/devocionais.php', {
        method: 'POST',
        body: JSON.stringify({ titulo, conteudo, ministerio_id: mid })
    });
    const d = await r.json();
    if (d.success) { toast('Devocional publicado!'); setTimeout(() => location.reload(), 800); }
    else toast(d.error || 'Erro', false);
}

async function deleteDevocional(id, btn) {
    if (!confirm('Excluir este devocional permanentemente?')) return;
    btn.disabled = true;
    const r = await fetch('../api/devocionais.php?id=' + id, { method: 'DELETE' });
    const d = await r.json();
    if (d.success) {
        toast('Devocional excluído.');
        document.getElementById('dev-' + id)?.remove();
    } else {
        toast(d.error || 'Erro', false);
        btn.disabled = false;
    }
}
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
