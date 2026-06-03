<?php
/**
 * Partial — fechamento do layout do painel admin.
 * Fecha <main>, o wrapper flex, e injeta lucide + JS do drawer.
 * Se a página tem JS extra, declare ANTES de incluir este partial.
 */
?>
    </main>

</div>

<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
<script>
    lucide.createIcons();
    const __drawerOpen     = document.getElementById('drawer-open');
    const __drawerClose    = document.getElementById('drawer-close');
    const __drawerOverlay  = document.getElementById('drawer-overlay');
    const __drawerBackdrop = document.getElementById('drawer-backdrop');
    __drawerOpen?.addEventListener('click',     () => __drawerOverlay.classList.remove('hidden'));
    __drawerClose?.addEventListener('click',    () => __drawerOverlay.classList.add('hidden'));
    __drawerBackdrop?.addEventListener('click', () => __drawerOverlay.classList.add('hidden'));
</script>
</body>
</html>
