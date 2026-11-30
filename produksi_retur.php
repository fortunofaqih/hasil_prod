<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'produksi']);

$pdo = db();
$act = $_GET['act'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0); // komplain_header id

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save_tindakan_saja') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('produksi_retur.php'); }
    $kid = (int) post('komplain_id');
    $tindakan = trim((string) post('tindakan'));
    $tgl = (string) post('tgl_tindakan');
    $balikSaja = 'produksi_retur.php?act=form_saja&id=' . $kid;
    if ($tindakan === '' || $tgl === '') {
        set_flash('Tanggal dan Tindakan selanjutnya wajib diisi.', 'danger');
        redirect($balikSaja);
    }
    $k = $pdo->prepare("SELECT * FROM komplain_header WHERE id=? AND jenis='komplain_saja'");
    $k->execute([$kid]); $komplainSajaPost = $k->fetch();
    if (!$komplainSajaPost) { set_flash('Komplain tidak ditemukan.', 'danger'); redirect('produksi_retur.php'); }

    try {
        $pdo->beginTransaction();
        $ex = $pdo->prepare('SELECT id FROM komplain_tindakan_header WHERE komplain_id=? ORDER BY id DESC LIMIT 1');
        $ex->execute([$kid]);
        $headId = (int) $ex->fetchColumn();
        if ($headId) {
            $pdo->prepare("UPDATE komplain_tindakan_header SET tgl_tindakan=?, status='closed', modified_by=?, modified_at=? WHERE id=?")
                ->execute([$tgl, user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM komplain_tindakan_detail WHERE komplain_tindakan_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare("INSERT INTO komplain_tindakan_header
                (komplain_id, tgl_tindakan, status, created_by, modified_by, created_at, modified_at)
                VALUES (?,?,'closed',?,?,NOW(),NOW())")
                ->execute([$kid, $tgl, user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO komplain_tindakan_detail
            (komplain_tindakan_header_id, tindakan, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,NOW(),NOW())')
            ->execute([$headId, $tindakan, user_id(), user_id()]);
        $pdo->prepare("UPDATE komplain_header SET status='closed', modified_by=?, modified_at=? WHERE id=?")
            ->execute([user_id(), date('Y-m-d H:i:s'), $kid]);
        $pdo->commit();
        set_flash('Tindakan selanjutnya tersimpan. Komplain CLOSE.');
        redirect('produksi_retur.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal menyimpan: ' . $ex->getMessage(), 'danger');
        redirect($balikSaja);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('produksi_retur.php'); }
    $komplainId = (int) post('komplain_id');
    $returId = (int) post('retur_id');
    $keterangan = post('keterangan');
    $balik = $returId > 0 ? 'produksi_retur.php?act=form&retur_id=' . $returId : 'produksi_retur.php?act=form&id=' . $komplainId;
    if ($keterangan === '') {
        set_flash('Keterangan Penyelesaian wajib diisi (termasuk keputusan/afalan bila ada).', 'danger');
        redirect($balik);
    }
    if (post('tgl_tindakan') === '') { set_flash('Tanggal tindakan wajib diisi.', 'danger'); redirect($balik); }

    $jenisSelesai = in_array(post('jenis_selesai'), ['revisi', 'afal', 'masuk stok', 'other'], true) ? post('jenis_selesai') : null;
    $jenisSelesaiLain = trim((string) post('jenis_selesai_lain'));
    if ($jenisSelesai === 'other' && $jenisSelesaiLain === '') {
        set_flash('Isi keterangan untuk Jenis Penyelesaian Other.', 'danger');
        redirect($balik);
    }
    if ($jenisSelesai !== 'other') { $jenisSelesaiLain = null; }
    $tglProduksi = post('tgl_produksi'); $shift = post('shift'); $noMesin = trim((string) post('no_mesin'));
    $namaOperator = trim((string) post('nama_operator')); $namaMandor = trim((string) post('nama_mandor'));
    $namaKabag = trim((string) post('nama_kabag')); $namaQc = trim((string) post('nama_qc'));
    $bruto = post('bruto'); $bobin = post('bobin'); $netto = post('netto');
    if (!$jenisSelesai || $tglProduksi === '' || $shift === '' || $noMesin === '' || $namaOperator === ''
        || $namaMandor === '' || $namaKabag === '' || $namaQc === '' || $bruto === '' || $bobin === '' || $netto === '') {
        set_flash('Lengkapi Detail Produksi dan pilih Jenis Penyelesaian (Revisi/Afal).', 'danger');
        redirect($balik);
    }
    $prefixBon = match ($jenisSelesai) {
        'revisi' => 'BON-REV',
        'afal' => 'BON-AFAL',
        'masuk stok' => 'BON-STOK',
        'other' => 'BON-OTHER',
        default => 'BON',
    };
    $bonNoBaru = $prefixBon . '-' . date('ymd') . '-' . str_pad(
        (string) ((int) $pdo->query('SELECT MAX(id) FROM produksi_retur_header')->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
    $bonAtBaru = date('Y-m-d H:i:s');

    if ($returId > 0) {
        $rr = $pdo->prepare('SELECT * FROM retur_header WHERE id=?');
        $rr->execute([$returId]); $returData = $rr->fetch();
        if (!$returData) { set_flash('Retur tidak ditemukan.', 'danger'); redirect('produksi_retur.php'); }
        tolak_jika_closed($returData['status'], $balik);
        $returKeluhan = [$returId];
        $komplainId = (int) ($returData['komplain_id'] ?? 0);
        if ($komplainId > 0) {
            $k = $pdo->prepare('SELECT * FROM komplain_header WHERE id=?');
            $k->execute([$komplainId]); $komplain = $k->fetch();
            if ($komplain) { tolak_jika_closed($komplain['status'], $balik); }
        }
    } else {
        $k = $pdo->prepare('SELECT * FROM komplain_header WHERE id=?');
        $k->execute([$komplainId]); $komplain = $k->fetch();
        if (!$komplain) { set_flash('Komplain tidak ditemukan.', 'danger'); redirect('produksi_retur.php'); }
        tolak_jika_closed($komplain['status'], $balik);
        $km = $pdo->prepare("SELECT id FROM retur_header WHERE komplain_id=? AND LOWER(alasan)='keluhan mutu'");
        $km->execute([$komplainId]);
        $returKeluhan = array_map('intval', $km->fetchAll(PDO::FETCH_COLUMN));
    }

    $ukArr = $_POST['ukuran'] ?? [];
    $jumArr = $_POST['jumlah'] ?? [];
    $satArr = $_POST['satuan'] ?? [];
    $penyebabArr = $_POST['penyebab_retur'] ?? [];

    try {
        $pdo->beginTransaction();
        $exist = $pdo->prepare('SELECT id FROM produksi_retur_header WHERE ' . ($returId > 0 ? 'retur_id=?' : 'komplain_id=?') . ' ORDER BY id DESC LIMIT 1');
        $exist->execute([$returId > 0 ? $returId : $komplainId]);
        $headId = (int) $exist->fetchColumn();
        if ($headId) {
            $bonLama = $pdo->query("SELECT bon_no, bon_at FROM produksi_retur_header WHERE id=$headId")->fetch();
            $bonNoPakai = $bonLama['bon_no'] ?: $bonNoBaru;
            $bonAtPakai = $bonLama['bon_at'] ?: $bonAtBaru;
            $pdo->prepare("UPDATE produksi_retur_header SET tgl_tindakan=?, keterangan=?, jenis_selesai=?, jenis_selesai_lain=?,
                           tgl_produksi=?, shift=?, no_mesin=?, nama_operator=?, nama_mandor=?, nama_kabag=?, nama_qc=?,
                           bruto=?, bobin=?, netto=?, bon_no=?, bon_at=?, status='closed', modified_by=?, modified_at=? WHERE id=?")
                ->execute([post('tgl_tindakan'), $keterangan, $jenisSelesai, $jenisSelesaiLain, $tglProduksi, $shift, $noMesin,
                    $namaOperator, $namaMandor, $namaKabag, $namaQc, (float) $bruto, (float) $bobin, (float) $netto,
                    $bonNoPakai, $bonAtPakai, user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM produksi_retur_detail WHERE produksi_retur_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare('INSERT INTO produksi_retur_header
                (komplain_id, retur_id, tgl_tindakan, keterangan, jenis_selesai, jenis_selesai_lain, tgl_produksi, shift, no_mesin,
                 nama_operator, nama_mandor, nama_kabag, nama_qc, bruto, bobin, netto, bon_no, bon_at,
                 status, created_by, modified_by, created_at, modified_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'closed\',?,?,NOW(),NOW())')
                ->execute([$komplainId > 0 ? $komplainId : null, $returId > 0 ? $returId : null,
                    post('tgl_tindakan'), $keterangan, $jenisSelesai, $jenisSelesaiLain, $tglProduksi, $shift, $noMesin,
                    $namaOperator, $namaMandor, $namaKabag, $namaQc, (float) $bruto, (float) $bobin, (float) $netto,
                    $bonNoBaru, $bonAtBaru, user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        $ins = $pdo->prepare('INSERT INTO produksi_retur_detail
            (produksi_retur_header_id, ukuran, jumlah, satuan, tindakan, penyebab_retur, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())');
        foreach ($ukArr as $i => $uk) {
            if (trim((string) $uk) === '') { continue; }
            $penyebab = trim((string) ($penyebabArr[$i] ?? ''));
            $ins->execute([$headId, trim((string) $uk), (float) ($jumArr[$i] ?? 0), $satArr[$i] ?? 'roll',
                $penyebab, $penyebab, user_id(), user_id()]);
        }

        // Retur keluhan mutu ditutup oleh produksi; alasan lain tetap ditutup gudang.
        if ($returKeluhan) {
            $placeholder = implode(',', array_fill(0, count($returKeluhan), '?'));
            $waktu = date('Y-m-d H:i:s');
            $uid = user_id();
            $pdo->prepare("UPDATE retur_header SET status='closed', asal_usul=?, keterangan_produksi=?, produksi_selesai_by=?, produksi_selesai_at=?, modified_by=?, modified_at=? WHERE id IN ($placeholder)")
                ->execute(array_merge(
                    ['keluhan mutu', $keterangan, $uid, $waktu, $uid, $waktu],
                    $returKeluhan
                ));
            if ($komplainId > 0) {
                $pdo->prepare('UPDATE komplain_header SET status=\'closed\', keterangan_selesai=?, modified_by=?, modified_at=? WHERE id=?')
                    ->execute(['Tindak lanjut produksi (keluhan mutu): ' . $keterangan, user_id(), date('Y-m-d H:i:s'), $komplainId]);
            }
        } else {
            $openRetur = $komplainId > 0 ? (int) $pdo->query("SELECT COUNT(*) FROM retur_header WHERE komplain_id=$komplainId AND status='open'")->fetchColumn() : 0;
            if ($komplainId > 0 && $openRetur === 0) {
                $pdo->prepare('UPDATE komplain_header SET status=\'closed\', keterangan_selesai=?, modified_by=?, modified_at=? WHERE id=?')
                    ->execute(['Tindak lanjut produksi: ' . $keterangan, user_id(), date('Y-m-d H:i:s'), $komplainId]);
            }
        }
        $pdo->commit();
        set_flash($returKeluhan
            ? 'Tindak lanjut produksi tersimpan. Retur keluhan mutu dan komplain ditutup (CLOSE) oleh produksi.'
            : 'Tindak lanjut produksi tersimpan.');
        redirect('produksi_retur.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal menyimpan: ' . $ex->getMessage(), 'danger');
        redirect($balik);
    }
}

$list = $pdo->query("SELECT k.*, 0 AS dari_retur, (SELECT COUNT(*) FROM produksi_retur_header p WHERE p.komplain_id=k.id) AS sudah,
                     (SELECT p.id FROM produksi_retur_header p WHERE p.komplain_id=k.id ORDER BY p.id DESC LIMIT 1) AS prod_id,
                     (SELECT p.bon_no FROM produksi_retur_header p WHERE p.komplain_id=k.id ORDER BY p.id DESC LIMIT 1) AS bon_no
                     FROM komplain_header k WHERE k.jenis='retur' ORDER BY k.id DESC")->fetchAll();
$listRetur = $pdo->query("SELECT r.id, r.no_retur AS no_komplain, r.no_sj, r.customer, r.status, 1 AS dari_retur,
                          (SELECT COUNT(*) FROM produksi_retur_header p WHERE p.retur_id=r.id) AS sudah,
                          (SELECT p.id FROM produksi_retur_header p WHERE p.retur_id=r.id ORDER BY p.id DESC LIMIT 1) AS prod_id,
                          (SELECT p.bon_no FROM produksi_retur_header p WHERE p.retur_id=r.id ORDER BY p.id DESC LIMIT 1) AS bon_no
                          FROM retur_header r
                          WHERE r.diteruskan_produksi_at IS NOT NULL AND r.komplain_id IS NULL
                            AND (r.status='open' OR r.id IN (SELECT retur_id FROM produksi_retur_header WHERE retur_id IS NOT NULL))
                          ORDER BY r.id DESC")->fetchAll();
$list = array_merge($list, $listRetur);
$returSemua = $pdo->query("SELECT r.no_retur, r.no_sj, r.customer, r.alasan, r.status, r.komplain_id
                           FROM retur_header r WHERE r.alasan='keluhan mutu' ORDER BY r.id DESC")->fetchAll();
$komplainSajaList = $pdo->query("SELECT k.*, (SELECT h.id FROM komplain_tindakan_header h WHERE h.komplain_id=k.id ORDER BY h.id DESC LIMIT 1) AS tindakan_id
                                 FROM komplain_header k WHERE k.jenis='komplain_saja' ORDER BY k.id DESC")->fetchAll();

$statusSekarang = status_filter();
$tabsStatus = status_tabs_dari($list, $statusSekarang);
$list = status_pisah($list, $statusSekarang);
$returSemua = status_pisah($returSemua, $statusSekarang);

$komplain = null; $items = []; $tindakan = []; $penyebab = []; $head = null; $returKeluhan = [];
$returIdGet = (int) ($_GET['retur_id'] ?? 0);
if ($act === 'form' && $returIdGet > 0) {
    $rr = $pdo->prepare('SELECT * FROM retur_header WHERE id=?');
    $rr->execute([$returIdGet]); $returData = $rr->fetch();
    if ($returData) {
        $komplain = [
            'id' => 0, 'no_komplain' => $returData['no_retur'], 'no_sj' => $returData['no_sj'],
            'customer' => $returData['customer'], 'status' => $returData['status'], 'jenis' => 'retur',
            'created_by' => $returData['created_by'], 'created_at' => $returData['created_at'],
            'modified_by' => $returData['modified_by'], 'modified_at' => $returData['modified_at'],
        ];
        $stmt = $pdo->prepare('SELECT * FROM retur_detail WHERE retur_header_id=? ORDER BY id');
        $stmt->execute([$returIdGet]); $items = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT * FROM produksi_retur_header WHERE retur_id=? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$returIdGet]); $head = $stmt->fetch();
        if ($head) {
            $stmt = $pdo->prepare('SELECT * FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
            $stmt->execute([$head['id']]);
            foreach ($stmt->fetchAll() as $d) { $tindakan[$d['ukuran']] = $d['tindakan']; $penyebab[$d['ukuran']] = $d['penyebab_retur'] ?: $d['tindakan']; }
        }
        $returKeluhan = [$returIdGet];
    }
} elseif ($act === 'form' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM komplain_header WHERE id=?');
    $stmt->execute([$id]); $komplain = $stmt->fetch();
    if ($komplain) {
        $stmt = $pdo->prepare('SELECT * FROM komplain_detail WHERE komplain_header_id=? ORDER BY id');
        $stmt->execute([$id]); $items = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT * FROM produksi_retur_header WHERE komplain_id=? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$id]); $head = $stmt->fetch();
        if ($head) {
            $stmt = $pdo->prepare('SELECT * FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
            $stmt->execute([$head['id']]);
            foreach ($stmt->fetchAll() as $d) { $tindakan[$d['ukuran']] = $d['tindakan']; $penyebab[$d['ukuran']] = $d['penyebab_retur'] ?: $d['tindakan']; }
        }
        $km = $pdo->prepare("SELECT id FROM retur_header WHERE komplain_id=? AND LOWER(alasan)='keluhan mutu'");
        $km->execute([$id]); $returKeluhan = array_map('intval', $km->fetchAll(PDO::FETCH_COLUMN));
    }
}

$komplainSaja = null; $tindakanSaja = ''; $tindakanSajaTgl = date('Y-m-d');
if ($act === 'form_saja' && $id > 0) {
    $qs = $pdo->prepare("SELECT * FROM komplain_header WHERE id=? AND jenis='komplain_saja'");
    $qs->execute([$id]); $komplainSaja = $qs->fetch();
    if ($komplainSaja) {
        $qh = $pdo->prepare('SELECT * FROM komplain_tindakan_header WHERE komplain_id=? ORDER BY id DESC LIMIT 1');
        $qh->execute([$id]); $th = $qh->fetch();
        if ($th) {
            $tindakanSajaTgl = $th['tgl_tindakan'];
            $qd = $pdo->prepare('SELECT tindakan FROM komplain_tindakan_detail WHERE komplain_tindakan_header_id=? ORDER BY id DESC LIMIT 1');
            $qd->execute([(int) $th['id']]); $tindakanSaja = (string) $qd->fetchColumn();
        }
    }
}

$pageTitle = 'Retur Produksi';
require __DIR__ . '/header.php';
?>

<?php if ($act === 'form_saja' && $komplainSaja): ?>
<section>
  <div class="page-heading">
    <div><h1>Tindak Lanjut Komplain Tanpa Retur</h1>
      <div class="page-subtitle">Komplain <?= e($komplainSaja['no_komplain']) ?> &middot; SJ <?= e($komplainSaja['no_sj']) ?></div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>produksi_retur.php">&larr; Kembali</a>
  </div>
  <?= audit_card($komplainSaja, 'Audit Komplain Marketing') ?>
  <form method="post" action=""<?= form_readonly_attr($komplainSaja['status'] ?? '') ?>>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_tindakan_saja">
    <input type="hidden" name="komplain_id" value="<?= (int) $komplainSaja['id'] ?>">
    <div class="card card-mcp">
      <div class="card-header">Data Keluhan</div>
      <div class="card-body">
        <dl class="kv">
          <dt>Customer</dt><dd><?= e($komplainSaja['customer']) ?></dd>
          <dt>No. SJ</dt><dd><?= e($komplainSaja['no_sj']) ?></dd>
          <dt>Jenis</dt><dd>Komplain saja (barang tetap diterima customer)</dd>
          <dt>Status</dt><dd><?= status_tiket($komplainSaja['status']) ?></dd>
          <dt>Keterangan Marketing</dt><dd><?= e($komplainSaja['keterangan_selesai'] ?: '-') ?></dd>
        </dl>
      </div>
    </div>
    <div class="card card-mcp">
      <div class="card-header">Tindakan Produksi</div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label">Tanggal Tindakan</label>
          <input type="date" class="form-control" name="tgl_tindakan" required value="<?= e($tindakanSajaTgl) ?>"></div>
        <div class="mb-3"><label class="form-label">Tindakan selanjutnya <span class="text-danger">*</span></label>
          <textarea class="form-control" name="tindakan" rows="4" required
                    placeholder="Tuliskan tindakan lanjutan produksi"><?= e($tindakanSaja) ?></textarea></div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Simpan &amp; Tutup</button>
  </form>
</section>
<?php elseif ($act === 'form' && $komplain): ?>

<section>
  <div class="page-heading">
    <div><h1>Tindak Lanjut Retur</h1><div class="page-subtitle">Komplain <?= e($komplain['no_komplain']) ?> &middot; SJ <?= e($komplain['no_sj']) ?></div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>produksi_retur.php">&larr; Kembali</a>
  </div>
  <?= audit_card($komplain ?: null, 'Audit Komplain Marketing') ?>
  <?= audit_card($head ?: null, 'Audit Tindak Lanjut Produksi') ?>
  <?php if ($returKeluhan): ?>
    <div class="alert alert-info small mb-3"><i class="bi bi-info-circle"></i>
      <?php if ($returIdGet): ?>
        Retur <strong>keluhan mutu</strong> diteruskan gudang. Setelah disimpan, produksi yang menutup (CLOSE) retur ini.
      <?php else: ?>
        Retur ini adalah <strong>keluhan mutu</strong>. Setelah disimpan, admin produksi yang menutup (CLOSE) retur dan komplain; gudang tidak menutup retur ini.
      <?php endif; ?>
    </div>
  <?php endif; ?>
    <form method="post" action=""<?= form_readonly_attr($komplain['status'] ?? '') ?>>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="komplain_id" value="<?= $returIdGet ? 0 : (int)$komplain['id'] ?>">
    <input type="hidden" name="retur_id" value="<?= (int) $returIdGet ?>">
    <div class="card card-mcp">
      <div class="card-header">Data Keluhan</div>
      <div class="card-body">
        <dl class="kv">
          <dt>Customer</dt><dd><?= e($komplain['customer']) ?></dd>
          <dt>No. SJ</dt><dd><?= e($komplain['no_sj']) ?></dd>
          <dt>Status</dt><dd><?= status_tiket($komplain['status']) ?></dd>
        </dl>
      </div>
    </div>
    <div class="card card-mcp">
      <div class="card-header">Detail Produksi</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-4"><label class="form-label">Tanggal Produksi</label>
            <input type="date" class="form-control" name="tgl_produksi" required value="<?= e($head['tgl_produksi'] ?? date('Y-m-d')) ?>"></div>
          <div class="col-12 col-md-4"><label class="form-label">Shift</label>
            <select class="form-select" name="shift" required>
              <option value="">-- Pilih Shift --</option>
              <?php foreach (['1','2','3'] as $s): ?><option value="<?= $s ?>" <?= (($head['shift'] ?? '') === $s) ? 'selected' : '' ?>>Shift <?= $s ?></option><?php endforeach; ?>
            </select></div>
          <div class="col-12 col-md-4"><label class="form-label">No. Mesin</label>
            <input class="form-control" name="no_mesin" required value="<?= e($head['no_mesin'] ?? '') ?>"></div>
          <div class="col-12 col-md-6"><label class="form-label">Nama Operator</label>
            <input class="form-control" name="nama_operator" required value="<?= e($head['nama_operator'] ?? '') ?>"></div>
          <div class="col-12 col-md-6"><label class="form-label">Nama Mandor</label>
            <input class="form-control" name="nama_mandor" required value="<?= e($head['nama_mandor'] ?? '') ?>"></div>
          <div class="col-12 col-md-6"><label class="form-label">Nama Kabag</label>
            <input class="form-control" name="nama_kabag" required value="<?= e($head['nama_kabag'] ?? '') ?>"></div>
          <div class="col-12 col-md-6"><label class="form-label">Nama QC</label>
            <input class="form-control" name="nama_qc" required value="<?= e($head['nama_qc'] ?? '') ?>"></div>
          <div class="col-12 col-md-4"><label class="form-label">Bruto (KG)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="bruto" required value="<?= e($head['bruto'] ?? '') ?>"></div>
          <div class="col-12 col-md-4"><label class="form-label">Bobin (KG)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="bobin" required value="<?= e($head['bobin'] ?? '') ?>"></div>
          <div class="col-12 col-md-4"><label class="form-label">Netto (KG)</label>
            <input type="number" step="0.01" min="0" class="form-control" name="netto" required value="<?= e($head['netto'] ?? '') ?>"></div>
        </div>
      </div>
    </div>
    <div class="card card-mcp">
      <div class="card-header">Rencana Penyelesaian / Perbaikan</div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label">Tanggal Tindakan</label>
          <input type="date" class="form-control" name="tgl_tindakan" required value="<?= e($head['tgl_tindakan'] ?? date('Y-m-d')) ?>"></div>
        <div class="mb-3"><label class="form-label">Jenis Penyelesaian <span class="text-danger">*</span></label>
          <select class="form-select" name="jenis_selesai" required>
            <option value="">-- Pilih Jenis --</option>
            <option value="revisi" <?= (($head['jenis_selesai'] ?? '') === 'revisi') ? 'selected' : '' ?>>Revisi</option>
            <option value="afal" <?= (($head['jenis_selesai'] ?? '') === 'afal') ? 'selected' : '' ?>>Afal</option>
            <option value="masuk stok" <?= (($head['jenis_selesai'] ?? '') === 'masuk stok') ? 'selected' : '' ?>>Masuk Stok</option>
            <option value="other" <?= (($head['jenis_selesai'] ?? '') === 'other') ? 'selected' : '' ?>>Other</option>
          </select>
        </div>
        <div class="mb-3 d-none" id="jenisLainWrap">
          <label class="form-label">Keterangan Jenis Penyelesaian Other <span class="text-danger">*</span></label>
          <input class="form-control" name="jenis_selesai_lain" id="jenis_selesai_lain" maxlength="100"
                 placeholder="Contoh: dibuang" value="<?= e($head['jenis_selesai_lain'] ?? '') ?>">
        </div>
        <div class="mb-3"><label class="form-label">Keterangan (STOKAN/lainnya) <span class="text-danger">*</span></label>
          <textarea class="form-control" name="keterangan" rows="4" required
                    placeholder="Contoh: STOKAN, barang revisi, atau keterangan lainnya"><?= e($head['keterangan'] ?? '') ?></textarea>
          </div>
        <div class="table-responsive-mcp"><table class="table table-mcp" style="min-width:620px">
          <thead><tr><th>Ukuran</th><th>Jumlah</th><th>Satuan</th><th>Penyebab Retur <span class="text-danger">*</span></th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= e($it['ukuran']) ?>
                  <input type="hidden" name="ukuran[]" value="<?= e($it['ukuran']) ?>">
                  <input type="hidden" name="jumlah[]" value="<?= e($it['jumlah']) ?>">
                  <input type="hidden" name="satuan[]" value="<?= e($it['satuan']) ?>">
                </td>
                <td><?= e(format_angka($it['jumlah'])) ?></td><td><?= e($it['satuan']) ?></td>
                <td><input class="form-control form-control-sm" name="penyebab_retur[]" required value="<?= e($penyebab[$it['ukuran']] ?? '') ?>"></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary"><?= $head ? 'Update Data' : ($returKeluhan ? 'Simpan &amp; Tutup (CLOSE)' : 'Simpan Tindak Lanjut') ?></button>
  </form>
</section>
<?php else: ?>
<section>
  <div class="page-heading"><div><h1>Retur Produksi</h1><div class="page-subtitle">Komplain retur dari marketing</div></div></div>

  <?= $tabsStatus ?>
  <div class="card card-mcp">
    <div class="card-header">Retur Keluhan Mutu dari Satpam &mdash; Info Bersama</div>
    <div class="card-body p-0">
      <?php if (!$returSemua): ?><div class="empty-state">Belum ada retur keluhan mutu dari satpam.</div>
      <?php else: ?>
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari data..." class="table table-mcp mb-0" style="min-width:700px">
          <thead><tr><th>No. Retur</th><th>No. SJ</th><th>Customer</th><th>Alasan</th><th>Status</th></tr></thead>
          <tbody><?php foreach ($returSemua as $r): ?><tr>
            <td><?= e($r['no_retur']) ?></td><td><?= e($r['no_sj']) ?></td><td><?= e($r['customer']) ?></td>
            <td><?= alasan_badge($r['alasan']) ?>
              <?php if (!empty($r['alasan_lain'])): ?><div class="text-mute small"><?= e($r['alasan_lain']) ?></div><?php endif; ?></td><td><?= status_tiket($r['status']) ?></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-header">Antrean Komplain No Retur - Dari Marketing</div>
    <div class="card-body p-0">
      <?php if (!$komplainSajaList): ?><div class="empty-state">Belum ada komplain tanpa retur.</div>
      <?php else: ?>
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari data..." class="table table-mcp mb-0" style="min-width:720px">
          <thead><tr><th>No. Komplain</th><th>No. SJ</th><th>Customer</th><th>Tgl Komplain</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($komplainSajaList as $k): ?><tr>
            <td><?= e($k['no_komplain']) ?></td><td><?= e($k['no_sj']) ?></td><td><?= e($k['customer']) ?></td>
            <td><?= e(format_tanggal($k['tgl_komplain'])) ?></td><td><?= status_tiket($k['status']) ?></td>
            <td class="action-col">
              <a class="btn btn-sm <?= $k['tindakan_id'] ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                 href="<?= BASE_URL ?>produksi_retur.php?act=form_saja&id=<?= (int) $k['id'] ?>">
                <?= $k['tindakan_id'] ? 'Lihat' : 'Proses' ?>
              </a>
            </td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-header">Antrean Komplain Retur - Dari Gudang</div>
    <div class="card-body p-0">
      <?php if (!$list): ?><div class="empty-state">Belum ada komplain retur.</div>
      <?php else: ?>
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari data..." class="table table-mcp mb-0" style="min-width:680px">
          <thead><tr><th>No. Komplain</th><th>No. SJ</th><th>Customer</th><th>Status</th><th>Tindak Lanjut</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($list as $k): ?><tr>
            <td><?= e($k['no_komplain']) ?></td><td><?= e($k['no_sj']) ?></td><td><?= e($k['customer']) ?></td>
            <td><?= status_tiket($k['status']) ?></td>
            <td><?= (int)$k['sudah'] > 0 ? '<span class="badge bg-info text-dark">Sudah diisi</span>' : '<span class="badge bg-warning text-dark">Belum</span>' ?></td>
            <td>
              <?php if (status_is_open($k['status'])): ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>produksi_retur.php?act=form<?= !empty($k['dari_retur']) ? '&retur_id=' . (int) $k['id'] : '&id=' . (int) $k['id'] ?>">Proses</a>
              <?php else: ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= BASE_URL ?>produksi_retur.php?act=form<?= !empty($k['dari_retur']) ? '&retur_id=' . (int) $k['id'] : '&id=' . (int) $k['id'] ?>">Lihat</a>
              <?php endif; ?>
              <?php if (!empty($k['bon_no'])): ?>
                <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>bon_retur.php?id=<?= (int) $k['prod_id'] ?>">View Bon</a>
              <?php endif; ?>
            </td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
