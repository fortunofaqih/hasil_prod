<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';

if (current_user()) {
    redirect('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = 'Token keamanan tidak valid. Silakan coba lagi.';
    } else {
        $username = post('username');
        $password = post('password', '');
        $pdo = db();
        try {
            // Serialize simultaneous valid logins for this account, not all accounts.
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1 FOR UPDATE');
            $stmt->execute([$username]);
            $account = $stmt->fetch();
            $stmt->closeCursor();

            if (!$account || !password_verify($password, $account['password'])) {
                $pdo->rollBack();
                $error = 'Username atau kata sandi salah.';
            } elseif (!(bool) $account['is_active']) {
                $pdo->rollBack();
                $error = 'Akun ini dinonaktifkan. Hubungi administrator.';
            } else {
                // Retain only a guest session at the old ID. Authentication is set
                // exclusively on the regenerated ID after the DB commit.
                unset($_SESSION['user'], $_SESSION['ng_session_token'], $_SESSION['csrf_token']);
                if (!session_regenerate_id(false)) {
                    throw new RuntimeException('Session ID regeneration failed.');
                }
                $newCsrf = bin2hex(random_bytes(32));
                $token = ng_session_issue($pdo, (int) $account['id']);
                $pdo->commit();

                $_SESSION['csrf_token'] = $newCsrf;
                $_SESSION['ng_session_token'] = $token;
                $_SESSION['user'] = [
                    'id'    => (int) $account['id'],
                    'nama'  => $account['nama'],
                    'role'  => $account['role'],
                    'username' => $account['username'],
                ];
                set_flash('Selamat datang, ' . $account['nama'] . '.');
                redirect('dashboard.php');
            }
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            unset($_SESSION['user'], $_SESSION['ng_session_token']);
            error_log('Single active session login failed (' . get_class($ex) . ')');
            $error = 'Login sementara tidak dapat diproses. Silakan coba lagi atau hubungi administrator.';
        }
    }
}

$pageTitle = 'Masuk';
require __DIR__ . '/header.php';
?>
<section class="login-wrap">
  <div class="card card-mcp login-card">
    <div class="text-center mb-4">
      <img src="<?= BASE_URL ?>img/logo_mcp.png" alt="Logo PT. MCP" class="login-logo">
      <h1 class="mt-2 mb-1">LOGIN</h1>
      <p class="text-mute mb-0 small"></p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="" autocomplete="on">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username" required autofocus
               value="<?= e(post('username')) ?>">
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Kata Sandi</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Masuk</button>
    </form>


  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
