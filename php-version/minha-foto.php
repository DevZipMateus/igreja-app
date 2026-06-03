<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_auth();
$tema = get_tema();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Minha Foto — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root { <?= tema_css_vars($tema) ?> }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4"
      style="background: linear-gradient(135deg, color-mix(in srgb, var(--app-primary) 90%, black), color-mix(in srgb, var(--app-primary) 60%, black));">

    <div class="w-full max-w-sm">

        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-2xl mb-4">
                <i data-lucide="camera" class="w-8 h-8 text-white"></i>
            </div>
            <h1 class="text-2xl font-bold text-white">Minha Foto</h1>
            <p class="text-white/70 text-sm mt-1">Adicione ou altere sua foto de perfil</p>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl p-6">

            <div id="success-screen" class="hidden text-center py-4">
                <i data-lucide="check-circle" class="w-12 h-12 text-green-500 mx-auto mb-3"></i>
                <p class="text-slate-700 font-semibold">Foto atualizada!</p>
                <p class="text-slate-400 text-sm mt-1">Redirecionando...</p>
            </div>

            <div id="main-content">
                <!-- Foto atual -->
                <div class="flex justify-center mb-5">
                    <div class="relative">
                        <div id="avatar-wrapper" class="w-28 h-28 rounded-full overflow-hidden bg-blue-700 flex items-center justify-center ring-4 ring-slate-100">
                            <?php if (!empty($user['foto_url'])): ?>
                                <img id="avatar-img" src="<?= h($user['foto_url']) ?>" alt="Foto" class="w-full h-full object-cover">
                            <?php else: ?>
                                <img id="avatar-img" src="" alt="Foto" class="w-full h-full object-cover hidden">
                                <span id="avatar-initials" class="text-white text-4xl font-bold">
                                    <?= h(mb_strtoupper(mb_substr($user['nome'], 0, 1))) ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <label for="foto-input" class="absolute bottom-0 right-0 w-9 h-9 rounded-full flex items-center justify-center cursor-pointer shadow-md transition-opacity hover:opacity-90"
                               style="background-color: var(--app-primary);">
                            <i data-lucide="camera" class="w-4 h-4 text-white"></i>
                        </label>
                    </div>
                </div>

                <input type="file" id="foto-input" accept="image/*" class="hidden">

                <p class="text-center text-xs text-slate-400 mb-4">
                    Clique na câmera para selecionar uma foto<br>
                    JPG, PNG ou WEBP · máximo 4 MB
                </p>

                <div id="error-msg" class="hidden bg-red-50 border border-red-200 rounded-lg px-3 py-2 text-sm text-red-600 mb-4"></div>

                <button
                    id="btn-salvar"
                    disabled
                    class="w-full flex items-center justify-center gap-2 rounded-lg px-4 py-2.5 font-semibold text-sm transition-opacity disabled:opacity-40"
                    style="background-color: var(--app-primary); color: var(--app-primary-text);"
                >
                    <span id="btn-label" class="flex items-center gap-2">
                        <i data-lucide="save" class="w-4 h-4"></i>
                        Salvar foto
                    </span>
                    <span id="btn-loading" class="hidden items-center gap-2">
                        <svg class="animate-spin w-4 h-4" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                        </svg>
                        Salvando...
                    </span>
                </button>

                <?php if (!empty($user['foto_url'])): ?>
                <button
                    id="btn-remover"
                    class="w-full mt-2 text-sm text-red-500 hover:text-red-700 transition-colors py-2"
                >
                    Remover foto
                </button>
                <?php endif; ?>

                <a href="index.php" class="block text-center text-sm text-slate-500 hover:text-slate-700 mt-2 transition-colors">
                    Cancelar
                </a>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
    <script>
        lucide.createIcons();

        const CSRF       = '<?= csrf_token() ?>';
        const fotoInput  = document.getElementById('foto-input');
        const btnSalvar  = document.getElementById('btn-salvar');
        const btnLabel   = document.getElementById('btn-label');
        const btnLoading = document.getElementById('btn-loading');
        const errDiv     = document.getElementById('error-msg');
        const avatarImg  = document.getElementById('avatar-img');
        const avatarInit = document.getElementById('avatar-initials');

        let selectedBase64 = null;

        fotoInput.addEventListener('change', () => {
            const file = fotoInput.files[0];
            if (!file) return;

            if (file.size > 4 * 1024 * 1024) {
                showError('A imagem deve ter no máximo 4 MB.');
                fotoInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                selectedBase64 = e.target.result;
                // Mostrar preview
                avatarImg.src = selectedBase64;
                avatarImg.classList.remove('hidden');
                if (avatarInit) avatarInit.classList.add('hidden');
                btnSalvar.disabled = false;
                errDiv.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });

        btnSalvar.addEventListener('click', async () => {
            if (!selectedBase64) return;
            setLoading(true);
            errDiv.classList.add('hidden');

            try {
                const res = await fetch('api/foto_perfil.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': CSRF,
                    },
                    body: JSON.stringify({ foto: selectedBase64 }),
                });

                const data = await res.json();

                if (!res.ok) {
                    showError(data.error || 'Erro ao salvar foto.');
                    return;
                }

                document.getElementById('main-content').classList.add('hidden');
                document.getElementById('success-screen').classList.remove('hidden');
                lucide.createIcons();
                setTimeout(() => { window.location.href = 'index.php'; }, 1800);

            } catch {
                showError('Erro de conexão. Tente novamente.');
            } finally {
                setLoading(false);
            }
        });

        const btnRemover = document.getElementById('btn-remover');
        if (btnRemover) {
            btnRemover.addEventListener('click', async () => {
                if (!confirm('Remover sua foto de perfil?')) return;
                setLoading(true);

                try {
                    const res = await fetch('api/foto_perfil.php', {
                        method: 'DELETE',
                        headers: { 'X-CSRF-Token': CSRF },
                    });
                    const data = await res.json();
                    if (!res.ok) { showError(data.error || 'Erro ao remover foto.'); return; }
                    window.location.reload();
                } catch {
                    showError('Erro de conexão. Tente novamente.');
                } finally {
                    setLoading(false);
                }
            });
        }

        function setLoading(on) {
            btnSalvar.disabled = on;
            btnLabel.classList.toggle('hidden', on);
            btnLoading.classList.toggle('hidden', !on);
            if (on) btnLoading.style.display = 'flex';
        }

        function showError(msg) {
            errDiv.textContent = msg;
            errDiv.classList.remove('hidden');
        }
    </script>
</body>
</html>
