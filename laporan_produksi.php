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
    .laporan-tabel td[style*='white-space:pre-wrap'] { min-width: 0 !important; }
    .laporan-tabel thead { display: table-header-group; }
    .laporan-tabel tr { break-inside: avoid; page-break-inside: avoid; }
  }
</style>

<section>
  <div class="page-heading no-print">
    <div><h1>Cetak <?= e($produksiJudul) ?></h1><div class="page-subtitle"><?= $produksiSaja ? 'Tindak lanjut komplain tanpa retur' : 'Laporan tindak lanjut produksi &amp; BON' ?></div></div>
  </div>

  <ul class="nav nav-tabs flex-nowrap overflow-auto mb-3 no-print">
    <?php foreach (['retur'=>'Komplain Dengan Retur','komplain_saja'=>'Komplain Tanpa Retur'] as $key=>$label): ?>
      <li class="nav-item"><a class="nav-link <?= $produksiJenis === $key ? 'active' : '' ?>" href="?<?= e(http_build_query(['dari'=>$dari,'sampai'=>$sampai,'produksi_jenis'=>$key])) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <div class="card card-mcp no-print">
    <div class="card-header">Filter Periode</div>
    <div class="card-body">
      <form method="get" action="" class="row g-3 align-items-end">
        <input type="hidden" name="produksi_jenis" value="<?= e($produksiJenis) ?>">
        <div class="col-12 col-md-3"><label class="form-label">Start date</label>
          <input type="date" class="form-control" name="dari" value="<?= e($dari) ?>" required></div>
        <div class="col-12 col-md-3"><label class="form-label">End date</label>
          <input type="date" class="form-control" name="sampai" value="<?= e($sampai) ?>" required></div>
        <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-primary">Tampilkan</button>
          <button type="button" class="btn btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Cetak PDF</button>
          <a class="btn btn-outline-primary" href="<?= BASE_URL ?>laporan_produksi.php?export=excel&produksi_jenis=<?= e($produksiJenis) ?>&dari=<?= e($dari) ?>&sampai=<?= e($sampai) ?>">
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
<?php require __DIR__ . '/footer.php'; ?>
