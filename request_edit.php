<?php
declare(strict_types=1);
require_once __DIR__.'/config/functions.php';
$user=require_login(['marketing','ppic','qc','gudang','satpam','produksi']);
$pdo=db();
$portalList=['marketing.php'=>'Input DO','ppic.php'=>'Rencana Produksi','qc.php'=>'Quality Control','gudang.php'=>'Ambil Gudang','barang_kembalian.php'=>'Barang Kembalian','komplain.php'=>'Komplain Mutu','produksi_retur.php'=>'Retur Produksi','gudang_retur.php'=>'Retur Gudang'];
$portal=(string)($_GET['portal']??''); $targetTable=(string)($_GET['table']??''); $targetId=(int)($_GET['id']??0);
if (!akses_target_valid($portal,$targetTable,$user['role']) || $targetId<=0) { set_flash('Target tidak valid atau portal belum mendukung akses sekali update.','warning'); redirect('dashboard.php'); }
// Back URL hanya menuju portal dan target yang telah diverifikasi.
$act='form'; $key='id';
if ($portal==='produksi_retur.php' && $targetTable==='retur_header') { $key='retur_id'; }
if ($portal==='produksi_retur.php' && $targetTable==='komplain_header') {
    $q=$pdo->prepare('SELECT jenis FROM komplain_header WHERE id=?'); $q->execute([$targetId]); if ($q->fetchColumn()==='komplain_saja') { $act='form_saja'; }
}
if ($portal==='gudang_retur.php' && str_contains((string)($_GET['back']??''),'act=form_no_komplain')) { $act='form_no_komplain'; }
$back=$portal.'?act='.$act.'&'.$key.'='.$targetId;
$selfUrl='request_edit.php?'.http_build_query(['portal'=>$portal,'table'=>$targetTable,'id'=>$targetId,'back'=>$back]);
if ($_SERVER['REQUEST_METHOD']==='POST' && post('action')==='save') {
    if (!csrf_check()) { set_flash('Token tidak valid.','danger'); redirect($selfUrl); }
    $alasan=trim(post('alasan')); $nama=(string)($user['nama']??'-');
    if ($alasan==='' || strlen($alasan)>65535 || post('portal')!==$portal || post('target_table')!==$targetTable || (int)post('target_id')!==$targetId) { set_flash('Lengkapi alasan dan target yang valid.','danger'); redirect($selfUrl); }
    try {
        $pdo->beginTransaction();
        $st=akses_status_target($pdo,$portal,$targetTable,$targetId,user_id());
        if ($st===false || status_is_open($st)) { throw new PDOException('Hanya data CLOSE yang dapat diajukan.'); }
        $q=$pdo->prepare("SELECT id FROM request_edit_header WHERE requester_id=? AND portal=? AND target_table=? AND target_id=? AND status IN ('pending','approved') LIMIT 1 FOR UPDATE");
        $q->execute([user_id(),$portal,$targetTable,$targetId]); if ($q->fetchColumn()) { throw new PDOException('Sudah ada request pending atau akses aktif untuk data ini.'); }
        $pdo->prepare("INSERT INTO request_edit_header (requester_id,nama,role,portal,target_table,target_id,status,created_by,modified_by,created_at,modified_at) VALUES (?,?,?,?,?,?,'pending',?,?,NOW(),NOW())")->execute([user_id(),$nama,$user['role'],$portal,$targetTable,$targetId,user_id(),user_id()]);
        $rid=(int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO request_edit_detail (request_edit_header_id,alasan,created_by,modified_by,created_at,modified_at) VALUES (?,?,?,?,NOW(),NOW())')->execute([$rid,$alasan,user_id(),user_id()]);
        $pdo->commit(); set_flash('Request edit terkirim ke manager.'); redirect($back);
    } catch (PDOException $ex) { if ($pdo->inTransaction()) { $pdo->rollBack(); } set_flash('Gagal mengirim: '.$ex->getMessage(),'danger'); redirect($selfUrl); }
}
$pageTitle='Request Edit'; require __DIR__.'/header.php';
?>
<section><div class="page-heading"><div><h1>Request Edit</h1><div class="page-subtitle">Ajukan pembukaan akses edit untuk data yang sudah CLOSE</div></div><a class="btn btn-outline-secondary" href="<?= e(BASE_URL.$back) ?>">&larr; Kembali</a></div>
<div class="card card-mcp"><div class="card-header">Form Permintaan</div><div class="card-body"><form method="post" action="">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save"><input type="hidden" name="target_table" value="<?= e($targetTable) ?>"><input type="hidden" name="target_id" value="<?= $targetId ?>"><input type="hidden" name="portal" value="<?= e($portal) ?>">
<div class="mb-3"><label class="form-label">Nama</label><input class="form-control" name="nama" value="<?= e($user['nama']??'-') ?>" readonly></div>
<div class="mb-3"><label class="form-label">Portal yang minta dibuka akses editnya</label><input class="form-control" value="<?= e($portalList[$portal]) ?>" readonly></div>
<div class="mb-3"><label class="form-label">Alasan <span class="text-danger">*</span></label><textarea class="form-control" name="alasan" rows="4" required placeholder="Contoh: salah input jumlah, perlu koreksi data"></textarea></div><button type="submit" class="btn btn-primary">Kirim ke Manager</button></form></div></div></section>
<?php require __DIR__.'/footer.php'; ?>
