<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$user = require_admin();
$tema = get_tema();

$_is_super  = $user['login'] === 'HztDavi';
$_is_master = is_master_admin($user);
$_uid       = get_admin_unidade_id($user);

// Toggle módulo (só HztDavi)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle']) && $_is_super && csrf_validate()) {
    $novo = ((int)($tema['mod_comunidade'] ?? 0)) ? 0 : 1;
    db_execute('UPDATE tema_visual SET mod_comunidade = ? WHERE id = 1', [$novo]);
    $tema['mod_comunidade'] = $novo;
    header('Location: comunidade.php');
    exit;
}

// Pedidos para moderação
$_tab_units  = $_is_master ? db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC') : [];
$_tab_filter = $_is_master ? (int)($_SESSION['admin_unidade_filter'] ?? 0) : 0;
$_fuid       = $_tab_filter > 0 ? $_tab_filter : $_uid;

$pedidos = $_fuid === null
    ? db_query('SELECT p.id, p.user_id, p.texto, p.created_at, p.expira_at, u.nome_completo AS autor_nome,
                       (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id) AS orando_count,
                       un.nome AS unidade_nome
                  FROM pedidos_oracao p
                  INNER JOIN users u ON u.id = p.user_id
                  LEFT JOIN unidades un ON un.id = p.unidade_id
                 ORDER BY p.created_at DESC')
    : db_query('SELECT p.id, p.user_id, p.texto, p.created_at, p.expira_at, u.nome_completo AS autor_nome,
                       (SELECT COUNT(*) FROM pedidos_orando WHERE pedido_id = p.id) AS orando_count,
                       un.nome AS unidade_nome
                  FROM pedidos_oracao p
                  INNER JOIN users u ON u.id = p.user_id
                  LEFT JOIN unidades un ON un.id = p.unidade_id
                 WHERE p.unidade_id = ?
                 ORDER BY p.created_at DESC', [$_fuid]);

// Aniversariantes com data cadastrada
$aniversariantes = $_fuid === null
    ? db_query('SELECT id, nome_completo, data_aniversario FROM users WHERE data_aniversario IS NOT NULL ORDER BY MONTH(data_aniversario), DAY(data_aniversario)')
    : db_query('SELECT id, nome_completo, data_aniversario FROM users WHERE data_aniversario IS NOT NULL AND unidade_id = ? ORDER BY MONTH(data_aniversario), DAY(data_aniversario)', [$_fuid]);

$csrf         = csrf_token();
$page_title   = 'Comunidade — Painel Admin';
$page_label   = 'Comunidade';
$current_page = basename($_SERVER['PHP_SELF']);

include __DIR__ . '/_admin_open.php';
?>

<div class="px-4 sm:px-6 md:px-10 py-6 sm:py-8 max-w-5xl mx-auto">

    <!-- Header -->
    <div class="flex flex-wrap items-end justify-between gap-3 mb-6">
        <div>
            <div class="text-[11px] tracking-[0.25em] uppercase font-semibold" style="color: var(--app-primary);">Módulo</div>
            <h1 class="font-display text-3xl font-medium mt-1" style="color: var(--app-text);">Comunidade</h1>
            <p class="text-sm mt-1" style="color: var(--app-muted);">Mural de oração e aniversariantes.</p>
        </div>
        <?php if ($_is_super): ?>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="toggle" value="1">
            <button type="submit" class="<?= ($tema['mod_comunidade'] ?? 0) ? 'btn-danger' : 'btn-primary' ?>">
                <i data-lucide="<?= ($tema['mod_comunidade'] ?? 0) ? 'eye-off' : 'eye' ?>" class="w-4 h-4"></i>
                <?= ($tema['mod_comunidade'] ?? 0) ? 'Desativar módulo' : 'Ativar módulo' ?>
            </button>
        </form>
        <?php endif; ?>
    </div>

    <!-- Status do módulo -->
    <div class="admin-card p-4 mb-6 flex items-center gap-3">
        <?php if ($tema['mod_comunidade'] ?? 0): ?>
            <div class="w-2.5 h-2.5 rounded-full bg-green-500 flex-shrink-0"></div>
            <p class="text-sm font-medium" style="color: var(--app-text);">Módulo <strong>ativo</strong> — mural de oração e aniversariantes visíveis para todos os membros.</p>
        <?php else: ?>
            <div class="w-2.5 h-2.5 rounded-full bg-gray-400 flex-shrink-0"></div>
            <p class="text-sm font-medium" style="color: var(--app-muted);">Módulo <strong>inativo</strong> — não aparece para os membros.</p>
        <?php endif; ?>
    </div>

    <!-- Tabs de unidade (master admin) -->
    <?php if ($_is_master && count($_tab_units) > 1): ?>
    <div class="flex flex-wrap gap-2 mb-6">
        <a href="?admin_unit=0" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition-colors"
           style="<?= $_tab_filter === 0 ? 'background-color:var(--app-primary);color:var(--app-primary-text);' : 'background-color:var(--app-border);color:var(--app-muted);' ?>">
            <i data-lucide="layers" class="w-3.5 h-3.5"></i> Todas
        </a>
        <?php foreach ($_tab_units as $_au): ?>
        <a href="?admin_unit=<?= (int)$_au['id'] ?>" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold transition-colors"
           style="<?= $_tab_filter === (int)$_au['id'] ? 'background-color:var(--app-primary);color:var(--app-primary-text);' : 'background-color:var(--app-border);color:var(--app-muted);' ?>">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i> <?= h($_au['nome']) ?>
        </a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div id="toast" class="hidden fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs"></div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">

        <!-- Mural de Oração -->
        <div>
            <h2 class="font-display text-xl font-medium mb-3" style="color: var(--app-text);">
                Mural de Oração <span class="text-sm font-sans font-normal ml-1" style="color: var(--app-muted);"><?= count($pedidos) ?> pedido(s)</span>
            </h2>
            <?php if (empty($pedidos)): ?>
            <div class="admin-card p-6 text-center text-sm" style="color: var(--app-muted);">Nenhum pedido cadastrado.</div>
            <?php else: ?>
            <div class="space-y-3">
            <?php foreach ($pedidos as $p):
                $expirado = strtotime($p['expira_at']) < time();
            ?>
            <div class="admin-card p-4 <?= $expirado ? 'opacity-60' : '' ?>">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-xs font-semibold" style="color: var(--app-text);"><?= h($p['autor_nome']) ?></span>
                            <?php if ($expirado): ?>
                            <span class="text-[10px] font-bold px-1.5 py-0.5 rounded" style="background:#FEE2E2;color:#991B1B;">Expirado</span>
                            <?php endif; ?>
                            <?php if ($_fuid === null && !empty($p['unidade_nome'])): ?>
                            <span class="text-[10px] font-medium px-1.5 py-0.5 rounded" style="background:var(--app-border);color:var(--app-muted);"><?= h($p['unidade_nome']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm leading-relaxed" style="color: var(--app-muted);"><?= h($p['texto']) ?></p>
                        <div class="flex items-center gap-3 mt-2 text-xs" style="color: var(--app-muted);">
                            <span><?= format_date_br($p['created_at']) ?></span>
                            <span>🙏 <?= (int)$p['orando_count'] ?> orando</span>
                        </div>
                    </div>
                    <button onclick="deletePedido(<?= (int)$p['id'] ?>)" title="Excluir"
                            class="p-1.5 rounded-lg hover:bg-red-50 flex-shrink-0" style="color: var(--app-muted);">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Aniversariantes -->
        <div>
            <h2 class="font-display text-xl font-medium mb-3" style="color: var(--app-text);">
                Aniversariantes <span class="text-sm font-sans font-normal ml-1" style="color: var(--app-muted);"><?= count($aniversariantes) ?> com data</span>
            </h2>
            <?php if (empty($aniversariantes)): ?>
            <div class="admin-card p-6 text-center text-sm" style="color: var(--app-muted);">Nenhum membro com data de aniversário cadastrada.</div>
            <?php else: ?>
            <div class="admin-card overflow-hidden">
                <?php foreach ($aniversariantes as $idx => $a): ?>
                <div class="flex items-center gap-3 px-4 py-3 <?= $idx > 0 ? 'border-t' : '' ?>" style="border-color: var(--app-border);">
                    <span class="text-xl flex-shrink-0">🎂</span>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-semibold truncate" style="color: var(--app-text);"><?= h($a['nome_completo']) ?></p>
                        <p class="text-xs" style="color: var(--app-muted);"><?= date('d/m', strtotime($a['data_aniversario'])) ?></p>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<script>
const CSRF = '<?= h($csrf) ?>';

function showToast(msg, type = 'success') {
    const t = document.getElementById('toast');
    t.textContent = msg;
    t.className = `fixed bottom-5 right-5 z-[100] px-4 py-3 rounded-lg shadow-lg text-white text-sm font-medium max-w-xs ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
    t.classList.remove('hidden');
    setTimeout(() => t.classList.add('hidden'), 3000);
}

async function deletePedido(id) {
    if (!confirm('Excluir este pedido de oração?')) return;
    try {
        const r = await fetch(`../api/pedidos_oracao.php?id=${id}`, {
            method: 'DELETE',
            headers: { 'X-CSRF-TOKEN': CSRF },
        });
        const data = await r.json();
        if (!r.ok) throw new Error(data.error || 'Erro ao excluir.');
        showToast('Pedido excluído!');
        setTimeout(() => location.reload(), 600);
    } catch (e) {
        showToast(e.message, 'error');
    }
}
</script>

<?php include __DIR__ . '/_admin_close.php'; ?>
