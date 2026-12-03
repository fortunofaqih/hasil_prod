<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['manager']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('akses.php'); }
    $rid = (int) post('id'); $aksi = post('action');
    try {
        $pdo->beginTransaction();
        // Lock target first, matching the order used by request and update handlers.
        $q = $pdo->prepare('SELECT * FROM request_edit_header WHERE id=?');
        $q->execute([$rid]); $initial = $q->fetch();
        if (!$initial) { throw new PDOException('Request tidak ditemukan.'); }
        if (akses_target_valid($initial['portal'], $initial['target_table'], $initial['role'])) {
            akses_status_target($pdo,$initial['portal'],$initial['target_table'],(int)$initial['target_id'],(int)$initial['requester_id']);
        }
        $q = $pdo->prepare('SELECT * FROM request_edit_header WHERE id=? FOR UPDATE');
        $q->execute([$rid]); $r = $q->fetch();
        if (!$r) { throw new PDOException('Request tidak ditemukan.'); }
        if ($aksi === 'approve' && $r['status'] === 'pending') {
            if (!akses_target_valid($r['portal'], $r['target_table'], $r['role'])) { throw new PDOException('Portal belum mendukung akses sekali update.'); }
            $st=akses_status_target($pdo,$r['portal'],$r['target_table'],(int)$r['target_id'],(int)$r['requester_id']);
            if ($st === false || status_is_open($st)) { throw new PDOException('Target tidak ditemukan atau belum CLOSE.'); }
            $q=$pdo->prepare("SELECT h.id FROM request_edit_header h JOIN akses_edit a ON a.request_edit_header_id=h.id WHERE h.requester_id=? AND h.portal=? AND h.target_table=? AND h.target_id=? AND h.status='approved' AND a.is_active=1 LIMIT 1 FOR UPDATE");
            $q->execute([$r['requester_id'],$r['portal'],$r['target_table'],$r['target_id']]);
            if ($q->fetchColumn()) { throw new PDOException('Sudah ada akses aktif untuk pemohon dan target ini.'); }
            $pdo->prepare("UPDATE request_edit_header SET status='approved', modified_by=?, modified_at=NOW() WHERE id=?")->execute([user_id(),$rid]);
            $pdo->prepare('INSERT INTO akses_edit (request_edit_header_id,target_table,target_id,opened_by,is_active,created_by,modified_by,created_at,modified_at) VALUES (?,?,?,?,1,?,?,NOW(),NOW())')->execute([$rid,$r['target_table'],$r['target_id'],user_id(),user_id(),user_id()]);
            $msg='Akses edit dibuka untuk '.$r['portal'].'.';
        } elseif ($aksi === 'reject' && $r['status'] === 'pending') {
            $pdo->prepare("UPDATE request_edit_header SET status='rejected', modified_by=?, modified_at=NOW() WHERE id=?")->execute([user_id(),$rid]);
            $msg='Request ditolak.';
        } elseif ($aksi === 'close' && $r['status'] === 'approved') {
            $pdo->prepare('UPDATE akses_edit SET is_active=0, modified_by=?, modified_at=NOW() WHERE request_edit_header_id=?')->execute([user_id(),$rid]);
            $pdo->prepare("UPDATE request_edit_header SET status='closed', modified_by=?, modified_at=NOW() WHERE id=?")->execute([user_id(),$rid]);
            $msg='Akses edit ditutup kembali.';
        } else { throw new PDOException('Aksi tidak sesuai status request saat ini.'); }
        $pdo->commit(); set_flash($msg);
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal: '.$ex->getMessage(),'danger');
    }
    redirect('akses.php');
}
$list = $pdo->query('SELECT h.*, d.alasan, u.nama AS peminta FROM request_edit_header h LEFT JOIN request_edit_detail d ON d.request_edit_header_id=h.id LEFT JOIN users u ON u.id=h.requester_id ORDER BY h.id DESC')->fetchAll();
$pageTitle='Akses Edit'; require __DIR__.'/header.php';
?>
<section>
  <div class="page-heading"><div><h1>Akses Edit</h1><div class="page-subtitle">Permintaan pembukaan akses edit dari berbagai portal</div></div></div>
  <div class="card card-mcp"><div class="card-header">Daftar Request <span class="badge bg-secondary"><?= count($list) ?></span></div><div class="card-body p-0">
  <?php if (!$list): ?><div class="empty-state">Belum ada request edit.</div><?php else: ?>
  <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
  <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari request..." class="table table-mcp mb-0" style="min-width:1050px">
  <thead><tr><th>No</th><th>Nama</th><th>Role</th><th>Portal</th><th>Alasan</th><th>Status</th><th>Waktu</th><th>Aksi</th></tr></thead>
  <tbody><?php $no=1; foreach ($list as $r): ?><tr>
    <td><?= $no++ ?></td><td><?= e($r['nama'] ?: $r['peminta']) ?></td><td><?= e($r['role']) ?></td><td><?= e($r['portal']) ?></td><td class="small"><?= e($r['alasan']) ?></td>
    <td><?= match ($r['status']) { 'approved'=>'<span class="badge bg-success">OPEN</span>', 'closed'=>'<span class="badge bg-secondary">CLOSE</span>', 'rejected'=>'<span class="badge bg-danger">Ditolak</span>', default=>'<span class="badge bg-warning text-dark">Pending</span>' } ?></td>
    <td class="small"><?= e(format_waktu($r['created_at'])) ?></td><td class="action-col">
      <form method="post" action="" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
      <?php if ($r['status']==='pending'): ?>
        <?php if (akses_target_valid($r['portal'],$r['target_table'],$r['role'])): ?><button type="submit" name="action" value="approve" class="btn btn-sm btn-success">Buka Akses</button><?php else: ?><span class="text-mute small">Portal belum terintegrasi</span><?php endif; ?>
        <button type="submit" name="action" value="reject" class="btn btn-sm btn-outline-danger">Tolak</button>
      <?php elseif ($r['status']==='approved'): ?><button type="submit" name="action" value="close" class="btn btn-sm btn-outline-secondary">Tutup Akses</button>
      <?php else: ?><span class="text-mute small">-</span><?php endif; ?></form>
    </td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
</section>
<?php require __DIR__.'/footer.php'; ?>
