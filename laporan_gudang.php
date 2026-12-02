<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'gudang']);

$pdo = db();

$dari = (string) ($_GET['dari'] ?? date('Y-m-01'));
$sampai = (string) ($_GET['sampai'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $dari = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $sampai = date('Y-m-d'); }
if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }

$stmt = $pdo->prepare("SELECT r.*, k.created_by AS marketing_by, k.created_at AS marketing_at,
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
                      (SELECT d.tindakan FROM retur_tindakan_header h JOIN retur_tindakan_detail d ON d.retur_tindakan_header_id=h.id WHERE h.retur_id=r.id ORDER BY h.id DESC LIMIT 1) AS tindakan_gudang,
                      (SELECT h.created_by FROM retur_tindakan_header h WHERE h.retur_id=r.id ORDER BY h.id DESC LIMIT 1) AS tindakan_by,
                      (SELECT h.created_by FROM gudang_retur_header h WHERE h.retur_id=r.id ORDER BY h.id DESC LIMIT 1) AS gudang_by
                      FROM retur_header r LEFT JOIN komplain_header k ON k.id=r.komplain_id
                      WHERE r.tgl_kembali BETWEEN ? AND ? ORDER BY r.tgl_kembali ASC, r.id ASC");
$stmt->execute([$dari, $sampai]);
$rows = $stmt->fetchAll();

$pageTitle = 'Cetak Laporan Retur Gudang';
require __DIR__ . '/header.php';
?>
<style>
  @page { size: A4 landscape; margin: 12mm 14mm; }
  .laporan-kop { text-align: center; margin-bottom: 14px; }
  .laporan-kop h1 { font-size: 18pt; margin: 0; }
  .laporan-kop .sub { font-size: 10pt; }
  .laporan-tabel { width: 100%; min-width: 1400px; border-collapse: collapse; table-layout: fixed; }
  .laporan-tabel th, .laporan-tabel td { border: 1px solid #333; padding: 4px 5px; vertical-align: top; font-size: 11pt; white-space: normal; overflow-wrap: break-word; word-break: normal; hyphens: auto; }
  .laporan-tabel thead th { background: #e9ecef; font-weight: 700; }
  .laporan-tabel .status-cell { font-size: 8pt !important; white-space: nowrap !important; }
  .laporan-ringkas { margin-top: 10px; font-size: 10pt; }
  @media print {
    body { background: #fff !important; }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .table-responsive-mcp { overflow: visible !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body, .card-header { padding: 0 !important; border: 0 !important; background: #fff !important; }
    .laporan-tabel { table-layout: fixed !important; width: 100% !important; min-width: 0 !important; }
    .laporan-tabel th, .laporan-tabel td { white-space: normal !important; overflow-wrap: break-word !important; word-break: normal !important; hyphens: auto; }
    .laporan-tabel thead th { font-size: 11pt !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
    .laporan-kop { margin-bottom: 8px; }
  }
</style>

<section>
  <div class="page-heading no-print">
    <div>
      <h1>Cetak Laporan Retur Gudang</h1>
      <div class="page-subtitle">Laporan barang kembalian dan hasil pemeriksaan gudang</div>
    </div>
  </div>

  <div class="card card-mcp no-print">
    <div class="card-header">Filter Periode</div>
    <div class="card-body">
      <form method="get" action="" class="row g-3 align-items-end">
        <div class="col-12 col-md-4">
          <label class="form-label">Start date</label>
          <input type="date" class="form-control" name="dari" value="<?= e($dari) ?>" required>
        </div>
        <div class="col-12 col-md-4">
          <label class="form-label">End date</label>
          <input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>" required>
        </div>
        <div class="col-12 col-md-4 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary">Tampilkan</button>
          <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-body">
      <div class="laporan-kop">
        <h1>Laporan Retur Gudang</h1>
        <div class="sub">Periode: <?= e(format_tanggal($dari)) ?> s/d <?= e(format_tanggal($sampai)) ?></div>
        <div class="sub">Dicetak oleh: <?= e($user['nama'] ?? '-') ?> &middot; <?= e(format_waktu(date('Y-m-d H:i:s'))) ?></div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada retur pada periode ini.</div>
      <?php else: ?>
        <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
          <div class="table-responsive-mcp">
          <table class="laporan-tabel">
            <thead>
              <tr>
                <th style="width:4%">No</th>
                <th style="width:6%">No SJ</th>
                <th style="width:9%">Customer</th>
                <th style="width:9%">Dicatat marketing</th>
                <th style="width:9%">Dicatat satpam</th>
                <th style="width:7%">Alasan satpam</th>
                <th style="width:8%">Hasil cek gudang</th>
                <th style="width:8%">Ket. produksi</th>
                <th style="width:9%">Tindakan Gudang</th>
                <th style="width:12%">Item</th>
                <th style="width:8%">Status</th>
                <th style="width:7%">User Created</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; foreach ($rows as $r): ?>
                <tr>
                  <td><?= $no ?></td>
                  <td><?= e($r['no_sj']) ?></td>
                  <td><?= e($r['customer']) ?></td>
                  <td class="small"><?= $r['marketing_by'] ? e(user_nama($r['marketing_by'])) : '-' ?></td>
                  <td class="small">
                    <?= e(user_nama($r['created_by'])) ?><br>
                    <span class="text-mute"><?= e(format_waktu($r['created_at'])) ?></span>
                  </td>
                  <td><?= e(alasan_teks($r['alasan'], $r['alasan_lain'] ?? '')) ?></td>
                  <td><?= $r['asal_usul'] ? e(ucfirst((string) $r['asal_usul'])) : '-' ?></td>
                  <td class="small">
                    <?= e($r['jenis_penyelesaian_produksi'] ?: '-') ?>
                    <?php if (!empty($r['produksi_selesai_by'])): ?>
                      <br><span class="text-mute"><?= e(user_nama($r['produksi_selesai_by'])) ?> &middot; <?= e(format_waktu($r['produksi_selesai_at'])) ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="small"><?= e($r['tindakan_gudang'] ?: '-') ?></td>
                  <td class="small"><?= e(ringkasan_item_lengkap((int) $r['id'])) ?></td>
                  <td class="status-cell"><?= strtoupper((string) $r['status']) ?></td>
                  <td class="small user-cell"><?= e($r['gudang_by'] ? user_nama($r['gudang_by']) : ($r['tindakan_by'] ? user_nama($r['tindakan_by']) : '-')) ?></td>
                </tr>
                <?php $no++; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="laporan-ringkas"><strong>Total retur:</strong> <?= count($rows) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
