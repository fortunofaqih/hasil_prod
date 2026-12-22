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
    p.id AS produksi_id, p.jenis_selesai, p.jenis_selesai_lain, p.tindakan_perbaikan
    FROM komplain_header k
    LEFT JOIN produksi_retur_header p ON p.id=(
        SELECT ph.id FROM produksi_retur_header ph
        WHERE ph.komplain_id=k.id OR EXISTS (
            SELECT 1 FROM retur_header rr WHERE rr.id=ph.retur_id AND rr.komplain_id=k.id
        )
        ORDER BY ph.id DESC LIMIT 1
    )
    WHERE k.jenis='retur' AND k.tgl_komplain BETWEEN ? AND ?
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

// Retur mandiri Satpam: pisahkan dari komplain agar tidak menghitung dua kali.
$stmtMandiri = $pdo->prepare("SELECT r.*, -CAST(r.id AS SIGNED) AS laporan_id,
    r.tgl_kembali AS tgl_komplain, NULL AS no_mcp, NULL AS tgl_kirim, NULL AS kategori,
    p.id AS produksi_id, p.jenis_selesai, p.jenis_selesai_lain, p.tindakan_perbaikan
    FROM retur_header r LEFT JOIN produksi_retur_header p ON p.id=(
        SELECT ph.id FROM produksi_retur_header ph WHERE ph.retur_id=r.id ORDER BY ph.id DESC LIMIT 1
    ) WHERE r.komplain_id IS NULL AND r.tgl_kembali BETWEEN ? AND ?
    ORDER BY r.tgl_kembali ASC, r.id ASC");
$stmtMandiri->execute([$dari, $sampai]);
$rowsMandiri = $stmtMandiri->fetchAll();
foreach ($rowsMandiri as &$r) { $r['id'] = (int) $r['laporan_id']; }
unset($r);

// Order Ulang: data dari tabel order_ulang dengan filter tanggal_order
$stmtOrderUlang = $pdo->prepare("SELECT o.*, u.nama AS input_by FROM order_ulang o
    LEFT JOIN users u ON u.id=o.user_created
    WHERE o.tanggal_order BETWEEN ? AND ?
    ORDER BY o.tanggal_order ASC, o.id ASC");
$stmtOrderUlang->execute([$dari, $sampai]);
$rowsOrderUlang = $stmtOrderUlang->fetchAll();

$items = [];
foreach (array_merge($rowsRetur, $rowsSaja) as $r) {
    $d = $pdo->prepare('SELECT ukuran, jumlah, jumlah_kg, satuan, keterangan FROM komplain_detail WHERE komplain_header_id=? ORDER BY id');
    $d->execute([(int) $r['id']]);
    $items[(int) $r['id']] = $d->fetchAll();
}

$mandiriDetail = $pdo->prepare('SELECT ukuran, jumlah, jumlah_kg, satuan, keterangan FROM retur_detail WHERE retur_header_id=? ORDER BY id');
foreach ($rowsMandiri as $r) {
    $mandiriDetail->execute([-(int) $r['id']]);
    $items[(int) $r['id']] = $mandiriDetail->fetchAll();
}

// Penyebab retur adalah data per ukuran, bukan data per shift.
$penyebab = [];
$prodDetail = $pdo->prepare('SELECT ukuran, penyebab_retur, tindakan FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
foreach (array_merge($rowsRetur, $rowsMandiri) as $r) {
    if (empty($r['produksi_id'])) { continue; }
    $prodDetail->execute([(int) $r['produksi_id']]);
    $perUkuran = [];
    foreach ($prodDetail->fetchAll() as $d) {
        $uk = trim((string) $d['ukuran']);
        $ket = trim((string) ($d['penyebab_retur'] ?? ''));
        if ($ket === '') { $ket = trim((string) ($d['tindakan'] ?? '')); }
        if ($ket !== '') { $perUkuran[$uk][] = $ket; }
    }
    foreach ($perUkuran as $uk => $listKet) {
        $penyebab[(int) $r['id']][$uk] = implode("\n", array_unique($listKet));
    }
}

function marketing_teks($v): string {
    return trim((string) $v) !== '' ? (string) $v : '-';
}
function marketing_multiline($v): string {
    return str_replace(["\r\n", "\r", "\n"], ['<br style="mso-data-placement:same-cell">', '<br style="mso-data-placement:same-cell">', '<br style="mso-data-placement:same-cell">'], e((string) $v));
}
function marketing_jenis_penyelesaian(array $r): string {
    $jenis = strtolower(trim((string) ($r['jenis_selesai'] ?? '')));
    return match ($jenis) {
        'revisi' => 'Revisi', 'afal' => 'Afal', 'masuk stok' => 'Masuk Stok',
        'other' => trim((string) ($r['jenis_selesai_lain'] ?? '')) ?: 'Other',
        default => '-',
    };
}

$tabsLaporan = [
    ['id' => 'tabRetur', 'label' => 'Komplain Dengan Retur', 'rows' => $rowsRetur, 'produksi' => true],
    ['id' => 'tabSaja', 'label' => 'Komplain Saja', 'rows' => $rowsSaja, 'produksi' => false],
    ['id' => 'tabMandiri', 'label' => 'Retur Mandiri Satpam', 'rows' => $rowsMandiri, 'produksi' => true],
    ['id' => 'tabOrderUlang', 'label' => 'Order Ulang', 'rows' => $rowsOrderUlang, 'produksi' => false],
];
$tabAktif = in_array($_GET['tab'] ?? '', ['tabRetur','tabSaja','tabMandiri','tabOrderUlang'], true) ? $_GET['tab'] : 'tabRetur';

// Satu renderer untuk website, cetak dan Excel agar kolom selalu sinkron.
function render_marketing_table(array $tab, array $items, array $penyebab): void {
?>
                <table class="laporan-tabel">
                  <thead>
                    <tr>
                      <th style="width:3%">No</th>
                      <th style="width:5%">No SJ</th>
                      <th style="width:6%">Customer</th>
                      <th style="width:5%">No. MCP</th>
                      <th style="width:6%">Tgl Kirim</th>
                      <th style="width:5%">Kategori</th>
                      <th style="width:5%"><?= $tab['id'] === 'tabMandiri' ? 'Tgl Kembali' : 'Tgl Komplain' ?></th>
                      <th style="width:6%">Item</th>
                      <th style="width:4%">Jml Retur</th>
                      <th style="width:5%">Jml (KG)</th>
                      <th style="width:6%">Remark</th>
                      <th style="width:6%">Jenis Komplain</th>
                      <th style="width:7%">Jenis Penyelesaian</th>
                      <th style="width:7%">Penyebab Retur</th>
                      <th style="width:10%">Tindakan Perbaikan</th>
                      <th style="width:4%">User</th>
                      <th style="width:10%">Ket. Lainnya</th>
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
                            <td rowspan="<?= count($det) ?>"><?= e($tab['id'] === 'tabMandiri' ? 'Retur Mandiri Satpam' : ($tab['produksi'] ? 'Komplain + Retur' : 'Komplain Saja')) ?></td>
                            <td rowspan="<?= count($det) ?>"><?= e(marketing_jenis_penyelesaian($r)) ?></td>
                          <?php endif; ?>
                          <td class="produksi-text"><?= marketing_multiline($penyebab[(int) $r['id']][trim((string) $d['ukuran'])] ?? '-') ?></td>
                          <?php if ($i === 0): ?>
                            <td class="produksi-text" rowspan="<?= count($det) ?>"><?= marketing_multiline(marketing_teks($tab['produksi'] ? ($r['tindakan_perbaikan'] ?? '') : ($r['tindakan_produksi'] ?? ''))) ?></td>
                            <td class="user-cell" rowspan="<?= count($det) ?>"><?= e(user_nama($r['created_by'])) ?></td>
                            <td class="produksi-text" rowspan="<?= count($det) ?>"><?= marketing_multiline(marketing_teks($r['ket_lainnya'] ?? '')) ?></td>
                          <?php endif; ?>
                        </tr>
                      <?php endforeach; ?>
                      <?php $no++; ?>
                    <?php endforeach; ?>
                  </tbody>
                </table>
<?php
}

// Renderer khusus tabel Order Ulang
function render_order_ulang_table(array $tab): void {
?>
                <table class="laporan-tabel">
                  <thead>
                    <tr>
                      <th style="width:4%">No</th>
                      <th style="width:10%">Tgl Order</th>
                      <th style="width:12%">Customer</th>
                      <th style="width:12%">Item / Ukuran</th>
                      <th style="width:10%">Alasan</th>
                      <th style="width:10%">No. MCP/SO</th>
                      <th style="width:10%">No. SPK/SOP</th>
                      <th style="width:8%">Roll (KG)</th>
                      <th style="width:8%">Potong (KG)</th>
                      <th style="width:8%">Afalan (KG)</th>
                      <th style="width:8%">Afalan Bahan (KG)</th>
                      <th style="width:8%">Selisih (KG)</th>
                      <th style="width:10%">Remarks</th>
                      <th style="width:8%">User</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php $no = 1; foreach ($tab['rows'] as $r): ?>
                      <tr>
                        <td><?= $no++ ?></td>
                        <td class="tgl-cell"><?= e(date('d-M-y', strtotime((string) $r['tanggal_order']))) ?></td>
                        <td><?= e($r['customer']) ?></td>
                        <td><?= e($r['item_ukuran']) ?></td>
                        <td><?= e($r['alasan']) ?></td>
                        <td><?= e($r['no_mcp_so']) ?></td>
                        <td><?= e($r['no_spk_sop']) ?></td>
                        <td><?= e(format_desimal($r['hasil_roll'])) ?></td>
                        <td><?= e(format_desimal($r['hasil_potong'])) ?></td>
                        <td><?= e(format_desimal($r['afalan'])) ?></td>
                        <td><?= e(format_desimal($r['afalan_bahan'])) ?></td>
                        <td><?= e(format_desimal($r['selisih'])) ?></td>
                        <td><?= e($r['remarks'] ?? '-') ?></td>
                        <td><?= e(user_nama($r['user_created'] ?? null)) ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
<?php
}

if (($_GET['export'] ?? '') === 'excel') {
    $tab = $tabsLaporan[array_search($tabAktif, array_column($tabsLaporan, 'id'), true)];
    $suffix = match ($tabAktif) { 'tabSaja' => 'komplain_saja', 'tabMandiri' => 'retur_mandiri', 'tabOrderUlang' => 'order_ulang', default => 'retur' };
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_marketing_' . $suffix . '_' . $dari . '_' . $sampai . '.xls"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse}th,td{border:1px solid #333;vertical-align:top;white-space:normal}th{background:#e9ecef}td{mso-number-format:"\\@"}.produksi-text{white-space:normal;overflow-wrap:anywhere}</style></head><body>';
    echo '<h3>' . e($tab['label']) . '</h3><p>Periode: ' . e($dari) . ' s/d ' . e($sampai) . '</p>';
    if ($tabAktif === 'tabOrderUlang') {
        render_order_ulang_table($tab);
    } else {
        render_marketing_table($tab, $items, $penyebab);
    }
    echo '</body></html>';
    exit;
}

$pageTitle = 'Cetak Laporan Komplain';
require __DIR__ . '/header.php';
?>
<style>
  @page { size: 330mm 210mm; margin: 8mm; }
  .laporan-kop { text-align: center; margin-bottom: 14px; }
  .laporan-kop h1 { font-size: 18pt; margin: 0; }
  .laporan-kop .sub { font-size: 10pt; }
  .laporan-tabel { width: 100%; min-width: 2220px; border-collapse: collapse; }
  .laporan-tabel { table-layout: fixed; }
  .laporan-tabel th, .laporan-tabel td { border: 1px solid #333; padding: 4px 5px; vertical-align: top; font-size: 11pt; white-space: normal; overflow-wrap: anywhere; word-break: break-word; hyphens: auto; }
  .laporan-tabel thead th { background: #e9ecef; font-weight: 700; }
  .laporan-tabel td.produksi-text { white-space: normal; overflow-wrap: anywhere; }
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
      padding: 2px 3px !important;
      font-size: 8pt !important;
      line-height: 1.2 !important;
    }
    .laporan-tabel td.produksi-text { white-space: normal !important; }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body, .card-header { padding: 0 !important; border: 0 !important; background: #fff !important; }
    .laporan-tabel .user-cell { white-space: normal !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel thead th { font-size: 8pt !important; }
    .laporan-tabel th:first-child { white-space: nowrap !important; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
    .laporan-kop { margin-bottom: 8px; }
    .laporan-kop h1 { font-size: 15pt !important; }
    .laporan-kop .sub, .laporan-ringkas { font-size: 8pt !important; }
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
        <input type="hidden" name="tab" id="marketingTabAktif" value="<?= e($tabAktif) ?>">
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
          <button type="submit" name="export" value="excel" class="btn btn-outline-primary"><i class="bi bi-file-earmark-excel"></i> Export Excel</button>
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


      <ul class="nav nav-tabs flex-nowrap overflow-auto mb-3 no-print" role="tablist">
        <?php foreach ($tabsLaporan as $tab): ?>
          <li class="nav-item">
            <button class="nav-link <?= $tab['id'] === $tabAktif ? 'active' : '' ?>" type="button"
                    data-bs-toggle="tab" data-bs-target="#<?= $tab['id'] ?>">
              <?= e($tab['label']) ?> <span class="badge bg-secondary"><?= count($tab['rows']) ?></span>
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="field-hint small no-print mb-2">Cetak dan Export Excel mengikuti tab yang sedang aktif.</div>

      <div class="tab-content">
        <?php foreach ($tabsLaporan as $tab): ?>
          <?php
          $totalItemTab = 0;
          foreach ($tab['rows'] as $rr) { $totalItemTab += count($items[(int) $rr['id']] ?? []); }
          ?>
          <div class="tab-pane fade <?= $tab['id'] === $tabAktif ? 'show active' : '' ?>" id="<?= $tab['id'] ?>">
            <?php if (!$tab['rows']): ?>
              <div class="empty-state">Tidak ada komplain pada tab ini.</div>
            <?php else: ?>
              <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
                <div class="table-responsive-mcp">
                <?php if ($tab['id'] === 'tabOrderUlang'): ?>
                <?php render_order_ulang_table($tab); ?>
                <?php else: ?>
                <?php render_marketing_table($tab, $items, $penyebab); ?>
                <?php endif; ?>
              </div>
              <div class="laporan-ringkas">
                <strong><?= $tab['id'] === 'tabMandiri' ? 'Total retur:' : 'Total komplain:' ?></strong> <?= count($tab['rows']) ?> &nbsp;|&nbsp; <strong>Total item:</strong> <?= $totalItemTab ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<script>
(() => {
  const field = document.getElementById('marketingTabAktif');
  document.querySelectorAll('[data-bs-target="#tabRetur"], [data-bs-target="#tabSaja"], [data-bs-target="#tabMandiri"], [data-bs-target="#tabOrderUlang"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', () => { field.value = btn.dataset.bsTarget.slice(1); });
  });
})();
</script>
<?php require __DIR__ . '/footer.php'; ?>
