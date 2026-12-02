<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'marketing']);

$pdo = db();

$dari = (string) ($_GET['dari'] ?? date('Y-m-01'));
$sampai = (string) ($_GET['sampai'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $dari = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $sampai = date('Y-m-d'); }
if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }

$stmtRetur = $pdo->prepare("SELECT k.*,
    (SELECT p.keterangan FROM produksi_retur_header p WHERE p.komplain_id=k.id ORDER BY p.id DESC LIMIT 1) AS keterangan_produksi
    FROM komplain_header k WHERE k.jenis='retur' AND k.tgl_komplain BETWEEN ? AND ?
    ORDER BY k.tgl_komplain ASC, k.id ASC");
$stmtRetur->execute([$dari, $sampai]);
$rowsRetur = $stmtRetur->fetchAll();

$stmtSaja = $pdo->prepare("SELECT k.*,
    (SELECT d.tindakan FROM komplain_tindakan_header h JOIN komplain_tindakan_detail d ON d.komplain_tindakan_header_id=h.id WHERE h.komplain_id=k.id ORDER BY h.id DESC LIMIT 1) AS tindakan_produksi
    FROM komplain_header k
    WHERE k.jenis='komplain_saja' AND k.tgl_komplain BETWEEN ? AND ?
    ORDER BY k.tgl_komplain ASC, k.id ASC");
$stmtSaja->execute([$dari, $sampai]);
$rowsSaja = $stmtSaja->fetchAll();

$items = [];
foreach (array_merge($rowsRetur, $rowsSaja) as $r) {
    $d = $pdo->prepare('SELECT ukuran, jumlah, jumlah_kg, satuan, keterangan FROM komplain_detail WHERE komplain_header_id=? ORDER BY id');
    $d->execute([(int) $r['id']]);
    $items[(int) $r['id']] = $d->fetchAll();
}

$pageTitle = 'Cetak Laporan Komplain';
require __DIR__ . '/header.php';
?>
<style>
  @page { size: A4 landscape; margin: 12mm 14mm; }
  .laporan-kop { text-align: center; margin-bottom: 14px; }
  .laporan-kop h1 { font-size: 18pt; margin: 0; }
  .laporan-kop .sub { font-size: 10pt; }
  .laporan-tabel { width: 100%; min-width: 1500px; border-collapse: collapse; }
  .laporan-tabel { table-layout: fixed; }
  .laporan-tabel th, .laporan-tabel td { border: 1px solid #333; padding: 4px 5px; vertical-align: top; font-size: 11pt; white-space: normal; overflow-wrap: anywhere; word-break: break-word; hyphens: auto; }
  .laporan-tabel thead th { background: #e9ecef; font-weight: 700; }
  .laporan-ringkas { margin-top: 10px; font-size: 10pt; }
  @media print {
    body { background: #fff !important; }
    .table-responsive-mcp { overflow: visible !important; }
    .laporan-tabel { table-layout: fixed !important; width: 100% !important; min-width: 0 !important; }
    .laporan-tabel th, .laporan-tabel td {
      white-space: normal !important;
      overflow-wrap: anywhere !important;
      word-break: break-word !important;
      hyphens: auto;
      padding: 3px 4px !important;
    }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body, .card-header { padding: 0 !important; border: 0 !important; background: #fff !important; }
    .laporan-tabel .user-cell { white-space: normal !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel thead th { font-size: 11pt !important; }
    .laporan-tabel .tgl-cell, .laporan-tabel th:first-child { white-space: nowrap !important; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
    .laporan-kop { margin-bottom: 8px; }
  }
</style>

<section>
  <div class="page-heading no-print">
    <div>
      <h1>Cetak Laporan Komplain</h1>
      <div class="page-subtitle">Laporan keluhan mutu &amp; penyelesaiannya oleh marketing</div>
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
        <h1>Laporan Komplain / Keluhan Mutu</h1>
        <div class="sub">Periode: <?= e(format_tanggal($dari)) ?> s/d <?= e(format_tanggal($sampai)) ?></div>
        <div class="sub">Dicetak oleh: <?= e($user['nama'] ?? '-') ?> &middot; <?= e(format_waktu(date('Y-m-d H:i:s'))) ?></div>
      </div>

      <?php
      $tabsLaporan = [
        ['id' => 'tabRetur', 'label' => 'Komplain Dengan Retur', 'rows' => $rowsRetur, 'produksi' => true],
        ['id' => 'tabSaja',  'label' => 'Komplain Saja',        'rows' => $rowsSaja,  'produksi' => false],
      ];
      ?>
      <ul class="nav nav-tabs flex-nowrap overflow-auto mb-3 no-print" role="tablist">
        <?php foreach ($tabsLaporan as $tab): ?>
          <li class="nav-item">
            <button class="nav-link <?= $tab['id'] === 'tabRetur' ? 'active' : '' ?>" type="button"
                    data-bs-toggle="tab" data-bs-target="#<?= $tab['id'] ?>">
              <?= e($tab['label']) ?> <span class="badge bg-secondary"><?= count($tab['rows']) ?></span>
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="field-hint small no-print mb-2">Saat dicetak, hanya tab yang sedang aktif yang tampil.</div>

      <div class="tab-content">
        <?php foreach ($tabsLaporan as $tab): ?>
          <?php
          $totalItemTab = 0;
          foreach ($tab['rows'] as $rr) { $totalItemTab += count($items[(int) $rr['id']] ?? []); }
          ?>
          <div class="tab-pane fade <?= $tab['id'] === 'tabRetur' ? 'show active' : '' ?>" id="<?= $tab['id'] ?>">
            <?php if (!$tab['rows']): ?>
              <div class="empty-state">Tidak ada komplain pada tab ini.</div>
            <?php else: ?>
              <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
                <div class="table-responsive-mcp">
                <table class="laporan-tabel">
                  <thead>
                    <tr>
                      <th style="width:4%">No</th>
                      <th style="width:6%">No SJ</th>
                      <th style="width:8%">Customer</th>
                      <th style="width:7%">No. MCP</th>
                      <th style="width:7%">Tgl Kirim</th>
                      <th style="width:8%">Kategori</th>
                      <th style="width:8%">Tgl Komplain</th>
                      <th style="width:10%">Item</th>
                      <th style="width:5%">Jml Retur</th>
                      <th style="width:5%">Jml (KG)</th>
                      <th style="width:10%">Remark</th>
                      <th style="width:8%">Jenis Komplain</th>
                      <?php if (!$tab['produksi']): ?><th style="width:9%">Tindakan Produksi</th><?php endif; ?>
                      <th style="width:5%">User</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $no = 1; foreach ($tab['rows'] as $r): ?>
                      <?php $det = $items[(int) $r['id']] ?: [['ukuran' => '-', 'jumlah' => '-', 'jumlah_kg' => 0, 'satuan' => '-', 'keterangan' => '-']]; ?>
                      <?php foreach ($det as $i => $d): ?>
                        <tr>
                          <?php if ($i === 0): ?>
                            <td rowspan="<?= count($det) ?>"><?= $no ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e($r['no_sj']) ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e($r['customer']) ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e($r['no_mcp'] ?: '-') ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e($r['tgl_kirim'] ? date('d-M-y', strtotime((string) $r['tgl_kirim'])) : '-') ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e($r['kategori'] ?: '-') ?></td>
                            <td class="tgl-cell" rowspan="<?= count($det) ?>"><?= e(date('d-M-y', strtotime((string) $r['tgl_komplain']))) ?></td>
                          <?php endif; ?>
                          <td><?= e($d['ukuran']) ?></td>
                          <td><?= e(format_angka($d['jumlah'])) ?> <?= e($d['satuan']) ?></td>
                          <td><?= e(format_angka($d['jumlah_kg'] ?? 0)) ?> KG</td>
                          <td><?= e($d['keterangan']) ?></td>
                          <?php if ($i === 0): ?>
                            <td rowspan="<?= count($det) ?>"><?= e($tab['produksi'] ? 'Komplain + Retur' : 'Komplain Saja') ?></td>
                            <?php if (!$tab['produksi']): ?>
                              <td rowspan="<?= count($det) ?>"><?= e($r['tindakan_produksi'] ?? '-') ?></td>
                            <?php endif; ?>
                            <td class="user-cell" rowspan="<?= count($det) ?>"><?= e(user_nama($r['created_by'])) ?></td>
                          <?php endif; ?>
                        </tr>
                      <?php endforeach; ?>
                      <?php $no++; ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
              <div class="laporan-ringkas">
                <strong>Total komplain:</strong> <?= count($tab['rows']) ?> &nbsp;|&nbsp; <strong>Total item:</strong> <?= $totalItemTab ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
