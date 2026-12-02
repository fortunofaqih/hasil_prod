<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['marketing', 'ppic', 'qc', 'gudang', 'satpam', 'produksi']);

$pdo = db();
$portalList = [
    'marketing.php' => 'Input DO',
    'ppic.php' => 'Rencana Produksi',
    'qc.php' => 'Quality Control',
    'gudang.php' => 'Ambil Gudang',
    'barang_kembalian.php' => 'Barang Kembalian',
    'komplain.php' => 'Komplain Mutu',
    'produksi_retur.php' => 'Retur Produksi',
    'gudang_retur.php' => 'Retur Gudang',
];

$portal = (string) ($_GET['portal'] ?? '');
$targetTable = (string) ($_GET['table'] ?? '');
$targetId = (int) ($_GET['id'] ?? 0);
$back = (string) ($_GET['back'] ?? '');
if (!isset($portalList[$portal])) { $portal = array_key_first($portalList); }
if (!preg_match('/^[a-z_]+$/', $targetTable)) { $targetTable = ''; }
if ($targetId <= 0) { set_flash('Data tidak valid.', 'danger'); redirect('dashboard.php'); }
if ($back === '' || str_contains($back, '://')) { $back = $portal . '?act=form&id=' . $targetId; }
$selfUrl = 'request_edit.php?portal=' . rawurlencode($portal) . '&table=' . rawurlencode($targetTable)
         . '&id=' . $targetId . '&back=' . rawurlencode($back);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect($selfUrl); }
    $nama = trim((string) post('nama'));
    $portalPost = (string) post('portal');
    $alasan = trim((string) post('alasan'));
    $tablePost = (string) post('target_table');
    $idPost = (int) post('target_id');
    if ($nama === '' || !isset($portalList[$portalPost]) || $alasan === ''
        || !preg_match('/^[a-z_]+$/', $tablePost) || $idPost <= 0) {
        set_flash('Lengkapi nama, portal, dan alasan.', 'danger');
        redirect($selfUrl);
    }
    try {
        $pdo->beginTransaction();
        $pdo->prepare('INSERT INTO request_edit_header
            (requester_id, nama, role, portal, target_table, target_id, status, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,?,?,\'pending\',?,?,NOW(),NOW())')
            ->execute([user_id(), $nama, $user['role'], $portalPost, $tablePost, $idPost, user_id(), user_id()]);
        $requestId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO request_edit_detail
            (request_edit_header_id, alasan, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,NOW(),NOW())')
            ->execute([$requestId, $alasan, user_id(), user_id()]);
        $pdo->commit();
        set_flash('Request edit terkirim ke manager.');
        redirect($back);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal mengirim: ' . $ex->getMessage(), 'danger');
        redirect($selfUrl);
    }
}

$pageTitle = 'Request Edit';
require __DIR__ . '/header.php';
?>
<section>
  <div class="page-heading">
    <div><h1>Request Edit</h1><div class="page-subtitle">Ajukan pembukaan akses edit untuk data yang sudah CLOSE</div></div>
    <a class="btn btn-outline-secondary" href="<?= e(BASE_URL . $back) ?>">&larr; Kembali</a>
  </div>
  <div class="card card-mcp">
    <div class="card-header">Form Permintaan</div>
    <div class="card-body">
      <form method="post" action="">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="target_table" value="<?= e($targetTable) ?>">
        <input type="hidden" name="target_id" value="<?= $targetId ?>">
        <div class="mb-3">
          <label class="form-label">Nama</label>
          <input class="form-control" name="nama" value="<?= e($user['nama'] ?? '-') ?>" readonly>
        </div>
        <div class="mb-3">
          <label class="form-label">Portal yang minta dibuka akses editnya <span class="text-danger">*</span></label>
          <select class="form-select" name="portal" required>
            <?php foreach ($portalList as $route => $label): ?>
              <option value="<?= e($route) ?>" <?= $portal === $route ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="mb-3">
          <label class="form-label">Alasan <span class="text-danger">*</span></label>
          <textarea class="form-control" name="alasan" rows="4" required
                    placeholder="Contoh: salah input jumlah, perlu koreksi data"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Kirim ke Manager</button>
      </form>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
