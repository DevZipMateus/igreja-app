<?php
require_once __DIR__ . '/includes/functions.php';

$tema       = get_tema();
$nome       = $tema['nome_igreja'] ?? 'Igreja';
$primary    = $tema['primary_color'] ?? '#1D4ED8';
$primary_tx = $tema['primary_text']  ?? '#FFFFFF';
$logo       = $tema['logo_url']      ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Instalar App — <?= h($nome) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script>
        window._deferredInstall = null;
        window.addEventListener('beforeinstallprompt', function(e) {
            e.preventDefault();
            window._deferredInstall = e;
            var btn = document.getElementById('btn-android');
            var hint = document.getElementById('android-hint');
            if (btn) btn.classList.remove('hidden');
            if (hint) hint.classList.add('hidden');
        });
        window.addEventListener('appinstalled', function() {
            showInstalled();
        });
    </script>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: <?= h($tema['bg'] ?? '#F8FAFC') ?>;
            color: <?= h($tema['text_color'] ?? '#1E293B') ?>;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 32px 16px 160px;
        }

        .card {
            background: <?= h($tema['card'] ?? '#FFFFFF') ?>;
            border: 1px solid <?= h($tema['border_color'] ?? '#E2E8F0') ?>;
            border-radius: 24px;
            padding: 36px 28px 32px;
            max-width: 380px;
            width: 100%;
            text-align: center;
            box-shadow: 0 4px 32px rgba(0,0,0,0.08);
        }

        .logo-wrap {
            width: 96px; height: 96px;
            border-radius: 24px;
            background: <?= h($primary) ?>;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 20px;
            overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.15);
        }
        .logo-wrap img { width: 100%; height: 100%; object-fit: cover; }
        .logo-wrap .cross { width: 48px; height: 48px; position: relative; }
        .logo-wrap .cross::before,
        .logo-wrap .cross::after {
            content: ''; position: absolute;
            background: <?= h($primary_tx) ?>; border-radius: 3px;
        }
        .logo-wrap .cross::before { width: 9px; height: 48px; left: 50%; transform: translateX(-50%); }
        .logo-wrap .cross::after  { width: 48px; height: 9px; top: 30%; transform: translateY(-50%); }

        .badge {
            display: inline-block;
            padding: 4px 12px; border-radius: 20px;
            background: color-mix(in srgb, <?= h($primary) ?> 13%, transparent);
            color: <?= h($primary) ?>;
            font-size: 12px; font-weight: 600; letter-spacing: 0.03em;
            margin-bottom: 14px;
        }

        h1 { font-size: 24px; font-weight: 800; margin-bottom: 8px; letter-spacing: -0.02em; }

        .subtitle {
            font-size: 14px;
            color: <?= h($tema['text_muted'] ?? '#64748B') ?>;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .btn {
            display: flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 16px 20px;
            border-radius: 14px;
            font-size: 16px; font-weight: 700;
            border: none; cursor: pointer;
            background: <?= h($primary) ?>;
            color: <?= h($primary_tx) ?>;
            text-decoration: none;
            transition: transform 0.1s, opacity 0.15s;
            -webkit-tap-highlight-color: transparent;
        }
        .btn:active { transform: scale(0.97); opacity: 0.9; }

        .hidden { display: none !important; }

        /* Steps (Android fallback + iOS dentro do card) */
        .steps { text-align: left; margin: 0 0 8px; }
        .step {
            display: flex; align-items: flex-start; gap: 14px;
            padding: 13px 0;
            border-bottom: 1px solid <?= h($tema['border_color'] ?? '#E2E8F0') ?>;
        }
        .step:last-child { border-bottom: none; }
        .step-num {
            min-width: 30px; height: 30px; border-radius: 50%;
            background: <?= h($primary) ?>; color: <?= h($primary_tx) ?>;
            font-size: 13px; font-weight: 700;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .step-body { padding-top: 5px; }
        .step-body strong { display: block; font-size: 14px; font-weight: 600; line-height: 1.3; }
        .step-body span { font-size: 13px; color: <?= h($tema['text_muted'] ?? '#64748B') ?>; margin-top: 2px; display: block; }

        .note {
            font-size: 12px; color: <?= h($tema['text_muted'] ?? '#64748B') ?>;
            margin-top: 16px; line-height: 1.5;
        }
        .note strong { color: <?= h($tema['text_color'] ?? '#1E293B') ?>; }

        /* iOS bottom arrow overlay */
        #ios-arrow {
            position: fixed;
            bottom: 0; left: 0; right: 0;
            display: flex; flex-direction: column; align-items: center;
            padding: 16px 20px 32px;
            background: <?= h($primary) ?>;
            border-radius: 20px 20px 0 0;
            z-index: 100;
            box-shadow: 0 -4px 24px rgba(0,0,0,0.18);
        }
        #ios-arrow .arrow-label {
            font-size: 15px; font-weight: 700;
            color: <?= h($primary_tx) ?>;
            margin-bottom: 6px;
            text-align: center;
            line-height: 1.4;
        }
        #ios-arrow .arrow-label span {
            font-size: 13px; font-weight: 400;
            opacity: 0.85; display: block; margin-top: 2px;
        }
        #ios-arrow .arrow-icon {
            font-size: 28px;
            color: <?= h($primary_tx) ?>;
            animation: bounce-down 1.2s ease-in-out infinite;
        }
        @keyframes bounce-down {
            0%, 100% { transform: translateY(0); }
            50%       { transform: translateY(8px); }
        }

        /* Installed state */
        .check-circle {
            width: 68px; height: 68px; border-radius: 50%;
            background: #D1FAE5; color: #065F46;
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 18px;
            font-size: 30px;
        }
    </style>
