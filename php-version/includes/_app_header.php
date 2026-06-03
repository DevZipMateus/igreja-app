<?php
/**
 * Partial — header + sidebar compartilhados para todas as páginas do app.
 * Espera $user (get_session_user ou require_membro resultado) e $tema (get_tema()).
 * Variáveis opcionais: $nome_exibido (fallback para APP_NAME), $_active_page (basename).
 */
if (!isset($_uid))        $_uid        = get_current_unidade_id();
if (!isset($_unidades))   $_unidades   = db_query('SELECT id, nome FROM unidades WHERE ativa = 1 ORDER BY id ASC');
if (!isset($nome_exibido)) $nome_exibido = $tema['nome_igreja'] ?? APP_NAME;

$_hdr_user_aniv = null;
if ($user && ($tema['mod_comunidade'] ?? 0)) {
    $r = db_row('SELECT data_aniversario FROM users WHERE id = ?', [$user['id']]);
    $_hdr_user_aniv = $r['data_aniversario'] ?? null;
}
?>
<style>
#sidebar-overlay { transition: background-color .28s ease; }
#sidebar { transition: transform .28s ease-out; }
.sidebar-link { transition: background-color .15s; border-radius: 10px; }
.sidebar-link:hover { background-color: color-mix(in srgb, var(--app-primary) 8%, transparent); }
.bottom-nav-link { color: var(--app-muted); transition: color .18s, background-color .18s; -webkit-tap-highlight-color: transparent; }
.bottom-nav-link.active { color: var(--app-primary); background-color: color-mix(in srgb, var(--app-primary) 12%, transparent); }
</style>

