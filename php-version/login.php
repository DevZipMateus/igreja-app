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
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 bg-cover bg-center"
      style="background-image: var(--app-login-bg); background-color: var(--app-login-bg-color);">

    <div class="w-full max-w-sm">

        <!-- Logo / título -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-white/10 rounded-2xl mb-4 overflow-hidden">
                <?php if (!empty($tema['logo_url'])): ?>
                    <img src="<?= h($tema['logo_url']) ?>" alt="logo" class="w-full h-full object-contain p-2">
                <?php else: ?>
                    <i data-lucide="church" class="w-10 h-10 text-white"></i>
                <?php endif; ?>
            </div>
            <h1 class="text-2xl font-bold text-white"><?= h($tema['nome_igreja'] ?? APP_NAME) ?></h1>
            <p class="text-white/70 text-sm mt-1">Faça login para continuar</p>
        </div>

        <!-- Card do formulário -->
        <div class="bg-white rounded-2xl shadow-2xl p-6">
            <form id="login-form" class="space-y-4" novalidate>
                <?= csrf_field() ?>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="login">
                        Login
                    </label>
                    <input
                        id="login"
                        name="login"
                        type="text"
                        required
                        autocomplete="username"
                        placeholder="Seu login"
                        class="w-full border border-slate-300 rounded-lg px-3 py-2 text-base text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                        style="--tw-ring-color: var(--app-primary);"
                    >
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="senha">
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
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 pr-10 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                            style="--tw-ring-color: var(--app-primary);"
                        >
                        <button
                            type="button"
                            id="toggle-senha"
                            aria-label="Mostrar/ocultar senha"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600"
                        >
                            <i data-lucide="eye" id="icon-eye" class="w-4 h-4"></i>
                            <i data-lucide="eye-off" id="icon-eye-off" class="w-4 h-4 hidden"></i>
                        </button>
                    </div>
                </div>

                <!-- Erro -->
                <div id="error-msg" class="hidden bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600"></div>

                <button
                    type="submit"
                    id="btn-submit"
                    class="w-full flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 font-semibold text-sm transition-opacity"
                    style="background-color: var(--app-primary); color: var(--app-primary-text);"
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
        <a
            href="https://wa.me/555597046505?text=Ol%C3%A1%2C%20gostaria%20de%20solicitar%20um%20login%20de%20membro%20do%20app%20da%20igreja."
            target="_blank"
            rel="noopener"
            class="mt-4 flex items-center justify-center gap-2 bg-emerald-500 hover:bg-emerald-600 active:bg-emerald-700 text-white font-semibold rounded-xl py-3 px-4 shadow-lg transition-colors"
        >
            <i data-lucide="message-circle" class="w-5 h-5"></i>
            <span class="text-sm">Não tem login? Solicite no WhatsApp</span>
        </a>

        <div class="text-center mt-4">
            <a href="index.php" class="text-white/70 hover:text-white text-sm transition-colors">
                &larr; Voltar para home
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
