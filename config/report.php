<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * Distribusi jumlah DO pada setiap status alur.
 * Dipakai oleh dashboard manager/admin untuk grafik donat.
 */
function report_status_counts(): array
{
    $rows = db()->query('SELECT status, COUNT(*) AS total FROM do_header GROUP BY status ORDER BY total DESC')->fetchAll();
    $label = [
        'ppic'       => 'Menunggu PPIC',
        'SPV'         => 'Menunggu SPV',
        'gudang'     => 'Menunggu Gudang',
        'manager'    => 'Menunggu Manager',
        'siap_ambil' => 'Siap Diambil',
        'koreksi'    => 'Perlu Koreksi',
        'gagal'      => 'Gagal SPV',
        'selesai'    => 'Selesai',
    ];
    $out = [];
    foreach ($rows as $r) {
        $out[] = [
            'status' => $r['status'],
            'label'  => $label[$r['status']] ?? $r['status'],
            'total'  => (int) $r['total'],
        ];
    }
    return $out;
}


/** Tahun yang punya retur CLOSE (plus tahun berjalan). */
function report_retur_tahun(): array
{
    $tahun = db()->query("SELECT DISTINCT YEAR(tgl_kembali) AS th FROM retur_header
                          WHERE status='closed' AND tgl_kembali IS NOT NULL ORDER BY th DESC")->fetchAll(PDO::FETCH_COLUMN);
    $out = array_map('intval', $tahun);
    if (!in_array((int) date('Y'), $out, true)) { $out[] = (int) date('Y'); }
    rsort($out);
    return $out;
}

/** Total retur CLOSE per bulan pada satu tahun, dalam satuan tertentu. */
function report_retur_close_bulan(int $tahun, string $satuan): array
{
    $satuan = strtoupper($satuan);
    $params = [':tahun' => $tahun];
    if ($satuan === 'KG') {
        $kolom = 'SUM(d.jumlah_kg)';
        $tambahan = '';
    } else {
        $kolom = 'SUM(d.jumlah)';
        $tambahan = ' AND LOWER(d.satuan) = :satuan';
        $params[':satuan'] = strtolower($satuan);
    }
    $stmt = db()->prepare("SELECT MONTH(r.tgl_kembali) AS bulan, $kolom AS total
                           FROM retur_header r JOIN retur_detail d ON d.retur_header_id=r.id
                           WHERE r.status='closed' AND r.tgl_kembali IS NOT NULL
                             AND YEAR(r.tgl_kembali)=:tahun$tambahan
                           GROUP BY MONTH(r.tgl_kembali)");
    $stmt->execute($params);
    $nilai = array_fill(0, 12, 0.0);
    foreach ($stmt->fetchAll() as $r) {
        $bulan = (int) $r['bulan'];
        if ($bulan >= 1 && $bulan <= 12) { $nilai[$bulan - 1] = (float) $r['total']; }
    }
    $label = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $out = [];
    foreach ($label as $i => $nama) { $out[] = ['label' => $nama, 'total' => $nilai[$i]]; }
    return $out;
}