</head>
<body>

<!-- iOS: seta animada apontando para o botão de compartilhar -->
<div id="ios-arrow" class="hidden">
    <div class="arrow-label">
        Toque no botão de compartilhar
        <span>depois escolha "Adicionar à Tela de Início"</span>
    </div>
    <div class="arrow-icon">↓</div>
</div>

<div class="card">

    <!-- Logo -->
    <div class="logo-wrap">
        <?php if ($logo): ?>
            <img src="<?= h($logo) ?>" alt="Logo">
        <?php else: ?>
            <div class="cross"></div>
        <?php endif; ?>
    </div>

    <!-- App instalado -->
    <div id="installed-msg" class="hidden">
        <div class="check-circle">✓</div>
        <h1>App instalado!</h1>
        <p class="subtitle">Procure o ícone na sua tela inicial e abra para fazer login.</p>
        <a href="/" class="btn">Abrir o App</a>
    </div>

    <!-- Conteúdo principal -->
    <div id="install-content">

        <span class="badge" id="device-badge">App</span>
        <h1><?= h($nome) ?></h1>
        <p class="subtitle">Instale o app no celular para acessar rapidamente e receber notificações.</p>

        <!-- Android -->
        <div id="android-section" class="hidden">
            <button id="btn-android" class="btn hidden" onclick="installAndroid()">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Instalar no celular
            </button>
            <div id="android-hint">
                <div class="steps" style="margin-top: 8px;">
                    <div class="step">
                        <div class="step-num">1</div>
                        <div class="step-body">
                            <strong>Abra o menu do Chrome</strong>
                            <span>Toque nos 3 pontinhos ⋮ no canto superior direito</span>
                        </div>
                    </div>
                    <div class="step">
                        <div class="step-num">2</div>
                        <div class="step-body">
                            <strong>Toque em "Adicionar à tela inicial"</strong>
                            <span>Ou "Instalar aplicativo"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- iOS: passos resumidos no card + seta em baixo -->
        <div id="ios-section" class="hidden">
            <div class="steps">
                <div class="step">
                    <div class="step-num">1</div>
                    <div class="step-body">
                        <strong>Toque em compartilhar <span style="font-size:15px;">⬆</span></strong>
                        <span>Botão na barra inferior do Safari</span>
                    </div>
                </div>
                <div class="step">
                    <div class="step-num">2</div>
                    <div class="step-body">
                        <strong>Toque em "Adicionar à Tela de Início"</strong>
                        <span>Role a lista de opções para encontrar</span>
                    </div>
                </div>
                <div class="step">
                    <div class="step-num">3</div>
                    <div class="step-body">
                        <strong>Confirme tocando em "Adicionar"</strong>
                        <span>O ícone aparecerá na sua tela inicial</span>
                    </div>
                </div>
            </div>
            <p id="ios-not-safari" class="note hidden">
                Abra este link no <strong>Safari</strong> para conseguir instalar o app.
            </p>
        </div>

        <!-- Desktop -->
        <div id="desktop-section" class="hidden">
            <p class="subtitle" style="margin-bottom: 20px;">Abra este link no celular para instalar o app.</p>
            <a href="/" class="btn">Acessar pelo navegador</a>
        </div>

        <!-- Já instalado como PWA -->
        <div id="standalone-section" class="hidden">
            <div class="check-circle">✓</div>
            <p class="subtitle">O app já está instalado no seu celular!</p>
            <a href="/" class="btn">Abrir o App</a>
        </div>

    </div>

</div>

<script>
(function() {
    var ua         = navigator.userAgent;
    var isIOS      = /iPhone|iPad|iPod/i.test(ua);
    var isAndroid  = /Android/i.test(ua);
    var isSafari   = /Safari/i.test(ua) && !/CriOS|FxiOS|OPiOS|EdgiOS/i.test(ua);
    var isStandalone = window.navigator.standalone === true
                    || window.matchMedia('(display-mode: standalone)').matches;
    var badge = document.getElementById('device-badge');

    if (isStandalone) {
        showInstalled();
        return;
    }

    if (isIOS) {
        document.getElementById('ios-section').classList.remove('hidden');
        if (badge) badge.textContent = 'iPhone / iPad';

        if (isSafari) {
            // Mostra a seta animada apontando para o botão de compartilhar
            document.getElementById('ios-arrow').classList.remove('hidden');
        } else {
            // Não é Safari: mostra aviso
            document.getElementById('ios-not-safari').classList.remove('hidden');
        }
    } else if (isAndroid) {
        document.getElementById('android-section').classList.remove('hidden');
        if (badge) badge.textContent = 'Android';

        if (window._deferredInstall) {
            document.getElementById('btn-android').classList.remove('hidden');
            document.getElementById('android-hint').classList.add('hidden');
        }

        setTimeout(function() {
            var btn = document.getElementById('btn-android');
            if (btn && btn.classList.contains('hidden')) {
                document.getElementById('android-hint').classList.remove('hidden');
            }
        }, 2500);
    } else {
        document.getElementById('desktop-section').classList.remove('hidden');
        if (badge) badge.textContent = 'Desktop';
    }
})();

function showInstalled() {
    document.getElementById('installed-msg').classList.remove('hidden');
    document.getElementById('install-content').classList.add('hidden');
    var arrow = document.getElementById('ios-arrow');
    if (arrow) arrow.classList.add('hidden');
}

function installAndroid() {
    if (!window._deferredInstall) return;
    window._deferredInstall.prompt();
    window._deferredInstall.userChoice.then(function(r) {
        if (r.outcome === 'accepted') showInstalled();
        window._deferredInstall = null;
    });
}
</script>

</body>
</html>
