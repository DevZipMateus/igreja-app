<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Already logged in → redirect to home
$user = get_session_user();
if ($user) {
    header('Location: index.php');
    exit;
}

$tema = get_tema();

// WhatsApp para o botão do login
// Prioridade: pagina_sobre.whatsapp → unidades.whatsapp → pagina_sobre.telefone
$_wpp_link = null;
try {
    $_uid_login  = get_current_unidade_id();
    $_unit_data  = db_row('SELECT nome, whatsapp FROM unidades WHERE id = ? AND ativa = 1', [$_uid_login]);
    $_sobre_row  = db_row('SELECT whatsapp, telefone FROM pagina_sobre WHERE unidade_id = ?', [$_uid_login]);
    $_wpp_raw    = preg_replace('/\D/', '', $_sobre_row['whatsapp'] ?? '');
    if (empty($_wpp_raw)) $_wpp_raw = preg_replace('/\D/', '', $_unit_data['whatsapp'] ?? '');
    if (empty($_wpp_raw)) $_wpp_raw = preg_replace('/\D/', '', $_sobre_row['telefone'] ?? '');
    if (!empty($_wpp_raw)) {
        $_wpp_nome = $_unit_data['nome'] ?? ($tema['nome_igreja'] ?? 'da igreja');
        $_wpp_text = urlencode("Olá, gostaria de solicitar um login de membro do app {$_wpp_nome}.");
        $_wpp_link = "https://wa.me/{$_wpp_raw}?text={$_wpp_text}";
    }
} catch (\Throwable $_e) {}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --font-display: 'Spectral', 'Georgia', serif;
            --font-body: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        body { font-family: var(--font-body); -webkit-font-smoothing: antialiased; }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }

        /* Login background: imagem do tema, ou gradiente verde rico se não tiver */
        .login-bg {
            background-image: var(--app-login-bg);
            background-color: var(--app-login-bg-color);
            background-size: cover;
            background-position: center;
            position: relative;
        }
        /* Texturinha sutil de pontos dourados quando não há imagem */
        .login-bg::before {
            content: '';
            position: absolute; inset: 0;
            opacity: 0.07;
            background-image:
              radial-gradient(circle at 20% 30%, var(--app-accent) 1px, transparent 2px),
              radial-gradient(circle at 80% 70%, var(--app-accent) 1px, transparent 2px),
              radial-gradient(circle at 50% 50%, var(--app-accent) 1px, transparent 2px);
            background-size: 120px 120px, 90px 90px, 150px 150px;
            pointer-events: none;
        }
        /* Vinheta radial pra dar profundidade */
        .login-bg::after {
            content: '';
            position: absolute; inset: 0;
            background: radial-gradient(circle at 50% 40%, transparent 0%, transparent 50%, rgba(0,0,0,0.25) 100%);
            pointer-events: none;
        }

        /* Inputs: focus ring usando primary do tema */
        .input-themed { transition: border-color .15s, box-shadow .15s; }
        .input-themed:focus { outline: none; border-color: var(--app-primary); box-shadow: 0 0 0 3px color-mix(in srgb, var(--app-primary) 18%, transparent); }

        /* Botão primário com brilho sutil ao hover */
        .btn-primary { background-color: var(--app-primary); color: var(--app-primary-text); transition: opacity .15s, transform .12s; }
        .btn-primary:hover { opacity: 0.92; }
        .btn-primary:active { transform: scale(0.98); }
    </style>

