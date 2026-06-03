<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = require_membro();
$tema = get_tema();

if (!($tema['mod_comunidade'] ?? 0)) {
    header('Location: index.php');
    exit;
}

$csrf = csrf_token();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mural de Oração — <?= h($tema['nome_igreja'] ?? APP_NAME) ?></title>
    <?= favicon_tag($tema) ?>
    <?= pwa_meta_tags($tema) ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Spectral:ital,wght@0,400;0,1000;0,600;1,400;1,1000&family=Plus+Jakarta+Sans:wght@400;1000;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        :root {
            <?= tema_css_vars($tema) ?>
            --font-display: 'Spectral', 'Georgia', serif;
            --font-body: 'Plus Jakarta Sans', system-ui, sans-serif;
        }
        body { font-family: var(--font-body); background-color: var(--app-bg); color: var(--app-text); -webkit-font-smoothing: antialiased; }
        .font-display { font-family: var(--font-display); font-style: italic; letter-spacing: -0.01em; }
        @keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
        .slide-up { animation: slideUp 0.28s ease-out; }
        .orando-btn { transition: background-color .15s, color .15s; }
        .orando-btn.ativo { background-color: color-mix(in srgb, var(--app-primary) 15%, transparent); color: var(--app-primary); }
    </style>
</head>
<body class="min-h-screen pb-32">

