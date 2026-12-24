<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: private, no-store, max-age=0');
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    http_response_code(405);
    echo '{"error":"method_not_allowed"}';
    exit;
}
if (!current_user()) {
    if (empty($_SESSION['flash'])) {
        set_flash('Sesi login telah berakhir. Silakan masuk kembali.', 'warning');
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    http_response_code(401);
    echo '{"authenticated":false}';
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}
echo '{"authenticated":true}';
