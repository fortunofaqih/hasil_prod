<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'manager']);
$pdo = db();
$rekapTabs = ['marketing'=>'Marketing','satpam'=>'Satpam','produksi'=>'Produksi','gudang'=>'Gudang'];
$tab = (string) ($_GET['tab'] ?? 'marketing');
if (!isset($rekapTabs[$tab])) { $tab = 'marketing'; }
function rekap_date($v, string $default): string {
    if (!is_string($v) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $v)) return $default;
    [$y,$m,$d] = array_map('intval', explode('-', $v));
    return checkdate($m,$d,$y) ? $v : $default;
}
$dari = rekap_date($_GET['dari'] ?? null, date('Y-m-01'));
$sampai = rekap_date($_GET['sampai'] ?? null, date('Y-m-d'));
if ($dari > $sampai) { [$dari,$sampai] = [$sampai,$dari]; }
if ($tab === 'satpam') {
$stmt = $pdo->prepare('SELECT r.* FROM retur_header r WHERE r.tgl_kembali BETWEEN ? AND ? ORDER BY r.tgl_kembali ASC, r.id ASC');
$stmt->execute([$dari, $sampai]);
$rows = $stmt->fetchAll();

$items = [];
foreach ($rows as $r) {
    $d = $pdo->prepare('SELECT ukuran, jumlah, satuan, keterangan FROM retur_detail WHERE retur_header_id=? ORDER BY id');
    $d->execute([(int) $r['id']]);
    $items[(int) $r['id']] = $d->fetchAll();
}

$totalItem = 0;
foreach ($items as $arr) { $totalItem += count($arr); }

$pageTitle = 'Rekap Retur';
require __DIR__ . '/header.php';
?>
<style>
  @page { size: A4 landscape; margin: 14mm 12mm; }
  .laporan-kop { text-align: center; margin-bottom: 14px; }
  .laporan-kop h1 { font-size: 18pt; margin: 0; }
  .laporan-kop .sub { font-size: 10pt; }
  .laporan-tabel { width: 100%; min-width: 1180px; border-collapse: collapse; }
  .laporan-tabel th, .laporan-tabel td { border: 1px solid #333; padding: 4px 5px; vertical-align: top; font-size: 9pt; overflow-wrap: anywhere; }
  .laporan-tabel thead th { background: #e9ecef; font-weight: 700; }
  .laporan-ringkas { margin-top: 10px; font-size: 10pt; }
  @media print {
    body { background: #fff !important; }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body, .card-header { padding: 0 !important; border: 0 !important; background: #fff !important; }
    .laporan-tabel { width: 100% !important; min-width: 0 !important; table-layout: fixed !important; }
    .table-responsive-mcp { overflow: visible !important; width: 100% !important; max-width: none !important; }
    .mobile-scroll-hint { display: none !important; }
    .laporan-tabel th, .laporan-tabel td { overflow-wrap: break-word !important; word-break: normal !important; white-space: normal !important; }
    .laporan-tabel thead th { white-space: nowrap !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
    .laporan-kop { margin-bottom: 8px; }
  }
</style>

<section>
<div class="no-print mb-3">
  <h1>Rekap Retur</h1>
  <div class="page-subtitle">Laporan per departemen berdasarkan periode</div>
  <ul class="nav nav-tabs flex-nowrap overflow-auto mt-3">
  <?php foreach ($rekapTabs as $key => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['tab'=>$key,'dari'=>$dari,'sampai'=>$sampai])) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
  </ul>
</div>

  <div class="page-heading no-print">
    <div>
      <h1>Laporan Barang Kembalian</h1>
      <div class="page-subtitle">Cetak laporan harian satpam berdasarkan tanggal barang kembali</div>
    </div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>laporan_retur.php">&larr; Kembali</a>
  </div>

  <div class="card card-mcp no-print">
    <div class="card-header">Filter Periode</div>
    <div class="card-body">
      <form method="get" action="" class="row g-3 align-items-end">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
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
        <h1>Laporan Barang Kembalian</h1>
        <div class="sub">Periode: <?= e(format_tanggal($dari)) ?> s/d <?= e(format_tanggal($sampai)) ?></div>
        <div class="sub">Dicetak oleh: <?= e($user['nama'] ?? '-') ?> &middot; <?= e(format_waktu(date('Y-m-d H:i:s'))) ?></div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada barang kembalian pada periode ini.</div>
      <?php else: ?>
        <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
        <div class="table-responsive-mcp">
          <table class="laporan-tabel">
            <thead>
              <tr>
                <th style="width:4%">No</th>
                <th style="width:9%">No SJ</th>
                <th style="width:9%">Nopol</th>
                <th style="width:9%">Sopir</th>
                <th style="width:8%">Jam Masuk</th>
                <th style="width:12%">Customer</th>
                <th style="width:12%">Alasan</th>
                <th style="width:13%">Item</th>
                <th style="width:6%">Jumlah</th>
                <th style="width:6%">Satuan</th>
                <th style="width:12%">Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php $no = 1; foreach ($rows as $r): ?>
                <?php $det = $items[(int) $r['id']] ?: [['ukuran' => '-', 'jumlah' => '-', 'satuan' => '-', 'keterangan' => '-']]; ?>
                <?php foreach ($det as $i => $d): ?>
                  <tr>
                    <?php if ($i === 0): ?>
                      <td rowspan="<?= count($det) ?>"><?= $no ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e($r['no_sj']) ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e($r['nopol']) ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e($r['nama_sopir']) ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e(!empty($r['jam_masuk_mobil']) ? substr((string) $r['jam_masuk_mobil'], 0, 5) : '-') ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e($r['customer']) ?></td>
                      <td rowspan="<?= count($det) ?>"><?= e(alasan_teks($r['alasan'], $r['alasan_lain'] ?? '')) ?></td>
                    <?php endif; ?>
                    <td><?= e($d['ukuran']) ?></td>
                    <td><?= e(format_angka($d['jumlah'])) ?></td>
                    <td><?= e($d['satuan']) ?></td>
                    <td><?= e($d['keterangan']) ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php $no++; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="laporan-ringkas">
          <strong>Total retur:</strong> <?= count($rows) ?> &nbsp;|&nbsp; <strong>Total item:</strong> <?= $totalItem ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; return; }

if ($tab === 'produksi') {
$produksiJenis = ($_GET['produksi_jenis'] ?? '') === 'komplain_saja' ? 'komplain_saja' : 'retur';
$produksiSaja = $produksiJenis === 'komplain_saja';
$produksiJudul = $produksiSaja ? 'Laporan Produksi - Komplain Tanpa Retur' : 'Laporan Produksi Retur';
if ($produksiSaja) {
    // JSON disimpan oleh form_saja; pilih tindakan terakhir per komplain.
    $stmt = $pdo->query("SELECT h.*, k.customer, k.no_sj, k.kategori, k.no_mcp,
        (SELECT d.tindakan FROM komplain_tindakan_detail d WHERE d.komplain_tindakan_header_id=h.id ORDER BY d.id DESC LIMIT 1) AS tindakan
        FROM komplain_tindakan_header h JOIN komplain_header k ON k.id=h.komplain_id
        WHERE k.jenis='komplain_saja' AND h.id=(SELECT MAX(h2.id) FROM komplain_tindakan_header h2 WHERE h2.komplain_id=k.id)
        ORDER BY h.tgl_tindakan,h.id");
    $itemsStmt = $pdo->prepare("SELECT ukuran,jumlah,satuan,keterangan AS ket_keluhan,'' AS penyebab_retur,'' AS tindakan FROM komplain_detail WHERE komplain_header_id=? ORDER BY id");
    $rows = [];
    foreach ($stmt->fetchAll() as $h) {
        $decoded = json_decode((string) ($h['detail_produksi_json'] ?? ''), true);
        $shifts = [];
        foreach (is_array($decoded) ? $decoded : [] as $s) {
            if (!is_array($s) || !isset($s['tgl_produksi'])) { continue; }
            $shifts[] = $s + array_fill_keys(['shift','no_mesin','nama_operator','nama_mandor','nama_kabag','nama_qc','bruto','bobin','netto'], null);
        }
        $dates = $shifts ? array_column($shifts, 'tgl_produksi') : [$h['tgl_tindakan']];
        $match = false;
        foreach ($dates as $date) { if ($date >= $dari && $date <= $sampai) { $match = true; break; } }
        if (!$match) { continue; }
        $h['jenis_selesai'] = null;
        $h['tindakan_perbaikan'] = $h['tindakan'];
        $h['keterangan'] = null;
        $itemsStmt->execute([(int)$h['komplain_id']]);
        $items = $itemsStmt->fetchAll() ?: [['ukuran'=>'-', 'jumlah'=>null,'satuan'=>'-', 'penyebab_retur'=>'','tindakan'=>'']];
        if (!$shifts) { $shifts = [array_fill_keys(['tgl_produksi','shift','no_mesin','nama_operator','nama_mandor','nama_kabag','nama_qc','bruto','bobin','netto'], null)]; }
        $rows[] = ['header'=>$h,'items'=>$items,'shifts'=>$shifts];
    }
} else {
$stmt = $pdo->prepare("SELECT p.*,
    COALESCE(k.customer, r.customer) AS customer,
    COALESCE(k.no_sj, r.no_sj) AS no_sj,
    COALESCE(k.no_komplain, r.no_retur) AS no_ref,
    k.kategori AS kategori, k.no_mcp AS no_mcp, COALESCE(p.komplain_id,r.komplain_id) AS sumber_komplain_id
    FROM produksi_retur_header p
    LEFT JOIN retur_header r ON r.id=p.retur_id
    LEFT JOIN komplain_header k ON k.id=COALESCE(p.komplain_id,r.komplain_id)
    WHERE EXISTS (SELECT 1 FROM produksi_retur_shift s WHERE s.produksi_retur_header_id=p.id AND s.tgl_produksi BETWEEN ? AND ?)
       OR (NOT EXISTS (SELECT 1 FROM produksi_retur_shift s WHERE s.produksi_retur_header_id=p.id)
           AND COALESCE(p.tgl_produksi, p.tgl_tindakan) BETWEEN ? AND ?)
    ORDER BY p.tgl_produksi ASC, p.id ASC");
$stmt->execute([$dari, $sampai, $dari, $sampai]);
$headerRows = $stmt->fetchAll();

$rows = [];
$shiftStmt = $pdo->prepare('SELECT * FROM produksi_retur_shift WHERE produksi_retur_header_id=? ORDER BY urut,id');
foreach ($headerRows as $h) {
    $d = $pdo->prepare('SELECT ukuran, jumlah, satuan, penyebab_retur, tindakan FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
    $d->execute([(int) $h['id']]);
    $items = $d->fetchAll();
    if (!$items) {
        $items = [['ukuran' => '-', 'jumlah' => 0, 'satuan' => '-', 'penyebab_retur' => '', 'tindakan' => '']];
    }
    // Catatan Marketing per ukuran; retur mandiri memakai catatan item Satpam.
    $keluhanStmt = !empty($h['sumber_komplain_id'])
        ? $pdo->prepare('SELECT ukuran,keterangan FROM komplain_detail WHERE komplain_header_id=? ORDER BY id')
        : $pdo->prepare('SELECT ukuran,keterangan FROM retur_detail WHERE retur_header_id=? ORDER BY id');
    $keluhanStmt->execute([(int) ($h['sumber_komplain_id'] ?: ($h['retur_id'] ?? 0))]);
    $keluhanMap = [];
    foreach ($keluhanStmt->fetchAll() as $kd) {
        $ket = trim((string) ($kd['keterangan'] ?? ''));
        if ($ket !== '') { $keluhanMap[trim((string) $kd['ukuran'])][] = $ket; }
    }
    foreach ($items as &$it) {
        $it['ket_keluhan'] = implode("\n", array_unique($keluhanMap[trim((string) $it['ukuran'])] ?? []));
        $it['keluhan_satpam'] = empty($h['sumber_komplain_id']);
    }
    unset($it);
    $shiftStmt->execute([(int) $h['id']]);
    $shifts = $shiftStmt->fetchAll() ?: [$h];
    $rows[] = ['header' => $h, 'items' => $items, 'shifts' => $shifts];
}

}

$kolom = ['No','Customer','No SJ','No. MCP','Status','Tgl Produksi','Shift','No Mesin','Operator','Mandor','Kabag',
          'QC','Bruto','Bobin','Netto','Tgl Tindakan','Jenis Penyelesaian','Tindakan Perbaikan','Keterangan','Kategori',
          'Ukuran','Jumlah','Satuan','Penyebab Retur','User Created'];

if ($produksiSaja) { $kolom[17] = 'Tindakan Selanjutnya'; }

function val_tgl($v): string { return $v ? date('d-M-y', strtotime((string) $v)) : '-'; }
function val_angka($v): string { return $v === null ? '-' : number_format((float) $v, 2, ',', '.'); }
function val_teks($v): string { return trim((string) $v) !== '' ? (string) $v : '-'; }
function val_jenis(array $h): string
{
    $j = strtolower((string) ($h['jenis_selesai'] ?? ''));
    if ($j === 'other') {
        return strtoupper(trim((string) ($h['jenis_selesai_lain'] ?? '')) ?: 'OTHER');
    }
    return $j !== '' ? ucfirst($j) : '-';
}

// Render yang sama untuk layar, cetak, dan Excel: tidak ada perkalian item x shift.
function render_produksi_rows(array $rows): void {
    $cell = static function ($value, int $span = 1, bool $first = false, bool $longText = false): void {
        echo '<td' . ($span > 1 ? ' rowspan="' . $span . '"' : '')
            . ' style="vertical-align:middle;border:1px solid #333;'
            . ($first ? 'border-top:2px solid #333;' : '')
            . ($longText ? 'min-width:180px;white-space:pre-wrap;overflow-wrap:anywhere;word-break:break-word;' : '') . '">'
            . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</td>';
    };
    foreach ($rows as $index => $row) {
        $h = $row['header']; $items = $row['items']; $shifts = $row['shifts'];
        $ns = count($shifts); $ni = count($items); $n = max($ns, $ni);
        for ($i=0; $i<$n; $i++) {
            $first = $i === 0;
            echo '<tr' . ($first ? ' class="retur-group-start"' : '') . '>';
            if ($first) {
                foreach ([$index+1, $h['customer'], $h['no_sj'], val_teks($h['no_mcp'] ?? ''), strtoupper((string) $h['status'])] as $v) { $cell($v, $n, true); }
            }
            if ($i < $ns) {
                $s = $shifts[$i]; $span = $i === $ns-1 ? $n-$i : 1;
                foreach ([val_tgl($s['tgl_produksi']), $s['shift'] ? 'Shift '.$s['shift'] : '-', val_teks($s['no_mesin']),
                    val_teks($s['nama_operator']), val_teks($s['nama_mandor']), val_teks($s['nama_kabag']), val_teks($s['nama_qc']),
                    val_angka($s['bruto']), val_angka($s['bobin']), val_angka($s['netto'])] as $v) { $cell($v, $span, $first); }
            }
            if ($first) {
                foreach ([val_tgl($h['tgl_tindakan']), val_jenis($h)] as $v) { $cell($v, $n, true); }
                $cell(val_teks($h['tindakan_perbaikan'] ?? ''), $n, true, true);
                foreach ([val_teks($h['keterangan']), val_teks($h['kategori'])] as $v) { $cell($v, $n, true); }
            }
            if ($i < $ni) {
                $it = $items[$i]; $span = $i === $ni-1 ? $n-$i : 1;
                foreach ([val_teks($it['ukuran']), val_angka($it['jumlah']), val_teks($it['satuan'])] as $v) { $cell($v, $span, $first); }
                $ket = trim((string) ($it['ket_keluhan'] ?? ''));
                $cause = trim((string) (($it['penyebab_retur'] ?? '') ?: ($it['tindakan'] ?? '')));
                $bagian = [];
                if ($ket !== '') { $bagian[] = (!empty($it['keluhan_satpam']) ? 'Ket. Satpam: ' : 'Ket. Keluhan: ') . $ket; }
                if ($cause !== '') { $bagian[] = 'Penyebab Produksi: ' . $cause; }
                $cell($bagian ? implode("\n", $bagian) : '-', $span, $first, true);
            }
            if ($first) { $cell(user_nama($h['created_by']), $n, true); }
            echo '</tr>';
        }
    }
}

if (($_GET['export'] ?? '') === 'excel') {
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_produksi_' . ($produksiSaja ? 'komplain_saja_' : '') . date('Ymd') . '.xls"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF";
    echo '<table border="1"><thead><tr>';
    foreach ($kolom as $k) { echo '<th>' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '</th>'; }
    echo '</tr></thead><tbody>';
    render_produksi_rows($rows);
    echo '</tbody></table>';
    exit;
}

$pageTitle = 'Rekap Retur';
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
    .laporan-tabel td[style*='white-space:pre-wrap'] { min-width: 0 !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
  }
</style>

<section>
<div class="no-print mb-3">
  <h1>Rekap Retur</h1>
  <div class="page-subtitle">Laporan per departemen berdasarkan periode</div>
  <ul class="nav nav-tabs flex-nowrap overflow-auto mt-3">
  <?php foreach ($rekapTabs as $key => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['tab'=>$key,'dari'=>$dari,'sampai'=>$sampai])) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
  </ul>
</div>


  <div class="page-heading no-print">
    <div><h1>Cetak <?= e($produksiJudul) ?></h1><div class="page-subtitle"><?= $produksiSaja ? 'Tindak lanjut komplain tanpa retur' : 'Laporan tindak lanjut produksi &amp; BON' ?></div></div>
  </div>

  <ul class="nav nav-tabs flex-nowrap overflow-auto mb-3 no-print">
    <?php foreach (['retur'=>'Komplain Dengan Retur','komplain_saja'=>'Komplain Tanpa Retur'] as $key=>$label): ?>
      <li class="nav-item"><a class="nav-link <?= $produksiJenis === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['dari'=>$dari,'sampai'=>$sampai,'produksi_jenis'=>$key,'tab'=>'produksi'])) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <div class="card card-mcp no-print">
    <div class="card-header">Filter Periode</div>
    <div class="card-body">
      <form method="get" action="" class="row g-3 align-items-end">
        <input type="hidden" name="produksi_jenis" value="<?= e($produksiJenis) ?>">
        <input type="hidden" name="tab" value="produksi">
        <div class="col-12 col-md-3"><label class="form-label">Start date</label>
          <input type="date" class="form-control" name="dari" value="<?= e($dari) ?>" required></div>
        <div class="col-12 col-md-3"><label class="form-label">End date</label>
          <input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>" required></div>
        <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary">Tampilkan</button>
          <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak PDF</button>
          <a class="btn btn-outline-primary" href="<?= BASE_URL ?>rekap_retur.php?tab=produksi&export=excel&produksi_jenis=<?= e($produksiJenis) ?>&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>">
            <i class="bi bi-file-earmark-excel"></i> Export Excel</a>
        </div>
      </form>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-body">
      <div class="laporan-kop">
        <h1><?= e($produksiJudul) ?></h1>
        <div class="sub">Periode: <?= e(format_tanggal($dari)) ?> s/d <?= e(format_tanggal($sampai)) ?></div>
        <div class="sub">Dicetak oleh: <?= e($user['nama'] ?? '-') ?> &middot; <?= e(format_waktu(date('Y-m-d H:i:s'))) ?></div>
      </div>

      <?php if (!$rows): ?>
        <div class="empty-state">Tidak ada data produksi pada periode ini.</div>
      <?php else: ?>
        <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
        <div class="table-responsive-mcp">
          <table class="laporan-tabel" style="min-width:2180px">
            <thead><tr><?php foreach ($kolom as $k): ?><th><?= e($k) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
              <?php render_produksi_rows($rows); ?>
            </tbody>
          </table>
        </div>
        <div class="laporan-ringkas"><strong>Total data produksi:</strong> <?= count($rows) ?></div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; return; }


if ($tab === 'gudang') {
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

$pageTitle = 'Rekap Retur';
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
<div class="no-print mb-3">
  <h1>Rekap Retur</h1>
  <div class="page-subtitle">Laporan per departemen berdasarkan periode</div>
  <ul class="nav nav-tabs flex-nowrap overflow-auto mt-3">
  <?php foreach ($rekapTabs as $key => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['tab'=>$key,'dari'=>$dari,'sampai'=>$sampai])) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
  </ul>
</div>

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
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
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
<?php require __DIR__ . '/footer.php'; return; }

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
];
$tabAktif = match ($_GET['jenis'] ?? '') { 'komplain_saja' => 'tabSaja', 'mandiri' => 'tabMandiri', default => 'tabRetur' };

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

if (($_GET['export'] ?? '') === 'excel') {
    $exportTab = $tabsLaporan[array_search($tabAktif, array_column($tabsLaporan, 'id'), true)];
    $suffix = match ($tabAktif) { 'tabSaja' => 'komplain_saja', 'tabMandiri' => 'retur_mandiri', default => 'retur' };
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="laporan_marketing_' . $suffix . '_' . $dari . '_' . $sampai . '.xls"');
    header('Pragma: no-cache');
    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"><style>table{border-collapse:collapse}th,td{border:1px solid #333;vertical-align:top;white-space:normal}th{background:#e9ecef}td{mso-number-format:"\\@"}.produksi-text{white-space:normal;overflow-wrap:anywhere}</style></head><body>';
    echo '<h3>' . e($exportTab['label']) . '</h3><p>Periode: ' . e($dari) . ' s/d ' . e($sampai) . '</p>';
    render_marketing_table($exportTab, $items, $penyebab);
    echo '</body></html>';
    exit;
}

$pageTitle = 'Rekap Retur';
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
<div class="no-print mb-3">
  <h1>Rekap Retur</h1>
  <div class="page-subtitle">Laporan per departemen berdasarkan periode</div>
  <ul class="nav nav-tabs flex-nowrap overflow-auto mt-3">
  <?php foreach ($rekapTabs as $key => $label): ?>
    <li class="nav-item"><a class="nav-link <?= $tab === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['tab'=>$key,'dari'=>$dari,'sampai'=>$sampai])) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
  </ul>
</div>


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
        <input type="hidden" name="tab" value="marketing">
        <input type="hidden" name="jenis" id="marketingTabAktif" value="<?= $tabAktif === 'tabMandiri' ? 'mandiri' : ($tabAktif === 'tabSaja' ? 'komplain_saja' : 'retur') ?>">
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
        <?php foreach ($tabsLaporan as $laporanTab): ?>
          <li class="nav-item">
            <button class="nav-link <?= $laporanTab['id'] === $tabAktif ? 'active' : '' ?>" type="button"
                    data-bs-toggle="tab" data-bs-target="#<?= $laporanTab['id'] ?>">
              <?= e($laporanTab['label']) ?> <span class="badge bg-secondary"><?= count($laporanTab['rows']) ?></span>
            </button>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="field-hint small no-print mb-2">Cetak dan Export Excel mengikuti tab yang sedang aktif.</div>

      <div class="tab-content">
        <?php foreach ($tabsLaporan as $laporanTab): ?>
          <?php
          $totalItemTab = 0;
          foreach ($laporanTab['rows'] as $rr) { $totalItemTab += count($items[(int) $rr['id']] ?? []); }
          ?>
          <div class="tab-pane fade <?= $laporanTab['id'] === $tabAktif ? 'show active' : '' ?>" id="<?= $laporanTab['id'] ?>">
            <?php if (!$laporanTab['rows']): ?>
              <div class="empty-state">Tidak ada komplain pada tab ini.</div>
            <?php else: ?>
              <div class="mobile-scroll-hint">Geser tabel ke samping untuk melihat kolom lain &rarr;</div>
                <div class="table-responsive-mcp">
                <?php render_marketing_table($laporanTab, $items, $penyebab); ?>
              </div>
              <div class="laporan-ringkas">
                <strong><?= $laporanTab['id'] === 'tabMandiri' ? 'Total retur:' : 'Total komplain:' ?></strong> <?= count($laporanTab['rows']) ?> &nbsp;|&nbsp; <strong>Total item:</strong> <?= $totalItemTab ?>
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
  document.querySelectorAll('[data-bs-target="#tabRetur"], [data-bs-target="#tabSaja"], [data-bs-target="#tabMandiri"]').forEach(btn => {
    btn.addEventListener('shown.bs.tab', () => { field.value = btn.dataset.bsTarget === '#tabMandiri' ? 'mandiri' : (btn.dataset.bsTarget === '#tabSaja' ? 'komplain_saja' : 'retur'); });
  });
})();
</script>
<?php require __DIR__ . '/footer.php'; ?>