<?php include __DIR__ . '/includes/_app_header.php'; ?>

    <!-- Lista de pedidos -->
    <div class="max-w-2xl mx-auto px-4 pt-5">
        <div id="lista-pedidos" class="space-y-3">
            <div class="text-center py-16 text-sm" style="color: var(--app-muted);">Carregando...</div>
        </div>
    </div>

    <!-- FAB: Fazer meu pedido -->
    <div class="fixed bottom-6 left-0 right-0 flex justify-center z-40 pointer-events-none">
        <button onclick="openForm()"
                class="pointer-events-auto flex items-center gap-2 px-7 py-3.5 rounded-full shadow-2xl font-semibold text-sm active:scale-95 transition-transform"
                style="background: var(--app-primary); color: var(--app-primary-text);">
            <i data-lucide="send" class="w-4 h-4"></i>
            Fazer meu pedido
        </button>
    </div>

    <!-- Toast -->
    <div id="toast" class="hidden fixed bottom-24 left-1/2 -translate-x-1/2 z-[60] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold whitespace-nowrap"></div>

    <!-- Bottom sheet: Editar pedido -->
    <div id="edit-overlay"
         class="fixed inset-0 z-50 hidden bg-black/60"
         style="display:none; align-items:flex-end;"
         onclick="if(event.target===this)closeEdit()">
        <div class="slide-up w-full rounded-t-3xl shadow-2xl max-h-[85vh] overflow-y-auto"
             style="background-color: var(--app-card);"
             onclick="event.stopPropagation()">
            <div class="flex items-center justify-between px-5 pt-5 pb-4 border-b" style="border-color: var(--app-border);">
                <h3 class="font-display text-lg font-medium" style="color: var(--app-text);">Editar pedido</h3>
                <button onclick="closeEdit()"
                        class="w-8 h-8 rounded-full flex items-center justify-center"
                        style="background: var(--app-border); color: var(--app-muted);">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="px-5 py-4">
                <input type="hidden" id="edit-pedido-id">
                <textarea id="edit-texto" rows="5" maxlength="1000"
                    placeholder="Edite seu pedido... (máx. 1000 caracteres)"
                    class="w-full rounded-xl px-3 py-3 text-sm resize-none"
                    style="background: color-mix(in srgb, var(--app-bg) 50%, var(--app-card) 50%); border: 1px solid var(--app-border); color: var(--app-text); outline: none;"></textarea>
                <div class="flex items-center justify-between mt-1.5 mb-4">
                    <span id="edit-char-count" class="text-xs" style="color: var(--app-muted);">0/1000</span>
                </div>
                <div class="flex gap-3">
                    <button onclick="closeEdit()"
                            class="flex-1 py-3 rounded-xl text-sm font-semibold border"
                            style="border-color: var(--app-border); color: var(--app-muted); background: transparent;">
                        Cancelar
                    </button>
                    <button onclick="salvarEdicao()" id="btn-salvar-edicao"
                            class="flex-1 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 active:scale-95 transition-transform"
                            style="background: var(--app-primary); color: var(--app-primary-text);">
                        <i data-lucide="save" class="w-4 h-4"></i> Salvar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom sheet: Novo pedido -->
    <div id="form-overlay"
         class="fixed inset-0 z-50 hidden bg-black/60"
         style="display:none; align-items:flex-end;"
         onclick="if(event.target===this)closeForm()">
        <div class="slide-up w-full rounded-t-3xl shadow-2xl max-h-[85vh] overflow-y-auto"
             style="background-color: var(--app-card);"
             onclick="event.stopPropagation()">
            <div class="flex items-center justify-between px-5 pt-5 pb-4 border-b" style="border-color: var(--app-border);">
                <h3 class="font-display text-lg font-medium" style="color: var(--app-text);">Meu pedido de oração</h3>
                <button onclick="closeForm()"
                        class="w-8 h-8 rounded-full flex items-center justify-center"
                        style="background: var(--app-border); color: var(--app-muted);">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div class="px-5 py-4">
                <textarea id="novo-texto" rows="5" maxlength="1000"
                    placeholder="Escreva seu pedido... (máx. 1000 caracteres)"
                    class="w-full rounded-xl px-3 py-3 text-sm resize-none"
                    style="background: color-mix(in srgb, var(--app-bg) 50%, var(--app-card) 50%); border: 1px solid var(--app-border); color: var(--app-text); outline: none;"></textarea>
                <div class="flex items-center justify-between mt-1.5 mb-4">
                    <span id="char-count" class="text-xs" style="color: var(--app-muted);">0/1000</span>
                </div>
                <div class="flex gap-3">
                    <button onclick="closeForm()"
                            class="flex-1 py-3 rounded-xl text-sm font-semibold border"
                            style="border-color: var(--app-border); color: var(--app-muted); background: transparent;">
                        Cancelar
                    </button>
                    <button onclick="enviarPedido()" id="btn-enviar"
                            class="flex-1 py-3 rounded-xl text-sm font-semibold flex items-center justify-center gap-2 active:scale-95 transition-transform"
                            style="background: var(--app-primary); color: var(--app-primary-text);">
                        <i data-lucide="send" class="w-4 h-4"></i> Enviar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <?php include __DIR__ . '/includes/_app_scripts.php'; ?>
    <script>

        const CSRF            = '<?= h($csrf) ?>';
        const IS_ADMIN        = <?= $user['role'] === 'admin_master' ? 'true' : 'false' ?>;
        const CURRENT_USER_ID = <?= (int)$user['id'] ?>;

        function escHtml(s) {
            return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
        }
        function formatDate(d) {
            if (!d) return '';
            const dt = new Date(d.replace(' ', 'T'));
            return dt.toLocaleDateString('pt-BR', { day:'2-digit', month:'2-digit' });
        }

        // Toast
        function showToast(msg, type = 'success') {
            const t = document.getElementById('toast');
            t.textContent = msg;
            t.className = `fixed bottom-24 left-1/2 -translate-x-1/2 z-[60] px-5 py-3 rounded-xl shadow-xl text-white text-sm font-semibold whitespace-nowrap ${type === 'success' ? 'bg-green-600' : 'bg-red-600'}`;
            t.classList.remove('hidden');
            setTimeout(() => t.classList.add('hidden'), 2800);
        }

        // Bottom sheet
        function openForm() {
            const ov = document.getElementById('form-overlay');
            ov.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
            setTimeout(() => document.getElementById('novo-texto')?.focus(), 280);
        }
        function closeForm() {
            document.getElementById('form-overlay').style.display = 'none';
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', (e) => { if (e.key === 'Escape') { closeForm(); closeEdit(); } });
        document.getElementById('novo-texto').addEventListener('input', function() {
            document.getElementById('char-count').textContent = this.value.length + '/1000';
        });

        // Editar pedido
        function openEdit(id, texto) {
            document.getElementById('edit-pedido-id').value = id;
            document.getElementById('edit-texto').value = texto;
            document.getElementById('edit-char-count').textContent = texto.length + '/1000';
            const ov = document.getElementById('edit-overlay');
            ov.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            lucide.createIcons();
            setTimeout(() => document.getElementById('edit-texto')?.focus(), 280);
        }
        function closeEdit() {
            document.getElementById('edit-overlay').style.display = 'none';
            document.body.style.overflow = '';
        }
        document.getElementById('edit-texto').addEventListener('input', function() {
            document.getElementById('edit-char-count').textContent = this.value.length + '/1000';
        });
        async function salvarEdicao() {
            const id  = document.getElementById('edit-pedido-id').value;
            const txt = document.getElementById('edit-texto').value.trim();
            if (!txt) return;
            const btn = document.getElementById('btn-salvar-edicao');
            btn.disabled = true;
            try {
                const r = await fetch(`api/pedidos_oracao.php?id=${id}`, {
                    method: 'PATCH',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ texto: txt }),
                });
                const data = await r.json();
                if (!r.ok) throw new Error(data.error || 'Erro.');
                closeEdit();
                showToast('Pedido atualizado! 🙏');
                await carregarPedidos();
            } catch (e) {
                showToast(e.message, 'error');
            } finally {
                btn.disabled = false;
            }
        }

        // Render
        function renderPedidos(pedidos) {
            const el = document.getElementById('lista-pedidos');
            if (!pedidos.length) {
                el.innerHTML = `<div class="text-center py-20">
                    <div class="text-5xl mb-3">🙏</div>
                    <p class="font-semibold" style="color:var(--app-text);">Nenhum pedido ainda</p>
                    <p class="text-sm mt-1" style="color:var(--app-muted);">Seja o primeiro a compartilhar!</p>
                </div>`;
                return;
            }
            el.innerHTML = pedidos.map(p => {
                const ini  = p.autor_nome ? p.autor_nome.charAt(0).toUpperCase() : '?';
                const foto = p.autor_foto
                    ? `<img src="${escHtml(p.autor_foto)}" alt="${escHtml(p.autor_nome)}" class="w-11 h-11 rounded-full object-cover flex-shrink-0">`
                    : `<div class="w-11 h-11 rounded-full flex items-center justify-center font-bold text-base flex-shrink-0" style="background:color-mix(in srgb,var(--app-primary) 85%,transparent);color:var(--app-primary-text);">${ini}</div>`;
                const oStyle = p.eu_orando
                    ? 'background-color:color-mix(in srgb,var(--app-primary) 15%,transparent);color:var(--app-primary);'
                    : 'background-color:var(--app-border);color:var(--app-muted);';
                const isOwner = p.user_id == CURRENT_USER_ID;
                const editBtn = isOwner
                    ? `<button onclick="openEdit(${p.id}, ${JSON.stringify(p.texto)})" title="Editar"
                              class="p-1.5 rounded-lg flex-shrink-0 hover:bg-blue-50" style="color:var(--app-muted);">
                          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                       </button>`
                    : '';
                const delBtn = (IS_ADMIN || isOwner)
                    ? `<button onclick="deletePedido(${p.id})" title="Excluir"
                              class="p-1.5 rounded-lg flex-shrink-0 hover:bg-red-50" style="color:var(--app-muted);">
                          <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                       </button>`
                    : '';
                return `
                <div class="rounded-2xl border shadow-sm p-4" id="pedido-${p.id}"
                     style="background:var(--app-card);border-color:var(--app-border);">
                    <div class="flex items-start gap-3">
                        ${foto}
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold leading-tight" style="color:var(--app-text);">${escHtml(p.autor_nome)}</p>
                            <p class="text-sm leading-relaxed mt-1.5" style="color:var(--app-muted);">${escHtml(p.texto)}</p>
                        </div>
                        <div class="flex items-center gap-0.5 flex-shrink-0">
                            ${editBtn}
                            ${delBtn}
                        </div>
                    </div>
                    <div class="flex items-center justify-between mt-3 pt-3" style="border-top:1px solid var(--app-border);">
                        <button onclick="toggleOrando(${p.id}, this)"
                                class="orando-btn flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold ${p.eu_orando ? 'ativo' : ''}"
                                style="${oStyle}">
                            🙏 <span class="orando-count">${p.orando_count}</span> orando
                        </button>
                        <span class="text-xs" style="color:var(--app-muted);">${formatDate(p.created_at)}</span>
                    </div>
                </div>`;
            }).join('');
        }

        async function carregarPedidos() {
            try {
                const r    = await fetch('api/pedidos_oracao.php');
                const data = await r.json();
                renderPedidos(Array.isArray(data) ? data : []);
            } catch {
                document.getElementById('lista-pedidos').innerHTML =
                    `<div class="text-center py-12 text-sm" style="color:var(--app-muted);">Erro ao carregar pedidos.</div>`;
            }
        }

        async function enviarPedido() {
            const txt = document.getElementById('novo-texto').value.trim();
            if (!txt) return;
            const btn = document.getElementById('btn-enviar');
            btn.disabled = true;
            try {
                const r = await fetch('api/pedidos_oracao.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF },
                    body: JSON.stringify({ texto: txt }),
                });
                const data = await r.json();
                if (!r.ok) throw new Error(data.error || 'Erro.');
                document.getElementById('novo-texto').value = '';
                document.getElementById('char-count').textContent = '0/1000';
                closeForm();
                showToast('Pedido enviado! 🙏');
                await carregarPedidos();
            } catch (e) {
                showToast(e.message, 'error');
            } finally {
                btn.disabled = false;
            }
        }

        async function toggleOrando(id, btn) {
            try {
                const r    = await fetch(`api/pedidos_oracao.php?id=${id}`, {
                    method: 'PUT',
                    headers: { 'X-CSRF-TOKEN': CSRF },
                });
                const data = await r.json();
                if (!r.ok) throw new Error(data.error);
                btn.querySelector('.orando-count').textContent = data.count;
                if (data.orando) {
                    btn.classList.add('ativo');
                    btn.style.cssText = 'background-color:color-mix(in srgb,var(--app-primary) 15%,transparent);color:var(--app-primary);';
                } else {
                    btn.classList.remove('ativo');
                    btn.style.cssText = 'background-color:var(--app-border);color:var(--app-muted);';
                }
            } catch (e) { showToast(e.message, 'error'); }
        }

        async function deletePedido(id) {
            if (!confirm('Excluir este pedido de oração?')) return;
            try {
                const r = await fetch(`api/pedidos_oracao.php?id=${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': CSRF },
                });
                if (!r.ok) throw new Error('Erro ao excluir.');
                document.getElementById('pedido-' + id)?.remove();
                showToast('Pedido excluído.');
            } catch (e) { showToast(e.message, 'error'); }
        }

        carregarPedidos();
    </script>
</body>
</html>
