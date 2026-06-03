<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
lucide.createIcons();

function openSidebar() {
    const ov = document.getElementById('sidebar-overlay');
    const sb = document.getElementById('sidebar');
    ov.classList.remove('hidden');
    ov.offsetHeight;
    ov.style.backgroundColor = 'rgba(0,0,0,0.5)';
    sb.style.transform = 'translateX(0)';
    document.body.style.overflow = 'hidden';
    lucide.createIcons();
}
function closeSidebar() {
    const ov = document.getElementById('sidebar-overlay');
    const sb = document.getElementById('sidebar');
    ov.style.backgroundColor = 'rgba(0,0,0,0)';
    sb.style.transform = 'translateX(-100%)';
    setTimeout(() => ov.classList.add('hidden'), 290);
    document.body.style.overflow = '';
}
document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeSidebar(); });

function triggerInstall() {
    closeSidebar();
    if (window._deferredInstall) {
        window._deferredInstall.prompt();
        window._deferredInstall.userChoice.then(choice => {
            if (choice.outcome === 'accepted') {
                const btn = document.getElementById('btn-install-app');
                if (btn) btn.style.display = 'none';
            }
            window._deferredInstall = null;
        });
    } else {
        setTimeout(() => {
            const b = document.getElementById('ios-install-banner');
            if (b) b.style.display = 'block';
        }, 300);
    }
}

window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    window._deferredInstall = e;
    const btn = document.getElementById('btn-install-app');
    if (btn) btn.style.display = 'flex';
});

<?php if ($user && ($tema['mod_comunidade'] ?? 0)): ?>
async function saveAniversario() {
    const val = document.getElementById('aniv-input')?.value;
    const msg = document.getElementById('aniv-msg');
    try {
        const r = await fetch('api/aniversario.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ data_aniversario: val || null }),
        });
        const d = await r.json();
        if (!r.ok) throw new Error(d.error || 'Erro');
        if (msg) { msg.textContent = 'Salvo! ✓'; msg.style.color = 'var(--app-primary)'; }
    } catch(e) {
        if (msg) { msg.textContent = e.message; msg.style.color = '#DC2626'; }
    }
    setTimeout(() => { if (msg) msg.textContent = ''; }, 3000);
}
<?php endif; ?>
</script>
