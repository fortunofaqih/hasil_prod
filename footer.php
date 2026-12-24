</main>

<footer class="app-footer">
  <div class="container-fluid d-flex flex-column flex-md-row justify-content-between gap-1">
    <span>&copy; <?= date('Y') ?> PT. Mutiaracahaya Plastindo  </span>
    <span class="text-mute">Sistem Pemantauan Hasil Produksi</span>
  </div>
</footer>

<div id="mcp-global-loading" class="mcp-global-loading no-print" hidden>
  <div class="mcp-loading-panel" role="status" aria-live="polite">
    <span class="mcp-loading-spinner" aria-hidden="true"></span>
    <strong id="mcp-loading-message">Memuat data...</strong>
    <span class="mcp-loading-caption">Mohon tunggu sebentar.</span>
  </div>
</div>
<script src="<?= BASE_URL ?>library/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>js/app.js?v=14"></script>
<script src="<?= BASE_URL ?>js/global-loading.js?v=1"></script>
<?php if (current_user()): ?>
<script>
(function () {
    const checkUrl = <?= json_encode(BASE_URL . 'ng_session_check.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const loginUrl = <?= json_encode(BASE_URL . 'login.php', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let timer = null, busy = false, stopped = false;

    function schedule() {
        clearTimeout(timer);
        if (!stopped && !document.hidden) timer = setTimeout(check, 15000);
    }

    async function check() {
        if (stopped || busy || document.hidden) return;
        clearTimeout(timer);
        busy = true;
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 10000);
        try {
            const response = await fetch(checkUrl, {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {'Accept': 'application/json'},
                signal: controller.signal
            });
            // Only a confirmed invalid session triggers logout. Temporary
            // network/DB errors (503, timeout, unexpected HTML) do not.
            if (response.status === 401) {
                const result = await response.json();
                if (result.authenticated === false) {
                    stopped = true;
                    window.location.replace(loginUrl);
                }
            }
        } catch (err) {
            // Retry automatically. Protected page requests still validate server-side.
        } finally {
            clearTimeout(timeout);
            busy = false;
            schedule();
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) clearTimeout(timer);
        else check();
    });
    window.addEventListener('pageshow', event => { if (event.persisted) check(); });
    schedule();
})();
</script>
<?php endif; ?>
</body>
</html>
