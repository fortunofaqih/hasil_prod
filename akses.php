<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['manager']);

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('akses.php'); }
    $rid = (int) post('id');
    $aksi = (string) post('action');
    $req = $pdo->prepare('SELECT * FROM request_edit_header WHERE id=?');
    $req->execute([$rid]); $r = $req->fetch();
    if (!$r) { set_flash('Request tidak ditemukan.', 'danger'); redirect('akses.php'); }
    try {
        $pdo->beginTransaction();
        if ($aksi === 'approve') {
            $pdo->prepare("UPDATE request_edit_header SET status='approved', modified_by=?, modified_at=? WHERE id=?")
                ->execute([user_id(), date('Y-m-d H:i:s'), $rid]);
            $ex = $pdo->prepare('SELECT id FROM akses_edit WHERE target_table=? AND target_id=? AND is_active=1 LIMIT 1');
            $ex->execute([$r['target_table'], (int) $r['target_id']]);
            if (!$ex->fetchColumn()) {
                $pdo->prepare('INSERT INTO akses_edit
                    (request_edit_header_id, target_table, target_id, opened_by, is_active, created_by, modified_by, created_at, modified_at)
                    VALUES (?,?,?,?,1,?,?,NOW(),NOW())')
                    ->execute([$rid, $r['target_table'], (int) $r['target_id'], user_id(), user_id(), user_id()]);
            }
            set_flash('Akses edit dibuka untuk ' . $r['portal'] . '.');
        } elseif ($aksi === 'reject') {
            $pdo->prepare("UPDATE request_edit_header SET status='rejected', modified_by=?, modified_at=? WHERE id=?")
                ->execute([user_id(), date('Y-m-d H:i:s'), $rid]);
            set_flash('Request ditolak.');
        } elseif ($aksi === 'close') {
            $pdo->prepare('UPDATE akses_edit SET is_active=0, modified_by=?, modified_at=? WHERE target_table=? AND target_id=?')
                ->execute([user_id(), date('Y-m-d H:i:s'), $r['target_table'], (int) $r['target_id']]);
            $pdo->prepare("UPDATE request_edit_header SET status='rejected', modified_by=?, modified_at=? WHERE id=?")
                ->execute([user_id(), date('Y-m-d H:i:s'), $rid]);
            set_flash('Akses edit ditutup kembali.');
        }
        $pdo->commit();
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal: ' . $ex->getMessage(), 'danger');
    }
    redirect('akses.php');
}

$list = $pdo->query('SELECT h.*, d.alasan, u.nama AS peminta
                     FROM request_edit_header h
                     LEFT JOIN request_edit_detail d ON d.request_edit_header_id=h.id
                     LEFT JOIN users u ON u.id=h.requester_id
                     ORDER BY h.id DESC')->fetchAll();

$pageTitle = 'Akses Edit';
require __DIR__ . '/header.php';
?>
<section>
  <div class="page-heading">
    <div><h1>Akses Edit</h1><div class="page-subtitle">Permintaan pembukaan akses edit dari berbagai portal</div></div>
  </div>
  <div class="card card-mcp">
    <div class="card-header">Daftar Request <span class="badge bg-secondary"><?= count($list) ?></span></div>
    <div class="card-body p-0">
      <?php if (!$list): ?><div class="empty-state">Belum ada request edit.</div>
      <?php else: ?>
        <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari request..." class="table table-mcp mb-0" style="min-width:1050px">
          <thead><tr><th>No</th><th>Nama</th><th>Role</th><th>Portal</th><th>Alasan</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
          <tbody><?php $no = 1; foreach ($list as $r): ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= e($r['nama'] ?: $r['peminta']) ?></td>
              <td><?= e($r['role']) ?></td>
              <td><?= e($r['portal']) ?></td>
              <td class="small"><?= e($r['alasan']) ?></td>
              <td>
                <?= match ($r['status']) {
                    'approved' => '<span class="badge bg-success">Disetujui</span>',
                    'rejected' => '<span class="badge bg-secondary">Ditolak/Tutup</span>',
                    default => '<span class="badge bg-warning text-dark">Pending</span>',
                } ?>
              </td>
              <td class="small"><?= e(format_waktu($r['created_at'])) ?></td>
              <td class="action-col">
                <form method="post" action="" class="d-inline">
                  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                  <?php if ($r['status'] === 'pending'): ?>
                    <button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Buka Akses</button>
                    <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline-danger">Tolak</button>
                  <?php elseif ($r['status'] === 'approved'): ?>
                    <a class="btn btn-sm btn-outline-primary" href="<?= e(BASE_URL . $r['portal']) ?>">Buka Menu</a>
                    <button type="submit" name="action" value="close" class="btn btn-sm btn-outline-secondary">Tutup Akses</button>
                  <?php else: ?>
                    <span class="text-mute small">-</span>
                  <?php endif; ?>
                </form>
              </td>
            </tr>
          <?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