</head>
<body class="min-h-screen flex items-center justify-center p-4 sm:p-6 login-bg">

    <div class="w-full max-w-sm relative z-10">

        <!-- Logo / título -->
        <div class="text-center mb-7">
            <div class="inline-flex items-center justify-center w-20 h-20 sm:w-[88px] sm:h-[88px] rounded-3xl mb-5 overflow-hidden shadow-2xl"
                 style="background-color: #fff;">
                <?php if (!empty($tema['logo_url'])): ?>
                    <img src="<?= h($tema['logo_url']) ?>" alt="logo" class="w-full h-full object-contain p-2">
                <?php else: ?>
                    <i data-lucide="church" class="w-10 h-10" style="color: var(--app-primary);"></i>
                <?php endif; ?>
            </div>
            <h1 class="font-display text-3xl sm:text-[34px] font-medium text-white drop-shadow">
                <?= h($tema['nome_igreja'] ?? APP_NAME) ?>
            </h1>
            <p class="text-white/80 text-sm mt-1.5 tracking-wide">Faça login para continuar</p>
        </div>

        <!-- Card do formulário -->
        <div class="rounded-2xl shadow-2xl p-6 sm:p-7"
             style="background-color: var(--app-card); color: var(--app-text);">
            <form id="login-form" class="space-y-4" novalidate>
                <?= csrf_field() ?>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] font-semibold mb-1.5"
                           style="color: var(--app-muted);" for="login">
                        Login
                    </label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        required
                        autocomplete="username"
                        placeholder="Seu login"
                        class="input-themed w-full rounded-xl px-3.5 py-2.5 text-[15px]"
                        style="border: 1px solid var(--app-border); background-color: color-mix(in srgb, var(--app-bg) 40%, var(--app-card) 60%); color: var(--app-text);"
                    >
                </div>

                <div>
                    <label class="block text-[11px] uppercase tracking-[0.12em] font-semibold mb-1.5"
                           style="color: var(--app-muted);" for="senha">
                        Senha
                    </label>
                    <div class="relative">
                        <input
                            id="senha"
                            name="senha"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Sua senha"
                            class="input-themed w-full rounded-xl px-3.5 py-2.5 pr-10 text-[15px]"
                            style="border: 1px solid var(--app-border); background-color: color-mix(in srgb, var(--app-bg) 40%, var(--app-card) 60%); color: var(--app-text);"
                        >
                        <button
                            type="button"
                            id="toggle-senha"
                            aria-label="Mostrar/ocultar senha"
                            class="absolute right-3 top-1/2 -translate-y-1/2 hover:opacity-80 p-0.5"
                            style="color: var(--app-muted);"
                        >
                            <i data-lucide="eye" id="icon-eye" class="w-4 h-4"></i>
                            <i data-lucide="eye-off" id="icon-eye-off" class="w-4 h-4 hidden"></i>
                        </button>
                    </div>
                </div>

                <!-- Erro -->
                <div id="error-msg" class="hidden rounded-xl px-3.5 py-2.5 text-sm"
                     style="background-color: color-mix(in srgb, #DC2626 8%, transparent); border: 1px solid color-mix(in srgb, #DC2626 28%, transparent); color: #B91C1C;"></div>

                <button
                    type="submit"
                    id="btn-submit"
                    class="btn-primary w-full flex items-center justify-center gap-2 rounded-xl px-4 py-3 font-semibold text-sm mt-1"
                >
                    <span id="btn-label" class="flex items-center gap-2">
                        <i data-lucide="log-in" class="w-4 h-4"></i>
                        Entrar
                    </span>
                    <span id="btn-loading" class="hidden items-center gap-2">
                        <svg class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Entrando...
                    </span>
                </button>
            </form>
        </div>

        <!-- WhatsApp -->
        <?php if ($_wpp_link): ?>
        <a
            href="<?= h($_wpp_link) ?>"
            target="_blank"
            rel="noopener"
            class="mt-4 flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-semibold rounded-xl py-3 px-4 shadow-lg transition-colors"
        >
            <i data-lucide="message-circle" class="w-5 h-5"></i>
            <span class="text-sm">Não tem login? Solicite no WhatsApp</span>
        </a>
        <?php endif; ?>

        <div class="text-center mt-5">
            <a href="index.php" class="text-white/75 hover:text-white text-sm transition-colors inline-flex items-center gap-1.5">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i>
                Voltar para home
            </a>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        lucide.createIcons();

        const CSRF = '<?= csrf_token() ?>';

        // Show/hide senha
        const senhaInput = document.getElementById('senha');
        const toggleBtn  = document.getElementById('toggle-senha');
        const iconEye    = document.getElementById('icon-eye');
        const iconEyeOff = document.getElementById('icon-eye-off');

        toggleBtn.addEventListener('click', () => {
            const show = senhaInput.type === 'password';
            senhaInput.type = show ? 'text' : 'password';
            iconEye.classList.toggle('hidden', show);
            iconEyeOff.classList.toggle('hidden', !show);
        });

        // Form submit
        document.getElementById('login-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            const login = document.getElementById('login').value.trim();
            const senha = document.getElementById('senha').value;
            const errDiv = document.getElementById('error-msg');
            const btnLabel   = document.getElementById('btn-label');
            const btnLoading = document.getElementById('btn-loading');
            const btnSubmit  = document.getElementById('btn-submit');

            errDiv.classList.add('hidden');
            errDiv.textContent = '';
            btnLabel.classList.add('hidden');
            btnLoading.classList.remove('hidden');
            btnLoading.style.display = 'flex';
            btnSubmit.disabled = true;

            try {
                const res = await fetch('api/auth_login.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF,
                    },
                    body: JSON.stringify({ login, senha }),
                });

                const data = await res.json();

                if (!res.ok) {
                    errDiv.textContent = data.error || 'Erro ao fazer login.';
                    errDiv.classList.remove('hidden');
                    return;
                }

                window.location.href = 'index.php';
            } catch {
                errDiv.textContent = 'Erro de conexão. Tente novamente.';
                errDiv.classList.remove('hidden');
            } finally {
                btnLabel.classList.remove('hidden');
                btnLoading.classList.add('hidden');
                btnSubmit.disabled = false;
            }
        });
    </script>
</body>
</html>
