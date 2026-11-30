<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'produksi']);

$pdo = db();

$dari = (string) ($_GET['dari'] ?? date('Y-m-01'));
$sampai = (string) ($_GET['sampai'] ?? date('Y-m-d'));
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $dari = date('Y-m-01'); }
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $sampai = date('Y-m-d'); }
if ($dari > $sampai) { [$dari, $sampai] = [$sampai, $dari]; }

$stmt = $pdo->prepare("SELECT p.*,
    COALESCE(k.customer, r.customer) AS customer,
    COALESCE(k.no_sj, r.no_sj) AS no_sj,
    COALESCE(k.no_komplain, r.no_retur) AS no_ref
    FROM produksi_retur_header p
    LEFT JOIN komplain_header k ON k.id=p.komplain_id
    LEFT JOIN retur_header r ON r.id=p.retur_id
    WHERE COALESCE(p.tgl_produksi, p.tgl_tindakan) BETWEEN ? AND ?
    ORDER BY p.tgl_produksi ASC, p.id ASC");
$stmt->execute([$dari, $sampai]);
$headerRows = $stmt->fetchAll();

$rows = [];
foreach ($headerRows as $h) {
    $d = $pdo->prepare('SELECT ukuran, jumlah, satuan, penyebab_retur, tindakan FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
    $d->execute([(int) $h['id']]);
    $items = $d->fetchAll();
    if (!$items) {
        $items = [['ukuran' => '-', 'jumlah' => 0, 'satuan' => '-', 'penyebab_retur' => '', 'tindakan' => '']];
    }
    $rows[] = ['header' => $h, 'items' => $items];
}

$kolom = ['No','Customer','No SJ','Status','Tgl Produksi','Shift','No Mesin','Operator','Mandor','Kabag',
          'Nama QC','Bruto','Bobin','Netto','Tgl Tindakan','Jenis Penyelesaian','Keterangan',
          'Ukuran','Jumlah','Satuan','Penyebab Retur','User Created'];

function val_tgl($v): string { return $v ? date('d-M-y', strtotime((string) $v)) : '-'; }
function val_angka($v): string { return number_format((float) $v, 2, ',', '.'); }
function val_teks($v): string { return trim((string) $v) !== '' ? (string) $v : '-'; }
function val_jenis(array $h): string
{
    $j = strtolower((string) ($h['jenis_selesai'] ?? ''));
    if ($j === 'other') {
        return strtoupper(trim((string) ($h['jenis_selesai_lain'] ?? '')) ?: 'OTHER');
    }
    return $j !== '' ? ucfirst($j) : '-';
}

if (($_GET['export'] ?? '') === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_produksi_' . date('Ymd') . '.xls"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr>';
    foreach ($kolom as $k) { echo '<th>' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '</th>'; }
    echo '</tr></thead><tbody>';
    $no = 1;
    foreach ($rows as $row) {
        $h = $row['header'];
        foreach ($row['items'] as $it) {
            $sel = $it['penyebab_retur'] ?: $it['tindakan'];
            $data = [
                $no, $h['customer'], $h['no_sj'], strtoupper((string) $h['status']),
                val_tgl($h['tgl_produksi']), $h['shift'] ? 'Shift ' . $h['shift'] : '-', val_teks($h['no_mesin']),
                val_teks($h['nama_operator']), val_teks($h['nama_mandor']), val_teks($h['nama_kabag']),
                val_teks($h['nama_qc']), val_angka($h['bruto']), val_angka($h['bobin']), val_angka($h['netto']),
                val_tgl($h['tgl_tindakan']), val_jenis($h), val_teks($h['keterangan']),
                val_teks($it['ukuran']), val_angka($it['jumlah']), val_teks($it['satuan']), val_teks($sel),
                user_nama($h['created_by']),
            ];
            echo '<tr>';
            foreach ($data as $v) { echo '<td>' . htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8') . '</td>'; }
            echo '</tr>';
        }
        $no++;
    }
    echo '</tbody></table>';
    exit;
}

$pageTitle = 'Cetak Laporan Produksi';
require __DIR__ . '/header.php';
?>
<style>
  @page { size: 330mm 210mm; margin: 10mm; }
  .laporan-kop { text-align: center; margin-bottom: 12px; }
  .laporan-kop h1 { font-size: 16pt; margin: 0; }
  .laporan-kop .sub { font-size: 10pt; }
  .laporan-tabel { width: 100%; border-collapse: collapse; }
  .laporan-tabel th, .laporan-tabel td { border: 1px solid #333; padding: 3px 4px; vertical-align: top; font-size: 9pt; }
  .laporan-tabel thead th { background: #e9ecef; font-weight: 700; text-align: center; }
  .laporan-ringkas { margin-top: 10px; font-size: 10pt; }
  @media print {
    body { background: #fff !important; }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .table-responsive-mcp { overflow: visible !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body, .card-header { padding: 0 !important; border: 0 !important; background: #fff !important; }
    .laporan-tabel { min-width: 0 !important; table-layout: auto !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
  }
</style>

<section>
  <div class="page-heading no-print">
    <div><h1>Cetak Laporan Produksi Retur</h1><div class="page-subtitle">Laporan tindak lanjut produksi &amp; BON</div></div>
  </div>

  <div class="card card-mcp no-print">
    <div class="card-header">Filter Periode</div>
    <div class="card-body">
      <form method="get" action="" class="row g-3 align-items-end">
        <div class="col-12 col-md-3"><label class="form-label">Start date</label>
          <input type="date" class="form-control" name="dari" value="<?= e($dari) ?>" required></div>
        <div class="col-12 col-md-3"><label class="form-label">End date</label>
          <input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>" required></div>
        <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary">Tampilkan</button>
          <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak PDF</button>
          <a class="btn btn-outline-primary" href="<?= BASE_URL ?>laporan_produksi.php?export=excel&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>">
            <i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-body">
      <div class="laporan-kop">
        <h1>Laporan Produksi Retur</h1>
        <div class="sub">Periode: <?= e(format_tanggal($dari)) ?> s/d <?= e(format_tanggal($sampai)) ?></div>
        <div class="sub">Dicetak oleh: <?= e($user['nama'] ?? '-') ?> &middot; <?= e(format_waktu(date('Y-m-d H:i:s'))) ?></div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada data produksi pada periode ini.</div>
      <?php else: ?>
        <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
        <div class="table-responsive-mcp">
          <table class="laporan-tabel" style="min-width:1900px">
            <thead><tr><?php foreach ($kolom as $k): ?><th><?= e($k) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
              <?php $no = 1; foreach ($rows as $row): ?>
                <?php $h = $row['header']; $items = $row['items']; ?>
                <?php foreach ($items as $it): ?>
                  <?php $sel = $it['penyebab_retur'] ?: $it['tindakan']; ?>
                  <tr>
                    <td rowspan="<?= count($items) ?>"><?= $no ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e($h['customer']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e($h['no_sj']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= strtoupper((string) $h['status']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= val_tgl($h['tgl_produksi']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= $h['shift'] ? 'Shift ' . e($h['shift']) : '-' ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['no_mesin'])) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['nama_operator'])) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['nama_mandor'])) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['nama_kabag'])) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['nama_qc'])) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= val_angka($h['bruto']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= val_angka($h['bobin']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= val_angka($h['netto']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= val_tgl($h['tgl_tindakan']) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_jenis($h)) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(val_teks($h['keterangan'])) ?></td>
                    <td><?= e(val_teks($it['ukuran'])) ?></td>
                    <td><?= val_angka($it['jumlah']) ?></td>
                    <td><?= e(val_teks($it['satuan'])) ?></td>
                    <td><?= e(val_teks($sel)) ?></td>
                    <td rowspan="<?= count($items) ?>"><?= e(user_nama($h['created_by'])) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php $no++; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="laporan-ringkas"><strong>Total data produksi:</strong> <?= count($rows) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
