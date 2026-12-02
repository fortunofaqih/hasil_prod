<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'produksi', 'gudang', 'manager']);

$id = (int) ($_GET['id'] ?? 0);
$pdo = db();

$stmt = $pdo->prepare("SELECT p.*,
    COALESCE(k.no_sj, r.no_sj) AS no_sj,
    COALESCE(k.customer, r.customer) AS customer,
    k.no_komplain, k.no_mcp, r.no_retur
    FROM produksi_retur_header p
    LEFT JOIN komplain_header k ON k.id=p.komplain_id
    LEFT JOIN retur_header r ON r.id=p.retur_id
    WHERE p.id=?");
$stmt->execute([$id]);
$bon = $stmt->fetch();
if (!$bon) {
    set_flash('BON tidak ditemukan.', 'danger');
    redirect('produksi_retur.php');
}

$det = $pdo->prepare('SELECT ukuran, jumlah, satuan, tindakan, penyebab_retur FROM produksi_retur_detail WHERE produksi_retur_header_id=? ORDER BY id');
$det->execute([$id]);
$items = $det->fetchAll();

$q = $pdo->prepare('SELECT * FROM produksi_retur_shift WHERE produksi_retur_header_id=? ORDER BY urut,id');
$q->execute([$id]);
$shifts = $q->fetchAll() ?: [$bon]; // kompatibilitas transaksi lama
$totals = ['bruto'=>0, 'bobin'=>0, 'netto'=>0];
foreach ($shifts as $s) {
    foreach ($totals as $key => $v) { $totals[$key] += (float) $s[$key]; }
}
$jumlahPerSatuan = [];
foreach ($items as $d) {
    $satuan = strtoupper(trim((string) $d['satuan']));
    $jumlahPerSatuan[$satuan] = ($jumlahPerSatuan[$satuan] ?? 0) + (float) $d['jumlah'];
}
$totalLabel = [];
foreach ($jumlahPerSatuan as $satuan => $jumlah) { $totalLabel[] = format_angka($jumlah).' '.$satuan; }

$jenisSelesai = strtolower((string) ($bon['jenis_selesai'] ?? ''));
$judul = match ($jenisSelesai) {
    'revisi' => 'BON DI REVISI',
    'afal' => 'BON DI AFAL',
    'masuk stok' => 'BON MASUK STOK',
    'other' => 'BON DI ' . strtoupper(trim((string) ($bon['jenis_selesai_lain'] ?? '')) ?: 'LAINNYA'),
    default => 'BON DI AFAL',
};
$revisi = $jenisSelesai === 'revisi';
$noLaporan = (string) ($bon['no_komplain'] ?: $bon['no_retur']);
$noLaporan = preg_replace('/^(RTR|KMP)-/', 'WIP-', $noLaporan) ?: $noLaporan;

$kembali = match ($user['role']) {
    'gudang' => 'gudang_retur.php',
    'produksi' => 'produksi_retur.php',
    'manager' => 'laporan_retur.php',
    default => 'dashboard.php',
};

$pageTitle = $judul;
require __DIR__ . '/header.php';
?>
<style>
  @page { size: A4 portrait; margin: 14mm 12mm; }
  .bon-wrap { max-width: 780px; margin: 0 auto; font-family: Arial, sans-serif; color: #000; }
  .bon-judul { text-align: center; font-weight: 700; font-size: 18pt; margin: 0; }
  .bon-perusahaan { text-align: center; font-weight: 700; font-size: 11pt; margin-top: 2px; }
  .bon-info { display: flex; justify-content: space-between; gap: 20px; margin: 18px 0 12px; font-size: 10pt; }
  .bon-info p { margin: 2px 0; }
  .bon-tabel { width: 100%; border-collapse: collapse; font-size: 10pt; }
  .bon-tabel th, .bon-tabel td { border: 1px solid #000; padding: 6px 8px; vertical-align: top; overflow-wrap: anywhere; }
  .bon-tabel th { text-align: center; font-weight: 700; }
  .bon-total { font-weight: 700; }
  .bon-ttd { display: flex; justify-content: space-around; margin-top: 60px; font-size: 10pt; text-align: center; }
  .bon-ttd div { min-width: 220px; }
  .bon-garis { border: 0; border-top: 1px dashed #999; margin-top: 50px; }
  @media print {
    body { background: #fff !important; }
    .app-header, .app-footer, .no-print, .page-heading { display: none !important; }
    .card, .card-mcp { border: 0 !important; box-shadow: none !important; margin: 0 !important; }
    .card-body { padding: 0 !important; }
    .bon-wrap { max-width: none; }
    .bon-tabel thead { display: table-header-group; }
    .bon-tabel tr, .bon-ttd { break-inside: avoid; page-break-inside: avoid; }
  }
</style>

<section>
  <div class="page-heading no-print">
    <div><h1><?= e($judul) ?></h1><div class="page-subtitle">No. BON <?= e($bon['bon_no'] ?: '-') ?></div></div>
    <div class="d-flex gap-2">
      <button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> CETAK BON</button>
      <a class="btn btn-outline-secondary" href="<?= BASE_URL ?><?= $kembali ?>">&larr; Kembali</a>
    </div>
  </div>

  <div class="card card-mcp">
    <div class="card-body">
      <div class="bon-wrap">
        <h1 class="bon-judul"><?= e($judul) ?></h1>
        <div class="bon-perusahaan">PT. MUTIARACAHYA PLASTINDO</div>

        <div class="bon-info">
          <div>
            <p><strong>No. Bon</strong> : <?= e($bon['bon_no'] ?: '-') ?></p>
            <p><strong>Tanggal</strong> : <?= e($bon['bon_at'] ? date('d/m/Y', strtotime($bon['bon_at'])) : '-') ?></p>
            <p><strong>No. Laporan NG</strong> : <?= e($noLaporan) ?></p>
          </div>
          <div>
            <p><strong>ASAL</strong> : <?= e($bon['customer']) ?></p>
            <p><strong>No. SJ</strong> : <?= e($bon['no_sj']) ?></p>
            <p><strong>No. MCP</strong> : <?= e($bon['no_mcp'] ?: '-') ?></p>
          </div>
        </div>

        <table class="bon-tabel">
          <thead><tr><th style="width:42%">URAIAN</th><th style="width:25%">JUMLAH</th><th style="width:33%">KETERANGAN</th></tr></thead>
          <tbody>
            <?php foreach ($shifts as $i => $s): ?>
              <tr>
                <td>
                  <?php if ($i === 0): ?>
                    <strong><?= e($bon['keterangan'] ?: '-') ?></strong><br>
                    <?php foreach ($items as $d): ?><?= e($d['ukuran']) ?><br><?php endforeach; ?>
                    <?php if (!$items): ?>Tidak ada item.<br><?php endif; ?>
                  <?php endif; ?>
                  <span class="small">Tgl Produksi: <?= e($s['tgl_produksi'] ? date('d/m/Y', strtotime($s['tgl_produksi'])) : '-') ?>
                    &middot; Shift <?= e($s['shift'] ?: '-') ?> &middot; Mesin <?= e($s['no_mesin'] ?: '-') ?></span>
                </td>
                <td>
                  Bruto : <?= e(number_format((float) $s['bruto'], 2, ',', '.')) ?> kg<br>
                  Bobin : <?= e(number_format((float) $s['bobin'], 2, ',', '.')) ?> kg<br>
                  Netto : <?= e(number_format((float) $s['netto'], 2, ',', '.')) ?> kg
                </td>
                <?php if ($i === 0): ?>
                  <td rowspan="<?= count($shifts) ?>">
                    <?php foreach ($items as $d): ?>
                      <div><?php if (count($items)>1): ?><strong><?= e($d['ukuran']) ?>:</strong> <?php endif; ?><?= e($d['penyebab_retur'] ?: ($d['tindakan'] ?: '-')) ?></div>
                    <?php endforeach; ?>
                    <?php if (!$items): ?>-<?php endif; ?>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
            <tr class="bon-total">
              <td>TOTAL: <?= e(implode(', ', $totalLabel) ?: '-') ?></td>
              <td>
                Bruto : <?= e(number_format($totals['bruto'], 2, ',', '.')) ?> kg<br>
                Bobin : <?= e(number_format($totals['bobin'], 2, ',', '.')) ?> kg<br>
                Netto : <?= e(number_format($totals['netto'], 2, ',', '.')) ?> kg
              </td>
              <td></td>
            </tr>
          </tbody>
        </table>

        <div class="bon-ttd">
          <?php if ($revisi): ?>
            <div>Yang Menyerahkan<br>Bag. Gudang<br><br>( ................................ )</div>
            <div>Yang Menerima<br>Bag. Admin Produksi<br><br>( .................................... )</div>
          <?php else: ?>
            <div>Yang Menyerahkan<br>Bag. Admin Produksi<br><br>( .................................... )</div>
            <div>Yang Menerima<br>Bag. Gudang Afalan<br><br>( ................................ )</div>
          <?php endif; ?>
        </div>
        <hr class="bon-garis">
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/footer.php'; ?>