<!-- ═══ SIDEBAR ═══════════════════════════════════════════════════════════ -->
<div id="sidebar-overlay"
     class="fixed inset-0 z-[60] hidden"
     style="background-color: rgba(0,0,0,0);"
     onclick="closeSidebar()">
    <div id="sidebar"
         class="absolute left-0 top-0 bottom-0 w-72 flex flex-col shadow-2xl overflow-hidden"
         style="background-color: var(--app-card); transform: translateX(-100%);"
         onclick="event.stopPropagation()">

        <!-- Cabeçalho gradiente -->
        <div class="px-5 pt-6 pb-5 flex-shrink-0"
             style="background: linear-gradient(160deg, var(--app-primary), color-mix(in srgb, var(--app-primary) 65%, black));">
            <div class="flex items-center justify-between mb-5">
                <div class="flex items-center gap-2.5 min-w-0">
                    <?php if (!empty($tema['logo_url'])): ?>
                    <img src="<?= h($tema['logo_url']) ?>" alt="logo" class="w-8 h-8 rounded-lg object-contain flex-shrink-0" style="background:rgba(255,255,255,0.2);padding:2px;">
                    <?php else: ?>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background:rgba(255,255,255,0.2);">
                        <i data-lucide="church" class="w-4 h-4 text-white"></i>
                    </div>
                    <?php endif; ?>
                    <span class="font-display text-white text-base font-medium leading-tight truncate"><?= h($nome_exibido) ?></span>
                </div>
                <button onclick="closeSidebar()"
                        class="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                        style="background:rgba(255,255,255,0.15);color:white;">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <?php if ($user): ?>
            <div class="flex items-center gap-3">
                <?php if (!empty($user['foto_url'])): ?>
                    <img src="<?= h($user['foto_url']) ?>" alt="<?= h($user['nome']) ?>"
                         class="w-11 h-11 rounded-full object-cover flex-shrink-0"
                         style="box-shadow:0 0 0 2px rgba(255,255,255,0.3);">
                <?php else: ?>
                    <div class="w-11 h-11 rounded-full flex items-center justify-center font-bold text-base flex-shrink-0"
                         style="background:var(--app-accent);color:#1a1a1a;box-shadow:0 0 0 2px rgba(255,255,255,0.3);">
                        <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
                    </div>
                <?php endif; ?>
                <div class="min-w-0">
                    <p class="text-white font-semibold text-sm leading-tight truncate"><?= h($user['nome']) ?></p>
                    <p class="text-xs mt-0.5" style="color:rgba(255,255,255,0.6);">
                        <?= $user['role'] === 'admin_master' ? 'Administrador' : ($user['role'] === 'lider' ? 'Líder' : 'Membro') ?>
                    </p>
                </div>
            </div>
            <?php else: ?>
            <a href="login.php" class="flex items-center gap-2 text-sm" style="color:rgba(255,255,255,0.8);">
                <i data-lucide="log-in" class="w-4 h-4"></i> Entrar na conta
            </a>
            <?php endif; ?>
        </div>

        <!-- Conteúdo scrollável -->
        <div class="flex-1 overflow-y-auto">

            <!-- Navegação -->
            <div class="px-3 pt-4 pb-2">
                <p class="text-[10px] uppercase tracking-widest font-semibold px-3 mb-1" style="color:var(--app-muted);">Navegação</p>
                <a href="index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="home" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Início
                </a>
                <a href="eventos.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="calendar" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Eventos
                </a>
                <a href="pgms.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="users" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> PGMs
                </a>
                <?php if ($tema['mod_comunidade'] ?? 0): ?>
                <a href="oracao.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="hand-helping" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Oração
                </a>
                <a href="aniversariantes.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="cake" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Aniversários
                </a>
                <?php endif; ?>
                <a href="sobre.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="info" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Sobre
                </a>
            </div>

            <!-- Conteúdo -->
            <?php if ($tema['mod_conteudo'] ?? 0): ?>
            <div class="px-3 pt-3 pb-2 border-t" style="border-color:var(--app-border);">
                <p class="text-[10px] uppercase tracking-widest font-semibold px-3 mb-1" style="color:var(--app-muted);">Conteúdo</p>
                <a href="devocionais.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="book-open" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Devocionais
                </a>
                <a href="ao-vivo.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="radio" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Transmissão ao Vivo
                </a>
                <a href="sermoes.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="video" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Sermões
                </a>
                <a href="playlist.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="music-2" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Playlist
                </a>
            </div>
            <?php endif; ?>

            <!-- Minha Conta -->
            <?php if ($user): ?>
            <div class="px-3 pt-3 pb-2 border-t" style="border-color:var(--app-border);">
                <p class="text-[10px] uppercase tracking-widest font-semibold px-3 mb-1" style="color:var(--app-muted);">Minha Conta</p>
                <?php if ($user['role'] === 'admin_master'): ?>
                <a href="painel/index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="layout-dashboard" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Painel Admin
                </a>
                <?php endif; ?>
                <?php if (in_array($user['role'], ['lider', 'admin_master'])): ?>
                <a href="lider/index.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="shield-check" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Área Líder
                </a>
                <?php endif; ?>
                <a href="minha-foto.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="camera" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Minha Foto
                </a>
                <a href="trocar-senha.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                    <i data-lucide="key-round" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Minha Conta
                </a>
                <button id="btn-install-app" onclick="triggerInstall()"
                        style="display:none;color:var(--app-text);"
                        class="sidebar-link w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-left">
                    <i data-lucide="download" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Baixar App
                </button>
                <?php if ($_hdr_user_aniv !== null || ($tema['mod_comunidade'] ?? 0)): ?>
                <div class="px-3 pt-2 pb-1">
                    <p class="text-xs font-semibold mb-2" style="color:var(--app-muted);">Meu Aniversário</p>
                    <div class="flex items-center gap-2">
                        <input type="date" id="aniv-input"
                               value="<?= h($_hdr_user_aniv ?? '') ?>"
                               class="text-xs rounded-lg border px-2 py-1.5 flex-1 min-w-0"
                               style="background:var(--app-card);border-color:var(--app-border);color:var(--app-text);">
                        <button onclick="saveAniversario()"
                                class="text-xs font-semibold px-3 py-1.5 rounded-lg flex-shrink-0"
                                style="background:var(--app-primary);color:var(--app-primary-text);">Salvar</button>
                    </div>
                    <p id="aniv-msg" class="text-[10px] mt-1 min-h-[1rem]" style="color:var(--app-muted);"></p>
                </div>
                <?php endif; ?>
                <?php if (count($_unidades) > 1): ?>
                <div class="px-3 pt-2 pb-1">
                    <p class="text-xs font-semibold mb-1.5" style="color:var(--app-muted);">Unidade</p>
                    <div class="flex flex-col gap-0.5">
                        <?php foreach ($_unidades as $_u): ?>
                        <a href="index.php?unidade=<?= (int)$_u['id'] ?>"
                           class="text-xs px-2 py-1.5 rounded-lg"
                           style="<?= $_u['id'] == $_uid ? 'background-color:color-mix(in srgb,var(--app-primary) 12%,transparent);color:var(--app-primary);font-weight:600;' : 'color:var(--app-text);' ?>">
                            <?= $_u['id'] == $_uid ? '✓ ' : '' ?><?= h($_u['nome']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>

        <!-- Rodapé -->
        <div class="px-3 py-3 border-t flex-shrink-0" style="border-color:var(--app-border);">
            <?php if ($user): ?>
            <a href="logout.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-red-600">
                <i data-lucide="log-out" class="w-4 h-4 flex-shrink-0"></i> Sair
            </a>
            <?php else: ?>
            <a href="login.php" class="sidebar-link flex items-center gap-3 px-3 py-2.5 text-sm font-medium" style="color:var(--app-text);">
                <i data-lucide="log-in" class="w-4 h-4 flex-shrink-0" style="color:var(--app-primary);"></i> Entrar
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- ═══ HEADER ════════════════════════════════════════════════════════════ -->
<header class="sticky top-0 z-40 border-b" style="background-color:var(--app-header);border-color:color-mix(in srgb,var(--app-header) 80%,black);">
    <div class="max-w-screen-2xl mx-auto px-4 sm:px-6">
        <div class="flex items-center justify-between h-16 sm:h-[68px]">

            <!-- Logo + nome -->
            <a href="index.php" class="flex items-center gap-3 min-w-0">
                <?php if (!empty($tema['logo_url'])): ?>
                    <div class="w-11 h-11 flex-shrink-0 rounded-xl overflow-hidden shadow-sm">
                        <img src="<?= h($tema['logo_url']) ?>" alt="<?= h($nome_exibido) ?>" class="w-full h-full object-cover">
                    </div>
                <?php else: ?>
                    <div class="w-11 h-11 flex-shrink-0 rounded-xl flex items-center justify-center bg-white/95 shadow-sm">
                        <i data-lucide="church" class="w-5 h-5" style="color:var(--app-primary);"></i>
                    </div>
                <?php endif; ?>
                <?php if (!empty($tema['exibir_nome']) && $nome_exibido): ?>
                <div class="leading-none min-w-0">
                    <div class="font-display text-lg sm:text-xl font-medium truncate" style="color:var(--app-header-text);">
                        <?= h($nome_exibido) ?>
                    </div>
                    <div class="hidden sm:block text-[10px] tracking-[0.2em] uppercase mt-1.5 opacity-70" style="color:var(--app-header-text);">
                        Igreja · Família
                    </div>
                </div>
                <?php endif; ?>
            </a>

            <!-- Nav desktop -->
            <nav class="hidden md:flex items-center gap-0.5 mx-4">
                <a href="eventos.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color:var(--app-header-text);">
                    <i data-lucide="calendar" class="w-4 h-4"></i> Eventos
                </a>
                <a href="pgms.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color:var(--app-header-text);">
                    <i data-lucide="users" class="w-4 h-4"></i> PGMs
                </a>
                <?php if ($tema['mod_comunidade'] ?? 0): ?>
                <a href="oracao.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color:var(--app-header-text);">
                    <i data-lucide="hand-helping" class="w-4 h-4"></i> Oração
                </a>
                <a href="aniversariantes.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color:var(--app-header-text);">
                    <i data-lucide="cake" class="w-4 h-4"></i> Aniversários
                </a>
                <?php else: ?>
                <a href="sobre.php" class="flex items-center gap-1.5 px-3 py-2 rounded-lg text-sm font-medium transition-colors hover:bg-white/15" style="color:var(--app-header-text);">
                    <i data-lucide="info" class="w-4 h-4"></i> Sobre
                </a>
                <?php endif; ?>
            </nav>

            <!-- Botão usuário ou entrar -->
            <?php if ($user): ?>
            <button onclick="openSidebar()"
                    class="flex items-center gap-1.5 bg-white/15 hover:bg-white/25 active:scale-95 px-2 py-1.5 rounded-full transition-all"
                    style="color:var(--app-header-text);">
                <?php if (!empty($user['foto_url'])): ?>
                    <img src="<?= h($user['foto_url']) ?>" alt="" class="w-8 h-8 rounded-full object-cover ring-2 ring-white/40">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-bold ring-2 ring-white/40"
                         style="background-color:var(--app-accent);color:#1a1a1a;">
                        <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
                    </div>
                <?php endif; ?>
                <i data-lucide="menu" class="w-4 h-4"></i>
            </button>
            <?php else: ?>
            <a href="login.php"
               class="inline-flex items-center gap-1.5 text-sm font-semibold px-4 sm:px-5 py-2 sm:py-2.5 rounded-full transition-all active:scale-95"
               style="background-color:var(--app-accent);color:#1A1A1A;">
                <i data-lucide="log-in" class="w-4 h-4"></i> Entrar
            </a>
            <?php endif; ?>
        </div>
    </div>
</header>
