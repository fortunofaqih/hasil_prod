<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';

$user = current_user();
if (!$user) {
    // Stale sessions were cleared locally; no database token is revoked.
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        set_flash('Token keamanan tidak valid. Silakan coba lagi.', 'danger');
        redirect('logout.php');
    }
    try {
        ng_session_revoke(db(), (int) $user['id'], (string) $_SESSION['ng_session_token']);
    } catch (Throwable $ex) {
        ng_session_unavailable($ex);
    }
    ng_session_destroy_local();
    redirect('login.php');
}

// Keep compatibility with old GET links without allowing GET to revoke the session.
$pageTitle = 'Keluar';
require __DIR__ . '/header.php';
?>
<section class="login-wrap">
  <div class="card card-mcp login-card">
    <h1 class="h4 mb-3">Keluar dari aplikasi?</h1>
    <form method="post" action="<?= e(BASE_URL . 'logout.php') ?>" class="d-flex gap-2">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <button class="btn btn-primary" type="submit">Keluar</button>
      <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . 'dashboard.php') ?>">Batal</a>
    </form>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
