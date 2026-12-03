<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'gudang']);

$pdo = db();
$act = $_GET['act'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0); // retur_header id
$alasanList = [
    'belum terverifikasi',
    'gagal kirim - customer tutup',
    'gagal kirim - sisa sales kelilingan',
    'keluhan mutu',
    'titipan',
];
$satuanList = ['roll', 'bal', 'KG', 'lembar'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save_tindakan_gudang') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('gudang_retur.php'); }
    $rid = (int) post('retur_id');
    $tindakan = trim((string) post('tindakan'));
    $tgl = (string) post('tgl_tindakan');
    $balik = 'gudang_retur.php?act=form_no_komplain&id=' . $rid;
    if ($tindakan === '' || $tgl === '') {
        set_flash('Tanggal dan Tindakan selanjutnya wajib diisi.', 'danger');
        redirect($balik);
    }
    $r = $pdo->prepare("SELECT * FROM retur_header WHERE id=? AND LOWER(alasan)<>'keluhan mutu'");
    $r->execute([$rid]); $returTindakan = $r->fetch();
    if (!$returTindakan) { set_flash('Data retur tidak ditemukan.', 'danger'); redirect('gudang_retur.php'); }
    tolak_jika_closed($returTindakan['status'], $balik, 'retur_header', $rid);

    try {
        $pdo->beginTransaction();
        $aksesIds = akses_mulai_update($pdo, 'retur_header', $rid);
        $ex = $pdo->prepare('SELECT id FROM retur_tindakan_header WHERE retur_id=? ORDER BY id DESC LIMIT 1');
        $ex->execute([$rid]);
        $headId = (int) $ex->fetchColumn();
        if ($headId) {
            $pdo->prepare("UPDATE retur_tindakan_header SET tgl_tindakan=?, status='closed', modified_by=?, modified_at=? WHERE id=?")
                ->execute([$tgl, user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM retur_tindakan_detail WHERE retur_tindakan_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare("INSERT INTO retur_tindakan_header
                (retur_id, tgl_tindakan, status, created_by, modified_by, created_at, modified_at)
                VALUES (?,?,'closed',?,?,NOW(),NOW())")
                ->execute([$rid, $tgl, user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO retur_tindakan_detail
            (retur_tindakan_header_id, tindakan, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,NOW(),NOW())')
            ->execute([$headId, $tindakan, user_id(), user_id()]);
        $pdo->prepare("UPDATE retur_header SET status='closed', asal_usul=COALESCE(asal_usul, alasan), modified_by=?, modified_at=? WHERE id=?")
            ->execute([user_id(), date('Y-m-d H:i:s'), $rid]);
        akses_selesai_update($pdo, $aksesIds);
        $pdo->commit();
        set_flash('Tindakan selanjutnya tersimpan. Barang kembalian ditutup (CLOSE) oleh gudang.');
        redirect('gudang_retur.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal menyimpan: ' . $ex->getMessage(), 'danger');
        redirect($balik);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'save') {
    if (!csrf_check()) { set_flash('Token tidak valid.', 'danger'); redirect('gudang_retur.php'); }
    $returId = (int) post('retur_id');
    $asal = post('asal_usul');
    if (!in_array($asal, $alasanList, true) || post('tgl_terima') === '') {
        set_flash('Tanggal terima dan asal usul wajib diisi.', 'danger');
        redirect('gudang_retur.php?act=form&id=' . $returId);
    }
    $r = $pdo->prepare('SELECT * FROM retur_header WHERE id=?');
    $r->execute([$returId]); $retur = $r->fetch();
    if (!$retur) { set_flash('Data retur tidak ditemukan.', 'danger'); redirect('gudang_retur.php'); }
    tolak_jika_closed($retur['status'], 'gudang_retur.php?act=form&id=' . $returId, 'retur_header', $returId);
    $jq = $pdo->prepare('SELECT jenis FROM komplain_header WHERE id=?');
    $jq->execute([(int) ($retur['komplain_id'] ?? 0)]);
    $jenisKomplain = $jq->fetchColumn() ?: null;
    $keluhanMutu = retur_keluhan_mutu($retur, $jenisKomplain);

    $ukArr = $_POST['ukuran'] ?? []; $jumArr = $_POST['jumlah'] ?? [];
    $satArr = $_POST['satuan'] ?? []; $beratArr = $_POST['berat_kg'] ?? [];
    if (!is_array($ukArr) || count($ukArr) === 0) {
        set_flash('Minimal satu item barang harus dicatat.', 'danger');
        redirect('gudang_retur.php?act=form&id=' . $returId);
    }
    foreach ($ukArr as $i => $uk) {
        if (trim((string) $uk) === '') { continue; }
        if (!isset($beratArr[$i]) || (float) $beratArr[$i] <= 0) {
            set_flash('Berat Aktual (KG) wajib diisi lebih dari 0 untuk setiap item.', 'danger');
            redirect('gudang_retur.php?act=form&id=' . $returId);
        }
    }

    try {
        $pdo->beginTransaction();
        $aksesIds = akses_mulai_update($pdo, 'retur_header', $returId);
        $exist = $pdo->prepare('SELECT id FROM gudang_retur_header WHERE retur_id=? ORDER BY id DESC LIMIT 1');
        $exist->execute([$returId]); $headId = (int) $exist->fetchColumn();
        if ($headId) {
            $pdo->prepare('UPDATE gudang_retur_header SET tgl_terima=?, status=\'closed\', catatan=?, modified_by=?, modified_at=? WHERE id=?')
                ->execute([post('tgl_terima'), post('catatan'), user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM gudang_retur_detail WHERE gudang_retur_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare('INSERT INTO gudang_retur_header
                (retur_id, tgl_terima, status, catatan, created_by, modified_by, created_at, modified_at)
                VALUES (?,?, \'closed\', ?,?,?,NOW(),NOW())')
                ->execute([$returId, post('tgl_terima'), post('catatan'), user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        $ins = $pdo->prepare('INSERT INTO gudang_retur_detail
            (gudang_retur_header_id, ukuran, jumlah, satuan, berat_kg, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,?,?,?,NOW(),NOW())');
        foreach ($ukArr as $i => $uk) {
            if (trim((string) $uk) === '') { continue; }
            $ins->execute([$headId, trim((string) $uk), (float) ($jumArr[$i] ?? 0), $satArr[$i] ?? 'roll',
                (float) ($beratArr[$i] ?? 0), user_id(), user_id()]);
        }
        if ($keluhanMutu && $aksesIds) {
            $pdo->prepare("UPDATE retur_header SET catatan_gudang=?, modified_by=?, modified_at=? WHERE id=?")
                ->execute([post('catatan'), user_id(), date('Y-m-d H:i:s'), $returId]);
        } elseif ($keluhanMutu) {
            $pdo->prepare("UPDATE retur_header SET status='open', asal_usul='keluhan mutu', catatan_gudang=?,
                           diteruskan_produksi_by=?, diteruskan_produksi_at=?, modified_by=?, modified_at=? WHERE id=?")
                ->execute([post('catatan'), user_id(), date('Y-m-d H:i:s'), user_id(), date('Y-m-d H:i:s'), $returId]);
        } else {
            $pdo->prepare('UPDATE retur_header SET status=\'closed\', asal_usul=?, catatan_gudang=?, modified_by=?, modified_at=? WHERE id=?')
                ->execute([$asal, post('catatan'), user_id(), date('Y-m-d H:i:s'), $returId]);
        }

        // Tutup komplain retur bila tindak lanjut produksi juga sudah selesai (selain keluhan mutu).
        if (!$keluhanMutu && !empty($retur['komplain_id'])) {
            $kid = (int) $retur['komplain_id'];
            $totalProd = (int) $pdo->query("SELECT COUNT(*) FROM produksi_retur_header WHERE komplain_id=$kid")->fetchColumn();
            $openProd = (int) $pdo->query("SELECT COUNT(*) FROM produksi_retur_header WHERE komplain_id=$kid AND status<>'closed'")->fetchColumn();
            if ($totalProd > 0 && $openProd === 0) {
                $pdo->prepare('UPDATE komplain_header SET status=\'closed\', modified_by=?, modified_at=? WHERE id=?')
                    ->execute([user_id(), date('Y-m-d H:i:s'), $kid]);
            }
        }
        akses_selesai_update($pdo, $aksesIds);
        $pdo->commit();
        set_flash($aksesIds ? 'Perubahan tersimpan. Akses edit ditutup; status retur tetap CLOSE.' : ($keluhanMutu
            ? 'Hasil cek: Keluhan Mutu. Barang diteruskan ke produksi; status tetap OPEN sampai produksi menutup.'
            : 'Barang kembalian dicatat dan ditutup (CLOSE) oleh gudang.'));
        redirect('gudang_retur.php');
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        set_flash('Gagal menyimpan: ' . $ex->getMessage(), 'danger');
        redirect('gudang_retur.php?act=form&id=' . $returId);
    }
}

$list = $pdo->query("SELECT r.*, k.no_komplain, k.jenis AS komplain_jenis, k.created_by AS marketing_by, k.created_at AS marketing_at,
                     (SELECT CASE p.jenis_selesai
                          WHEN 'revisi' THEN 'Revisi'
                          WHEN 'afal' THEN 'Afal'
                          WHEN 'masuk stok' THEN 'Masuk Stok'
                          WHEN 'other' THEN COALESCE(NULLIF(TRIM(p.jenis_selesai_lain), ''), 'Other')
                          ELSE NULL END
                        FROM produksi_retur_header p
                        WHERE p.status='closed' AND (p.retur_id=r.id OR
                            (p.retur_id IS NULL AND r.komplain_id IS NOT NULL AND p.komplain_id=r.komplain_id))
                        ORDER BY CASE WHEN p.retur_id=r.id THEN 0 ELSE 1 END, p.id DESC LIMIT 1) AS jenis_penyelesaian_produksi,
                     (SELECT p.id FROM produksi_retur_header p WHERE p.retur_id=r.id OR (r.komplain_id IS NOT NULL AND p.komplain_id=r.komplain_id) ORDER BY p.id DESC LIMIT 1) AS prod_id,
                     (SELECT p.bon_no FROM produksi_retur_header p WHERE p.retur_id=r.id OR (r.komplain_id IS NOT NULL AND p.komplain_id=r.komplain_id) ORDER BY p.id DESC LIMIT 1) AS bon_no
                     FROM retur_header r
                     LEFT JOIN komplain_header k ON k.id=r.komplain_id
                     WHERE LOWER(r.alasan)='keluhan mutu'
                     ORDER BY r.id DESC")->fetchAll();
$listNoKomplain = $pdo->query("SELECT r.*,
                     (SELECT h.id FROM retur_tindakan_header h WHERE h.retur_id=r.id ORDER BY h.id DESC LIMIT 1) AS tindakan_id
                     FROM retur_header r
                     WHERE LOWER(r.alasan)<>'keluhan mutu'
                     ORDER BY r.id DESC")->fetchAll();
$komplainRetur = $pdo->query("SELECT id, no_komplain, no_sj, customer, tgl_komplain, status
                              FROM komplain_header WHERE jenis='retur' ORDER BY id DESC")->fetchAll();

$retur = null; $items = []; $gudangRow = null; $gudangItems = []; $keluhanMutu = false; $sudahDiteruskan = false;
$komplainData = null; $komplainItems = []; $komplainKg = [];
if ($act === 'form' && $id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM retur_header WHERE id=?');
    $stmt->execute([$id]); $retur = $stmt->fetch();
    if ($retur) {
        $stmt = $pdo->prepare('SELECT * FROM retur_detail WHERE retur_header_id=? ORDER BY id');
        $stmt->execute([$id]); $items = $stmt->fetchAll();
        $stmt = $pdo->prepare('SELECT * FROM gudang_retur_header WHERE retur_id=? ORDER BY id DESC LIMIT 1');
        $stmt->execute([$id]); $gudangRow = $stmt->fetch();
        if ($gudangRow) {
            $stmt = $pdo->prepare('SELECT * FROM gudang_retur_detail WHERE gudang_retur_header_id=? ORDER BY id');
            $stmt->execute([$gudangRow['id']]);
            foreach ($stmt->fetchAll() as $d) { $gudangItems[$d['ukuran']] = $d; }
        }
        if (!empty($retur['komplain_id'])) {
            $stmt = $pdo->prepare('SELECT * FROM komplain_header WHERE id=?');
            $stmt->execute([$retur['komplain_id']]); $komplainData = $stmt->fetch();
            if ($komplainData) {
                $stmt = $pdo->prepare('SELECT * FROM komplain_detail WHERE komplain_header_id=? ORDER BY id');
                $stmt->execute([$retur['komplain_id']]); $komplainItems = $stmt->fetchAll();
            }
        }
        $komplainKg = [];
        foreach ($komplainItems as $ki) {
            $komplainKg[$ki['ukuran']] = (float) ($ki['jumlah_kg'] ?? 0);
        }
        $keluhanMutu = retur_keluhan_mutu($retur, $komplainData['jenis'] ?? null);
        $sudahDiteruskan = !empty($retur['diteruskan_produksi_at']) && status_is_open($retur['status']);
    }
}

$statusSekarang = status_filter();
// Hitung satu tiket per komplain, tanpa menghilangkan baris pada kedua card.
// Retur mandiri tetap dihitung berdasarkan ID retur (namespace terpisah).
$unikStatus = [];
foreach ($komplainRetur as $k) {
    $unikStatus['komplain:' . (int) $k['id']] = $k;
}
$unikRetur = [];
foreach ($list as $r) {
    $key = !empty($r['komplain_id'])
        ? 'komplain:' . (int) $r['komplain_id']
        : 'retur:' . (int) $r['id'];
    // Prioritaskan status retur fisik. Jika ada beberapa retur terkait,
    // tiket masih OPEN selama minimal satu retur fisik masih OPEN.
    if (!isset($unikRetur[$key]) || status_is_open($r['status'])) {
        $unikRetur[$key] = $r;
    }
}
foreach ($unikRetur as $key => $r) {
    $unikStatus[$key] = $r;
}
$tabsStatus = status_tabs_dari(array_values($unikStatus), $statusSekarang);
$list = status_pisah($list, $statusSekarang);
$komplainRetur = status_pisah($komplainRetur, $statusSekarang);

$returNoKomplain = null; $tindakanGudang = ''; $tindakanGudangTgl = date('Y-m-d');
if ($act === 'form_no_komplain' && $id > 0) {
    $qr = $pdo->prepare("SELECT * FROM retur_header WHERE id=? AND LOWER(alasan)<>'keluhan mutu'");
    $qr->execute([$id]); $returNoKomplain = $qr->fetch();
    if ($returNoKomplain) {
        $qh = $pdo->prepare('SELECT * FROM retur_tindakan_header WHERE retur_id=? ORDER BY id DESC LIMIT 1');
        $qh->execute([$id]); $th = $qh->fetch();
        if ($th) {
            $tindakanGudangTgl = $th['tgl_tindakan'];
            $qd = $pdo->prepare('SELECT tindakan FROM retur_tindakan_detail WHERE retur_tindakan_header_id=? ORDER BY id DESC LIMIT 1');
            $qd->execute([(int) $th['id']]); $tindakanGudang = (string) $qd->fetchColumn();
        }
    }
}

$pageTitle = 'Retur Gudang';
require __DIR__ . '/header.php';
?>

<?php if ($act === 'form_no_komplain' && $returNoKomplain): ?>
<section>
  <div class="page-heading">
    <div><h1>Tindak Lanjut Barang Kembalian - No Complain</h1>
      <div class="page-subtitle"><?= e($returNoKomplain['no_retur']) ?> &middot; SJ <?= e($returNoKomplain['no_sj']) ?></div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>gudang_retur.php">&larr; Kembali</a>
  </div>
  <?= audit_card($returNoKomplain, 'Audit Input Satpam') ?>
  <form method="post" action=""<?= form_readonly_attr($returNoKomplain['status'] ?? '', 'retur_header', (int) ($returNoKomplain['id'] ?? 0)) ?>>
  <?php if (!status_is_open($returNoKomplain['status'] ?? '')): ?><div class="p-3 pb-0"><?= tombol_request_edit('gudang_retur.php', 'retur_header', (int) $returNoKomplain['id'], 'gudang_retur.php?act=form_no_komplain&id=' . (int) $returNoKomplain['id']) ?></div><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_tindakan_gudang">
    <input type="hidden" name="retur_id" value="<?= (int) $returNoKomplain['id'] ?>">
    <div class="card card-mcp">
      <div class="card-header">Data Barang Kembali</div>
      <div class="card-body">
        <dl class="kv">
          <dt>Customer</dt><dd><?= e($returNoKomplain['customer']) ?></dd>
          <dt>No. SJ</dt><dd><?= e($returNoKomplain['no_sj']) ?></dd>
          <dt>Nopol / Sopir</dt><dd><?= e($returNoKomplain['nopol']) ?> / <?= e($returNoKomplain['nama_sopir']) ?></dd>
          <dt>Tgl Kembali</dt><dd><?= e(format_tanggal($returNoKomplain['tgl_kembali'])) ?></dd>
          <dt>Alasan Kembali</dt><dd><?= e($returNoKomplain['alasan']) ?><?= $returNoKomplain['alasan_lain'] ? ' (' . e($returNoKomplain['alasan_lain']) . ')' : '' ?></dd>
          <dt>Item</dt><dd><?= e(ringkasan_item_lengkap((int) $returNoKomplain['id'])) ?></dd>
          <dt>Status</dt><dd><?= status_tiket($returNoKomplain['status']) ?></dd>
        </dl>
      </div>
    </div>
    <div class="card card-mcp">
      <div class="card-header">Tindakan Gudang</div>
      <div class="card-body">
        <div class="mb-3"><label class="form-label">Tanggal Tindakan</label>
          <input type="date" class="form-control" name="tgl_tindakan" required value="<?= e($tindakanGudangTgl) ?>"></div>
        <div class="mb-3"><label class="form-label">Tindakan selanjutnya <span class="text-danger">*</span></label>
          <textarea class="form-control" name="tindakan" rows="4" required
                    placeholder="Tuliskan tindakan gudang terhadap barang kembalian ini"><?= e($tindakanGudang) ?></textarea></div>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">Simpan &amp; Tutup</button>
  </form>
</section>
<?php elseif ($act === 'form' && $retur): ?>

<section>
  <div class="page-heading">
    <div><h1>Catat Barang Kembalian</h1><div class="page-subtitle">Retur <?= e($retur['no_retur']) ?> &middot; SJ <?= e($retur['no_sj']) ?></div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>gudang_retur.php">&larr; Kembali</a>
  </div>
  <?= audit_card($retur ?: null, 'Audit Input Satpam') ?>
  <?= audit_card($gudangRow ?: null, 'Audit Penerimaan Gudang') ?>
  <?php if (!status_is_open($retur['status'] ?? '')): ?><div class="mb-3"><?= tombol_request_edit('gudang_retur.php', 'retur_header', (int) $retur['id'], 'gudang_retur.php?act=form&id=' . (int) $retur['id']) ?></div><?php endif; ?>
  <form method="post" action=""<?= $sudahDiteruskan ? ' data-readonly' : form_readonly_attr($retur['status'] ?? '', 'retur_header', (int) ($retur['id'] ?? 0)) ?>>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="retur_id" value="<?= (int)$retur['id'] ?>">
    <div class="card card-mcp">
      <div class="card-header">Data Barang Kembali</div>
      <div class="card-body">
        <dl class="kv">
          <dt>Nopol</dt><dd><?= e($retur['nopol']) ?></dd>
          <dt>Sopir</dt><dd><?= e($retur['nama_sopir']) ?></dd>
          <dt>Customer</dt><dd><?= e($retur['customer']) ?></dd>
          <dt>Tgl Kembali</dt><dd><?= e(format_tanggal($retur['tgl_kembali'])) ?></dd>
          <dt>Alasan Satpam</dt><dd><?= alasan_badge($retur['alasan']) ?></dd>
          <dt>Keterangan Satpam</dt><dd><?= e(implode('; ', array_filter(array_column($items, 'keterangan'))) ?: '-') ?></dd>
          <dt>Status</dt><dd><?= status_tiket($retur['status']) ?></dd>
          <dt>Dicatat Satpam</dt><dd><?= user_label($retur['created_by']) ?> &middot; <?= e(format_waktu($retur['created_at'])) ?></dd>
          <?php if ($komplainData): ?>
            <dt>Dicatat Marketing</dt><dd><?= user_label($komplainData['created_by']) ?> &middot; <?= e(format_waktu($komplainData['created_at'])) ?></dd>
            <dt>No. Komplain</dt><dd><?= e($komplainData['no_komplain']) ?></dd>
          <?php endif; ?>
        </dl>
      </div>
    </div>

    <?php if ($komplainData): ?>
      <div class="card card-mcp">
        <div class="card-header">Data Komplain Marketing (Pembanding)</div>
        <div class="card-body">
          <dl class="kv">
            <dt>No. Komplain</dt><dd><?= e($komplainData['no_komplain']) ?></dd>
            <dt>No. SJ</dt><dd><?= e($komplainData['no_sj']) ?></dd>
            <dt>Customer</dt><dd><?= e($komplainData['customer']) ?></dd>
            <dt>Dibuat oleh</dt><dd><?= user_label($komplainData['created_by']) ?></dd>
            <dt>Dibuat pada</dt><dd><?= e(format_waktu($komplainData['created_at'])) ?></dd>
          </dl>
          <div class="table-responsive-mcp mt-3">
            <table class="table table-mcp mb-0" style="min-width:620px">
              <thead><tr><th>Ukuran</th><th>Jumlah Marketing</th><th>Jumlah (KG)</th><th>Satuan</th><th>Keterangan</th></tr></thead>
              <tbody>
                <?php foreach ($komplainItems as $ki): ?>
                  <tr>
                    <td><?= e($ki['ukuran']) ?></td>
                    <td><?= e(format_angka($ki['jumlah'])) ?></td>
                    <td><?= e(format_angka($ki['jumlah_kg'] ?? 0)) ?></td>
                    <td><?= e($ki['satuan']) ?></td>
                    <td><?= e($ki['keterangan']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div class="field-hint mt-2">Bandingkan dengan catatan satpam di bawah, lalu isi jumlah, satuan, dan berat aktual (KG).</div>
        </div>
      </div>
      <?= audit_card($komplainData ?: null, 'Audit Komplain Marketing') ?>
    <?php endif; ?>

    <div class="card card-mcp">
      <div class="card-header">Konfirmasi Gudang</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6"><label class="form-label">Tanggal Terima</label>
            <input type="date" class="form-control" name="tgl_terima" required value="<?= e($gudangRow['tgl_terima'] ?? date('Y-m-d')) ?>"></div>
          <div class="col-12 col-md-6"><label class="form-label">Hasil Cek Gudang <span class="text-danger">*</span></label>
            <select class="form-select" name="asal_usul" required>
              <?php foreach ($alasanList as $a): ?>
                <option value="<?= e($a) ?>" <?= (($retur['asal_usul'] ?? $retur['alasan']) === $a) ? 'selected' : '' ?>><?= e(ucfirst($a)) ?></option>
              <?php endforeach; ?>
            </select></div>
          <div class="col-12"><label class="form-label">Catatan Gudang</label>
            <textarea class="form-control" name="catatan" rows="2"><?= e($gudangRow['catatan'] ?? '') ?></textarea></div>
        </div>
      </div>
    </div>
    <div class="card card-mcp">
      <div class="card-header">Catatan Fisik Barang (Jumlah, Satuan &amp; Berat Aktual)</div>
      <div class="card-body">
        <div class="table-responsive-mcp"><table class="table table-mcp" style="min-width:1000px">
          <thead><tr><th>Ukuran</th><th>Jumlah</th><th>Satuan</th><th>Jumlah Dicatat Gudang</th><th>Satuan Gudang</th><th>BERAT KIRIM (KG)</th><th>Berat Aktual (KG)</th><th>Selisih</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <?php $g = $gudangItems[$it['ukuran']] ?? null; ?>
              <?php $kgM = $komplainKg[$it['ukuran']] ?? (float) ($it['jumlah_kg'] ?? 0); ?>
              <tr>
                <td><?= e($it['ukuran']) ?></td>
                <td class="readonly-field"><?= e(format_angka($it['jumlah'])) ?></td>
                <td><?= e($it['satuan']) ?></td>
                <td><input type="hidden" name="ukuran[]" value="<?= e($it['ukuran']) ?>">
                  <input type="number" step="0.01" min="0" class="form-control form-control-sm" name="jumlah[]"
                         value="<?= e($g['jumlah'] ?? $it['jumlah']) ?>"></td>
                <td><select class="form-select form-select-sm" name="satuan[]">
                    <?php foreach ($satuanList as $s): ?><option value="<?= $s ?>" <?= (($g['satuan'] ?? $it['satuan']) === $s) ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
                  </select></td>
                <td>
                  <input type="text" class="form-control form-control-sm kg-marketing readonly-field" readonly
                         value="<?= e(number_format($kgM, 2, ',', '.')) ?>" aria-label="KG dari marketing">
                </td>
                <td><input type="number" step="0.01" min="0" class="form-control form-control-sm berat-aktual"
                           data-kg-marketing="<?= e((string) $kgM) ?>"
                           name="berat_kg[]" value="<?= e($g['berat_kg'] ?? '0') ?>" required></td>
                <td class="kg-selisih small">-</td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table></div>
      </div>
    </div>
    <?php if ($sudahDiteruskan): ?>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>gudang_retur.php">Menunggu Produksi</a>
    <?php else: ?>
      <button type="submit" class="btn btn-success" data-confirm="<?= $keluhanMutu ? 'Proses ke produksi? Status retur tetap OPEN.' : 'Simpan dan tutup (CLOSE) retur ini?' ?>">
        <?= $keluhanMutu ? 'Proses ke Produksi' : ($gudangRow ? 'Update Data' : 'Simpan &amp; Close') ?>
      </button>
    <?php endif; ?>
  </form>
</section>
<?php else: ?>
<section>
  <div class="page-heading"><div><h1>Antrean Retur Gudang</h1><div class="page-subtitle">Semua barang kembali dicek &amp; dicatat di sini</div></div></div>

  <?= $tabsStatus ?>
  <div class="card card-mcp">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>Komplain Retur Marketing &mdash; Info Bersama <span class="badge bg-secondary"><?= count($komplainRetur) ?></span></span>
      <?php if (count($komplainRetur) > 8): ?>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle-rows="tabelKomplain">Tampilkan semua</button>
      <?php endif; ?>
    </div>
    <div class="card-body p-0">
      <div class="table-toolbar">
        <input type="search" class="form-control form-control-sm" placeholder="Cari no. komplain / SJ / customer..."
               data-filter-table="tabelKomplain" aria-label="Cari komplain retur">
      </div>
      <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
      <?php if (!$komplainRetur): ?><div class="empty-state">Belum ada komplain retur marketing.</div>
      <?php else: ?>
        <div class="table-responsive-mcp table-scroll-box"><table class="table table-mcp mb-0" id="tabelKomplain" style="min-width:680px">
          <thead><tr><th>No. Komplain</th><th>No. SJ</th><th>Customer</th><th>Tanggal</th><th>Status</th></tr></thead>
          <tbody>
            <?php $i = 0; foreach ($komplainRetur as $k): ?>
              <tr class="<?= $i >= 8 ? 'baris-extra d-none' : '' ?>">
                <td><?= e($k['no_komplain']) ?></td><td><?= e($k['no_sj']) ?></td><td><?= e($k['customer']) ?></td>
                <td><?= e(format_tanggal($k['tgl_komplain'])) ?></td><td><?= status_tiket($k['status']) ?></td>
              </tr>
              <?php $i++; endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>Daftar Barang Kembalian - No Complain <span class="badge bg-secondary"><?= count($listNoKomplain) ?></span></span>
    </div>
    <div class="card-body p-0">
      <div class="table-toolbar">
        <input type="search" class="form-control form-control-sm" placeholder="Cari no. retur / SJ / customer..."
               data-filter-table="tabelNoKomplain" aria-label="Cari barang kembalian tanpa komplain">
      </div>
      <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
      <?php if (!$listNoKomplain): ?><div class="empty-state">Belum ada barang kembalian tanpa komplain.</div>
      <?php else: ?>
        <div class="table-responsive-mcp table-scroll-box"><table class="table table-mcp mb-0" id="tabelNoKomplain" style="min-width:900px">
          <thead><tr><th>No. Retur</th><th>No. SJ</th><th>Customer</th><th>Alasan</th><th>Tgl Kembali</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($listNoKomplain as $n): ?><tr>
            <td><?= e($n['no_retur']) ?></td><td><?= e($n['no_sj']) ?></td><td><?= e($n['customer']) ?></td>
            <td><?= e($n['alasan']) ?><?= $n['alasan_lain'] ? ' (' . e($n['alasan_lain']) . ')' : '' ?></td>
            <td><?= e(format_tanggal($n['tgl_kembali'])) ?></td><td><?= status_tiket($n['status']) ?></td>
            <td class="action-col"><a class="btn btn-sm <?= !status_is_open($n['status']) && !akses_edit_dibuka('retur_header', (int)$n['id']) ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                 href="<?= BASE_URL ?>gudang_retur.php?act=form_no_komplain&id=<?= (int) $n['id'] ?>">
                <?= !status_is_open($n['status']) ? (akses_edit_dibuka('retur_header', (int)$n['id']) ? 'Edit' : 'Lihat') : 'Proses' ?></a></td>
          </tr><?php endforeach; ?></tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span>Daftar Barang Kembalian <span class="badge bg-secondary"><?= count($list) ?></span></span>
      <?php if (count($list) > 8): ?>
        <button type="button" class="btn btn-sm btn-outline-secondary" data-toggle-rows="tabelRetur">Tampilkan semua</button>
      <?php endif; ?>
    </div>
    <div class="card-body p-0">
      <div class="table-toolbar">
        <input type="search" class="form-control form-control-sm" placeholder="Cari no. retur / SJ / nopol / customer..."
               data-filter-table="tabelRetur" aria-label="Cari barang kembalian">
      </div>
      <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
      <?php if (!$list): ?><div class="empty-state">Belum ada barang kembalian.</div>
      <?php else: ?>
        <div class="table-responsive-mcp table-scroll-box"><table class="table table-mcp mb-0" id="tabelRetur" style="min-width:1480px">
          <thead><tr><th>No. Retur</th><th>No. SJ</th><th>No. Komplain</th><th>Customer</th><th>Dicatat Marketing</th><th>Dicatat Satpam</th><th>Alasan Satpam</th><th>Hasil Cek Gudang</th><th>Keterangan Penyelesaian (Produksi)</th><th>Item</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
            <?php $i = 0; foreach ($list as $r): ?>
              <tr class="<?= $i >= 8 ? 'baris-extra d-none' : '' ?>">
            <td><?= e($r['no_retur']) ?></td><td><?= e($r['no_sj']) ?></td>
            <td><?= $r['no_komplain'] ? e($r['no_komplain']) : '-' ?></td>
            <td><?= e($r['customer']) ?></td>
            <td class="small">
              <?php if ($r['marketing_by']): ?>
                <?= user_label($r['marketing_by']) ?><br><span class="text-mute"><?= e(format_waktu($r['marketing_at'])) ?></span>
              <?php else: ?>-<?php endif; ?>
            </td>
            <td class="small"><?= user_label($r['created_by']) ?><br><span class="text-mute"><?= e(format_waktu($r['created_at'])) ?></span></td>
            <td><?= alasan_badge($r['alasan']) ?>
            <?php if (!empty($r['alasan_lain'])): ?><div class="text-mute small"><?= e($r['alasan_lain']) ?></div><?php endif; ?>
            </td>
            <td><?= $r['asal_usul'] ? e(ucfirst($r['asal_usul'])) : '<span class="text-mute small">Belum dicek gudang</span>' ?></td>
            <td class="small">
              <?php if (!empty($r['jenis_penyelesaian_produksi'])): ?>
                <?= e($r['jenis_penyelesaian_produksi']) ?><br>
                <span class="text-mute"><?= user_label($r['produksi_selesai_by']) ?> &middot; <?= e(format_waktu($r['produksi_selesai_at'])) ?></span>
              <?php else: ?>-<?php endif; ?>
            </td>
            <td class="small"><?= e(ringkasan_item_lengkap((int) $r['id'])) ?></td><td><?= status_tiket($r['status']) ?></td>
            <td class="action-col">
              <?php if (!status_is_open($r['status'])): ?>
                <a class="btn btn-sm <?= akses_edit_dibuka('retur_header', (int) $r['id']) ? 'btn-outline-primary' : 'btn-outline-secondary' ?>" href="<?= BASE_URL ?>gudang_retur.php?act=form&id=<?= (int)$r['id'] ?>"><?= akses_edit_dibuka('retur_header', (int) $r['id']) ? 'Edit' : 'Lihat' ?></a>
              <?php elseif (!empty($r['diteruskan_produksi_at'])): ?>
                <span class="badge bg-warning text-dark">Menunggu produksi</span>
              <?php else: ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>gudang_retur.php?act=form&id=<?= (int)$r['id'] ?>">Proses</a>
              <?php endif; ?>
              <?php if (!empty($r['bon_no'])): ?>
                <a class="btn btn-sm btn-outline-success" href="<?= BASE_URL ?>bon_retur.php?id=<?= (int) $r['prod_id'] ?>">View Bon</a>
              <?php endif; ?>
            </td>
              </tr>
              <?php $i++; endforeach; ?>
          </tbody>
        </table></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
