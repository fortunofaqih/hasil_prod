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
</body>
</html>
