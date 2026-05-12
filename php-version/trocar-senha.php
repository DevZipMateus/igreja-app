<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$tema = get_tema();

$isPrimeiroAcesso = !empty($user['primeiro_acesso']);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trocar Senha — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4"
      style="background: linear-gradient(135deg, color-mix(in srgb, var(--app-primary) 90%, black), color-mix(in srgb, var(--app-primary) 60%, black));">

    <div class="w-full max-w-sm">

        <!-- Ícone e título -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-2xl mb-4">
                <i data-lucide="key-round" class="w-8 h-8 text-white"></i>
            </div>
            <h1 class="text-2xl font-bold text-white">Trocar Senha</h1>
            <p class="text-white/70 text-sm mt-1">Por segurança, defina sua senha pessoal</p>
        </div>

        <!-- Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-6">

            <!-- Sucesso (oculto por padrão) -->
            <div id="success-screen" class="hidden text-center py-4">
                <i data-lucide="check-circle" class="w-12 h-12 text-green-500 mx-auto mb-3"></i>
                <p class="text-slate-700 font-semibold">Senha alterada com sucesso!</p>
                <p class="text-slate-400 text-sm mt-1">Redirecionando...</p>
            </div>

            <!-- Formulário -->
            <form id="troca-form" class="space-y-4" novalidate>
                <?= csrf_field() ?>

                <?php if ($isPrimeiroAcesso): ?>
                <div class="bg-amber-50 border border-amber-200 rounded-lg px-3 py-2 text-sm text-amber-700">
                    Este é seu primeiro acesso. Crie uma senha pessoal para continuar.
                </div>
                <?php endif; ?>

                <!-- Campo senha atual -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="senha_atual">
                        Senha atual *
                    </label>
                    <div class="relative">
                        <input
                            id="senha_atual"
                            name="senha_atual"
                            type="password"
                            required
                            autocomplete="current-password"
                            placeholder="Sua senha atual"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 pr-10 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                        >
                        <button type="button" class="toggle-pwd absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" data-target="senha_atual">
                            <i data-lucide="eye" class="w-4 h-4 icon-eye"></i>
                            <i data-lucide="eye-off" class="w-4 h-4 icon-eye-off hidden"></i>
                        </button>
                    </div>
                </div>

                <!-- Nova senha -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="nova_senha">
                        Nova senha *
                    </label>
                    <div class="relative">
                        <input
                            id="nova_senha"
                            name="nova_senha"
                            type="password"
                            required
                            minlength="6"
                            autocomplete="new-password"
                            placeholder="Mínimo 6 caracteres"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 pr-10 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                        >
                        <button type="button" class="toggle-pwd absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" data-target="nova_senha">
                            <i data-lucide="eye" class="w-4 h-4 icon-eye"></i>
                            <i data-lucide="eye-off" class="w-4 h-4 icon-eye-off hidden"></i>
                        </button>
                    </div>
                </div>

                <!-- Confirmar nova senha -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="confirmar_senha">
                        Confirmar nova senha *
                    </label>
                    <div class="relative">
                        <input
                            id="confirmar_senha"
                            name="confirmar_senha"
                            type="password"
                            required
                            autocomplete="new-password"
                            placeholder="Repita a senha"
                            class="w-full border border-slate-300 rounded-lg px-3 py-2 pr-10 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:border-transparent"
                        >
                        <button type="button" class="toggle-pwd absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" data-target="confirmar_senha">
                            <i data-lucide="eye" class="w-4 h-4 icon-eye"></i>
                            <i data-lucide="eye-off" class="w-4 h-4 icon-eye-off hidden"></i>
                        </button>
                    </div>
                </div>

                <!-- Mensagem de erro -->
                <div id="error-msg" class="hidden bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600"></div>

                <!-- Botão submit -->
                <button
                    type="submit"
                    id="btn-submit"
                    class="w-full flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 font-semibold text-sm transition-opacity"
                    style="background-color: var(--app-primary); color: var(--app-primary-text);"
                >
                    <span id="btn-label">Definir nova senha</span>
                    <span id="btn-loading" class="hidden items-center gap-2">
                        <svg class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Salvando...
                    </span>
                </button>

                <a href="index.php"
                   class="block text-center text-sm text-slate-500 hover:text-slate-700 mt-2 transition-colors">
                    Cancelar
                </a>
            </form>

        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        lucide.createIcons();

        const CSRF = '<?= csrf_token() ?>';

        // ── Show/hide senha toggles ──────────────────────────────────────────
        document.querySelectorAll('.toggle-pwd').forEach(btn => {
            btn.addEventListener('click', () => {
                const targetId = btn.dataset.target;
                const input    = document.getElementById(targetId);
                const eyeIcon  = btn.querySelector('.icon-eye');
                const eyeOffIcon = btn.querySelector('.icon-eye-off');
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                eyeIcon.classList.toggle('hidden', show);
                eyeOffIcon.classList.toggle('hidden', !show);
            });
        });

        // ── Form submit ──────────────────────────────────────────────────────
        document.getElementById('troca-form').addEventListener('submit', async (e) => {
            e.preventDefault();

            const novaSenha      = document.getElementById('nova_senha').value;
            const confirmarSenha = document.getElementById('confirmar_senha').value;
            const senhaAtual     = document.getElementById('senha_atual').value;

            const errDiv     = document.getElementById('error-msg');
            const btnLabel   = document.getElementById('btn-label');
            const btnLoading = document.getElementById('btn-loading');
            const btnSubmit  = document.getElementById('btn-submit');

            // Validação local
            if (novaSenha.length < 6) {
                showError('A senha deve ter no mínimo 6 caracteres.');
                return;
            }
            if (novaSenha !== confirmarSenha) {
                showError('As senhas não coincidem.');
                return;
            }

            // Limpar erro e ativar loading
            errDiv.classList.add('hidden');
            btnLabel.classList.add('hidden');
            btnLoading.classList.remove('hidden');
            btnLoading.style.display = 'flex';
            btnSubmit.disabled = true;

            const payload = { nova_senha: novaSenha, confirmar_senha: confirmarSenha, senha_atual: senhaAtual };

            try {
                const res = await fetch('api/auth_trocar_senha.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF,
                    },
                    body: JSON.stringify(payload),
                });

                const data = await res.json();

                if (!res.ok) {
                    showError(data.error || 'Erro ao trocar senha.');
                    return;
                }

                // Sucesso
                document.getElementById('troca-form').classList.add('hidden');
                document.getElementById('success-screen').classList.remove('hidden');
                lucide.createIcons();

                setTimeout(() => {
                    window.location.href = 'index.php';
                }, 2000);

            } catch {
                showError('Erro de conexão. Tente novamente.');
            } finally {
                btnLabel.classList.remove('hidden');
                btnLoading.classList.add('hidden');
                btnSubmit.disabled = false;
            }
        });

        function showError(msg) {
            const errDiv = document.getElementById('error-msg');
            errDiv.textContent = msg;
            errDiv.classList.remove('hidden');
        }
    </script>
</body>
</html>
