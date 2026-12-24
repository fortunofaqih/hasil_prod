<?php
declare(strict_types=1);

// App-wide single active session, one server-side token hash per users.id.
// Loaded by config/functions.php; do not expose this file as a direct endpoint.
function ng_session_route(): string
{
    return basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
}

function ng_session_unavailable(Throwable $ex): void
{
    // Don't expose token values, credentials or SQL error details to the browser.
    error_log('Single active session: database/session validation failed (' . get_class($ex) . ')');
    http_response_code(503);
    if (!headers_sent()) {
        header('Cache-Control: no-store');
        if (ng_session_route() === 'ng_session_check.php') {
            header('Content-Type: application/json; charset=UTF-8');
        } else {
            header('Content-Type: text/plain; charset=UTF-8');
        }
    }
    exit(ng_session_route() === 'ng_session_check.php'
        ? '{"authenticated":null,"error":"session_service_unavailable"}'
        : 'Layanan validasi sesi sementara tidak tersedia. Hubungi administrator atau coba lagi.');
}

function ng_session_token_valid($token): bool
{
    return is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) === 1;
}

function ng_session_invalidate_local(string $message): void
{
    // No UPDATE/DELETE here. Invalidating a stale browser must not revoke the new browser.
    unset($_SESSION['user'], $_SESSION['ng_session_token'], $_SESSION['csrf_token']);
    set_flash($message, 'warning');
}

/** Validate once per HTTP request; no client-provided token. */
function ng_session_current_user(): ?array
{
    static $validatedKey = null;
    static $validatedUser = null;

    $user = $_SESSION['user'] ?? null;
    if ($user === null) {
        return null;
    }

    $token = $_SESSION['ng_session_token'] ?? null;
    if (!is_array($user) || (int) ($user['id'] ?? 0) <= 0 || !ng_session_token_valid($token)) {
        ng_session_invalidate_local('Sesi login telah berakhir. Silakan masuk kembali.');
        return null;
    }

    $id = (int) $user['id'];
    $hash = hash('sha256', $token);
    $key = $id . ':' . $hash . ':' . ($user['role'] ?? '') . ':' . ($user['username'] ?? '');
    if ($validatedKey === $key && $validatedUser !== null) {
        return $validatedUser;
    }

    try {
        $pdo = db();
        $stmt = $pdo->prepare(
            'SELECT u.id, u.username, u.nama, u.role, u.is_active, s.token_hash,
                    CASE WHEN s.last_activity_at <= DATE_SUB(NOW(), INTERVAL 60 SECOND)
                         THEN 1 ELSE 0 END AS touch_due
             FROM users u
             INNER JOIN app_user_sessions s ON s.user_id = u.id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        $stmt->closeCursor();

        if (!$row || !(bool) $row['is_active'] ||
            !hash_equals((string) $row['token_hash'], $hash) ||
            (string) $row['role'] !== (string) ($user['role'] ?? '') ||
            (string) $row['username'] !== (string) ($user['username'] ?? '')) {
            ng_session_invalidate_local('Sesi login berakhir. Akun telah masuk di perangkat lain, keluar, atau berubah akses. Silakan masuk kembali.');
            return null;
        }

        // Throttled activity logging; the token condition prevents stale sessions touching new ones.
        // Do not alter app transactions or the audit columns of users.
        if ((int) $row['touch_due'] === 1 && !$pdo->inTransaction()) {
            $touch = $pdo->prepare(
                'UPDATE app_user_sessions SET last_activity_at = NOW()
                 WHERE user_id = ? AND token_hash = ?
                 AND last_activity_at <= DATE_SUB(NOW(), INTERVAL 60 SECOND)'
            );
            $touch->execute([$id, $hash]);
        }
        $validatedUser = [
            'id' => $id,
            'nama' => $row['nama'],
            'role' => $row['role'],
            'username' => $row['username'],
        ];
        $validatedKey = $key;
        $_SESSION['user'] = $validatedUser;

        if (!headers_sent()) {
            header('Cache-Control: private, no-store, max-age=0');
        }
        return $validatedUser;
    } catch (Throwable $ex) {
        ng_session_unavailable($ex);
        return null;
    }
}

/** Make a new token under the caller's user-row transaction lock. */
function ng_session_issue(PDO $pdo, int $id): string
{
    if (!$pdo->inTransaction() || $id <= 0) {
        throw new LogicException('Single active session requires a login transaction.');
    }
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare(
        'INSERT INTO app_user_sessions (user_id, token_hash, last_login_at, last_activity_at)
         VALUES (?, ?, NOW(), NOW())
         ON DUPLICATE KEY UPDATE token_hash = VALUES(token_hash),
             last_login_at = VALUES(last_login_at), last_activity_at = VALUES(last_activity_at)'
    );
    $stmt->execute([$id, hash('sha256', $token)]);
    return $token;
}

/** Only revoke this exact session. A later login has a different hash. */
function ng_session_revoke(PDO $pdo, int $id, string $token): void
{
    if ($id <= 0 || !ng_session_token_valid($token)) {
        return;
    }
    $stmt = $pdo->prepare('DELETE FROM app_user_sessions WHERE user_id = ? AND token_hash = ?');
    $stmt->execute([$id, hash('sha256', $token)]);
}

function ng_session_destroy_local(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        $options = [
            'expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'],
            'secure' => $p['secure'], 'httponly' => $p['httponly'],
        ];
        if (!empty($p['samesite'])) {
            $options['samesite'] = $p['samesite'];
        }
        setcookie(session_name(), '', $options);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

/** Early check for existing authenticated requests, including POST/AJAX handlers. */
function ng_session_enforce_request(): void
{
    if (!isset($_SESSION['user'])) {
        return; // Existing require_login() still controls unauthenticated access.
    }
    if (ng_session_current_user() !== null) {
        return;
    }
    // These entry points have their own handling of a missing/invalid session.
    if (in_array(ng_session_route(), ['login.php','logout.php','index.php','ng_session_check.php'], true)) {
        return;
    }
    redirect('login.php');
}
