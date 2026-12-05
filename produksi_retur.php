<?php
declare(strict_types=1);
require_once __DIR__ . '/config/functions.php';
$user = require_login(['admin', 'produksi']);

$pdo = db();
$act = $_GET['act'] ?? 'list';
$id = (int) ($_GET['id'] ?? 0); // komplain_header id

// Retur fisik harus dicatat Satpam dan diteruskan Gudang sebelum Produksi.
// Semua retur keluhan mutu terkait harus siap karena save menutup seluruhnya.
function pr_retur_gate(PDO $pdo, int $komplainId, int $returId = 0): string {
    if ($returId > 0) {
        $q = $pdo->prepare('SELECT komplain_id, diteruskan_produksi_at FROM retur_header WHERE id=?');
        $q->execute([$returId]);
        $r = $q->fetch();
        if (!$r) { return 'Retur tidak ditemukan.'; }
        if (!empty($r['komplain_id'])) {
            return pr_retur_gate($pdo, (int) $r['komplain_id']);
        }
        return empty($r['diteruskan_produksi_at']) ? 'Menunggu proses Gudang' : '';
    }
    $q = $pdo->prepare("SELECT COUNT(*) AS tercatat,
        COALESCE(SUM(CASE WHEN LOWER(alasan)='keluhan mutu' THEN 1 ELSE 0 END),0) AS mutu,
        COALESCE(SUM(CASE WHEN LOWER(alasan)='keluhan mutu' AND diteruskan_produksi_at IS NOT NULL THEN 1 ELSE 0 END),0) AS siap
        FROM retur_header WHERE komplain_id=?");
    $q->execute([$komplainId]);
    $r = $q->fetch();
    return pr_retur_gate_status((int) $r['tercatat'], (int) $r['mutu'], (int) $r['siap']);
}

function pr_retur_gate_status(int $tercatat, int $mutu, int $siap): string {
    if ($tercatat === 0) { return 'Menunggu pencatatan Satpam'; }
    if ($mutu === 0 || $siap !== $mutu) { return 'Menunggu proses Gudang'; }
    return '';
}

// Detail produksi tanpa retur bersifat opsional; baris kosong tidak disimpan.
function pr_detail_saja($rows): array {
    if (!is_array($rows) || count($rows) > 50) { throw new InvalidArgumentException('Detail Produksi maksimal 50 baris.'); }
    $limits = ['no_mesin'=>50, 'nama_operator'=>100, 'nama_mandor'=>100, 'nama_kabag'=>100, 'nama_qc'=>100];
    $totals = ['bruto'=>0, 'bobin'=>0, 'netto'=>0];
    $keys = array_merge(['tgl_produksi','shift'], array_keys($limits), array_keys($totals));
    $result = [];
    foreach ($rows as $row) {
        if (!is_array($row)) { throw new InvalidArgumentException('Detail Produksi tidak valid.'); }
        $clean = [];
        foreach ($keys as $key) {
            $value = $row[$key] ?? '';
            if (!is_string($value)) { throw new InvalidArgumentException('Detail Produksi tidak valid.'); }
            $clean[$key] = trim($value);
        }
        if (!array_filter($clean, static fn($v) => $v !== '')) { continue; }
        $valid = !in_array('', $clean, true);
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $clean['tgl_produksi']);
        $valid = $valid && $dt && $dt->format('Y-m-d') === $clean['tgl_produksi'] && in_array($clean['shift'], ['1','2','3'], true);
        foreach ($limits as $key=>$limit) { if (strlen($clean[$key]) > $limit) { $valid = false; } }
        foreach ($totals as $key=>$total) { if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $clean[$key])) { $valid = false; } }
        if (!$valid) { throw new InvalidArgumentException('Lengkapi seluruh field Detail Produksi yang diisi, atau kosongkan baris tersebut.'); }
        foreach ($totals as $key=>$total) { $totals[$key] += (int) round((float)$clean[$key]*100); }
        $result[] = $clean;
    }
    foreach ($totals as $total) { if ($total > 999999999999) { throw new InvalidArgumentException('Total berat melebihi kapasitas.'); } }
    return $result;
}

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
    try {
        $detailSaja = pr_detail_saja($_POST['detail_produksi_saja'] ?? []);
        $detailSajaJson = $detailSaja ? json_encode($detailSaja, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null;
    } catch (InvalidArgumentException | JsonException $ex) {
        set_flash($ex->getMessage(), 'danger'); redirect($balikSaja);
    }
    $k = $pdo->prepare("SELECT * FROM komplain_header WHERE id=? AND jenis='komplain_saja'");
    $k->execute([$kid]); $komplainSajaPost = $k->fetch();
    if (!$komplainSajaPost) { set_flash('Komplain tidak ditemukan.', 'danger'); redirect('produksi_retur.php'); }

    try {
        $pdo->beginTransaction();
        $aksesIds = akses_mulai_update($pdo, 'komplain_header', $kid);
        $ex = $pdo->prepare('SELECT id FROM komplain_tindakan_header WHERE komplain_id=? ORDER BY id DESC LIMIT 1');
        $ex->execute([$kid]);
        $headId = (int) $ex->fetchColumn();
        if ($headId) {
            $pdo->prepare("UPDATE komplain_tindakan_header SET tgl_tindakan=?, detail_produksi_json=?, status='closed', modified_by=?, modified_at=? WHERE id=?")
                ->execute([$tgl, $detailSajaJson, user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM komplain_tindakan_detail WHERE komplain_tindakan_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare("INSERT INTO komplain_tindakan_header
                (komplain_id, tgl_tindakan, detail_produksi_json, status, created_by, modified_by, created_at, modified_at)
                VALUES (?,?,?,'closed',?,?,NOW(),NOW())")
                ->execute([$kid, $tgl, $detailSajaJson, user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        $pdo->prepare('INSERT INTO komplain_tindakan_detail
            (komplain_tindakan_header_id, tindakan, created_by, modified_by, created_at, modified_at)
            VALUES (?,?,?,?,NOW(),NOW())')
            ->execute([$headId, $tindakan, user_id(), user_id()]);
        $pdo->prepare("UPDATE komplain_header SET status='closed', modified_by=?, modified_at=? WHERE id=?")
            ->execute([user_id(), date('Y-m-d H:i:s'), $kid]);
        akses_selesai_update($pdo, $aksesIds);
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
    $rawPerbaikan = $_POST['tindakan_perbaikan'] ?? '';
    $tindakanPerbaikan = is_string($rawPerbaikan) ? trim($rawPerbaikan) : null;
    $balik = $returId > 0 ? 'produksi_retur.php?act=form&retur_id=' . $returId : 'produksi_retur.php?act=form&id=' . $komplainId;
    if ($tindakanPerbaikan === null || strlen($tindakanPerbaikan) > 65535) {
        set_flash('Tindakan Perbaikan tidak valid atau melebihi kapasitas penyimpanan (65.535 byte).', 'danger');
        redirect($balik);
    }
    $tindakanPerbaikan = $tindakanPerbaikan === '' ? null : $tindakanPerbaikan;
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
    // Detail per shift: validasi seluruh baris dan hitung total di server.
    $shiftRows = $_POST['detail_produksi'] ?? [];
    $detailProduksi = [];
    $totals = ['bruto'=>0, 'bobin'=>0, 'netto'=>0];
    $limits = ['no_mesin'=>50, 'nama_operator'=>100, 'nama_mandor'=>100, 'nama_kabag'=>100, 'nama_qc'=>100];
    if (!$jenisSelesai || !is_array($shiftRows) || !$shiftRows || count($shiftRows) > 50) {
        set_flash('Lengkapi Detail Produksi (1-50 baris) dan Jenis Penyelesaian.', 'danger'); redirect($balik);
    }
    foreach ($shiftRows as $row) {
        $valid = is_array($row);
        $clean = [];
        foreach (array_merge(['tgl_produksi','shift'], array_keys($limits), array_keys($totals)) as $key) {
            $value = is_array($row) ? ($row[$key] ?? null) : null;
            if (!is_string($value) || trim($value) === '') { $valid = false; break; }
            $clean[$key] = trim($value);
        }
        if ($valid) {
            $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $clean['tgl_produksi']);
            $valid = $dt && $dt->format('Y-m-d') === $clean['tgl_produksi'] && in_array($clean['shift'], ['1','2','3'], true);
            foreach ($limits as $key=>$limit) { if (strlen($clean[$key]) > $limit) { $valid = false; } }
            foreach ($totals as $key=>$total) {
                if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $clean[$key])) { $valid = false; }
            }
        }
        if (!$valid) { set_flash('Detail Produksi baris ' . (count($detailProduksi)+1) . ' tidak lengkap atau tidak valid.', 'danger'); redirect($balik); }
        foreach ($totals as $key=>$total) { $totals[$key] += (int) round((float)$clean[$key]*100); }
        $detailProduksi[] = $clean;
    }
    foreach ($totals as $total) { if ($total > 999999999999) { set_flash('Total berat melebihi kapasitas database.', 'danger'); redirect($balik); } }
    // Header lama tetap kompatibel: identitas baris pertama, berat total seluruh detail.
    $first = $detailProduksi[0];
    $tglProduksi = $first['tgl_produksi']; $shift = $first['shift']; $noMesin = $first['no_mesin'];
    $namaOperator = $first['nama_operator']; $namaMandor = $first['nama_mandor'];
    $namaKabag = $first['nama_kabag']; $namaQc = $first['nama_qc'];
    $bruto = $totals['bruto']/100; $bobin = $totals['bobin']/100; $netto = $totals['netto']/100;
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
        tolak_jika_closed($returData['status'], $balik, 'retur_header', $returId);
        $returKeluhan = [$returId];
        $komplainId = (int) ($returData['komplain_id'] ?? 0);
        if ($komplainId > 0) {
            set_flash('Gunakan form komplain terkait untuk retur ini.', 'warning'); redirect('produksi_retur.php?act=form&id=' . $komplainId);
        }
    } else {
        $k = $pdo->prepare('SELECT * FROM komplain_header WHERE id=?');
        $k->execute([$komplainId]); $komplain = $k->fetch();
        if (!$komplain) { set_flash('Komplain tidak ditemukan.', 'danger'); redirect('produksi_retur.php'); }
        if ($komplain['jenis'] !== 'retur') { set_flash('Jenis komplain bukan retur.', 'danger'); redirect('produksi_retur.php'); }
        tolak_jika_closed($komplain['status'], $balik, 'komplain_header', $komplainId);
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
        $aksesIds = akses_mulai_update($pdo, $returId > 0 ? 'retur_header' : 'komplain_header', $returId > 0 ? $returId : $komplainId);
        $gate = pr_retur_gate($pdo, $komplainId, $returId);
        if ($gate !== '') {
            $pdo->rollBack();
            set_flash($gate . '. Retur belum dapat diproses Produksi.', 'warning');
            redirect('produksi_retur.php');
        }
        $exist = $pdo->prepare('SELECT id FROM produksi_retur_header WHERE ' . ($returId > 0 ? 'retur_id=?' : 'komplain_id=?') . ' ORDER BY id DESC LIMIT 1');
        $exist->execute([$returId > 0 ? $returId : $komplainId]);
        $headId = (int) $exist->fetchColumn();
        if ($headId) {
            $bonLama = $pdo->query("SELECT bon_no, bon_at FROM produksi_retur_header WHERE id=$headId")->fetch();
            $bonNoPakai = $bonLama['bon_no'] ?: $bonNoBaru;
            $bonAtPakai = $bonLama['bon_at'] ?: $bonAtBaru;
            $pdo->prepare("UPDATE produksi_retur_header SET tgl_tindakan=?, keterangan=?, jenis_selesai=?, jenis_selesai_lain=?, tindakan_perbaikan=?,
                           tgl_produksi=?, shift=?, no_mesin=?, nama_operator=?, nama_mandor=?, nama_kabag=?, nama_qc=?,
                           bruto=?, bobin=?, netto=?, bon_no=?, bon_at=?, status='closed', modified_by=?, modified_at=? WHERE id=?")
                ->execute([post('tgl_tindakan'), $keterangan, $jenisSelesai, $jenisSelesaiLain, $tindakanPerbaikan, $tglProduksi, $shift, $noMesin,
                    $namaOperator, $namaMandor, $namaKabag, $namaQc, (float) $bruto, (float) $bobin, (float) $netto,
                    $bonNoPakai, $bonAtPakai, user_id(), date('Y-m-d H:i:s'), $headId]);
            $pdo->prepare('DELETE FROM produksi_retur_detail WHERE produksi_retur_header_id=?')->execute([$headId]);
        } else {
            $pdo->prepare('INSERT INTO produksi_retur_header
                (komplain_id, retur_id, tgl_tindakan, keterangan, jenis_selesai, jenis_selesai_lain, tindakan_perbaikan, tgl_produksi, shift, no_mesin,
                 nama_operator, nama_mandor, nama_kabag, nama_qc, bruto, bobin, netto, bon_no, bon_at,
                 status, created_by, modified_by, created_at, modified_at)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,\'closed\',?,?,NOW(),NOW())')
                ->execute([$komplainId > 0 ? $komplainId : null, $returId > 0 ? $returId : null,
                    post('tgl_tindakan'), $keterangan, $jenisSelesai, $jenisSelesaiLain, $tindakanPerbaikan, $tglProduksi, $shift, $noMesin,
                    $namaOperator, $namaMandor, $namaKabag, $namaQc, (float) $bruto, (float) $bobin, (float) $netto,
                    $bonNoBaru, $bonAtBaru, user_id(), user_id()]);
            $headId = (int) $pdo->lastInsertId();
        }
        // Simpan semua detail shift dalam transaksi yang sama dengan header dan BON.
        $pdo->prepare('DELETE FROM produksi_retur_shift WHERE produksi_retur_header_id=?')->execute([$headId]);
        $insShift = $pdo->prepare('INSERT INTO produksi_retur_shift
            (produksi_retur_header_id, urut, tgl_produksi, shift, no_mesin, nama_operator, nama_mandor, nama_kabag, nama_qc, bruto, bobin, netto, created_by, modified_by)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        foreach ($detailProduksi as $i=>$row) {
            $insShift->execute([$headId,$i+1,$row['tgl_produksi'],$row['shift'],$row['no_mesin'],$row['nama_operator'],$row['nama_mandor'],$row['nama_kabag'],$row['nama_qc'],$row['bruto'],$row['bobin'],$row['netto'],user_id(),user_id()]);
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
        akses_selesai_update($pdo, $aksesIds);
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

$list = $pdo->query("SELECT k.*, 0 AS dari_retur,
                     (SELECT COUNT(*) FROM retur_header r WHERE r.komplain_id=k.id) AS retur_tercatat,
                     (SELECT COUNT(*) FROM retur_header r WHERE r.komplain_id=k.id AND LOWER(r.alasan)='keluhan mutu') AS retur_mutu,
                     (SELECT COUNT(*) FROM retur_header r WHERE r.komplain_id=k.id AND LOWER(r.alasan)='keluhan mutu' AND r.diteruskan_produksi_at IS NOT NULL) AS retur_siap,
                     (SELECT COUNT(*) FROM produksi_retur_header p WHERE p.komplain_id=k.id) AS sudah,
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
// Hitung kedua antrean sebelum filter; info bersama Satpam tidak ikut dihitung.
$tabsStatus = status_tabs_dari(array_merge($list, $komplainSajaList), $statusSekarang);
$list = status_pisah($list, $statusSekarang);
$komplainSajaList = status_pisah($komplainSajaList, $statusSekarang);
$returSemua = status_pisah($returSemua, $statusSekarang);

$komplain = null; $items = []; $tindakan = []; $penyebab = []; $head = null; $returKeluhan = [];
$returIdGet = (int) ($_GET['retur_id'] ?? 0);
if ($act === 'form' && $returIdGet > 0) {
    $rr = $pdo->prepare('SELECT * FROM retur_header WHERE id=?');
    $rr->execute([$returIdGet]); $returData = $rr->fetch();
    if ($returData) {
        if (!empty($returData['komplain_id'])) { redirect('produksi_retur.php?act=form&id=' . (int)$returData['komplain_id']); }
        if (status_is_open($returData['status'])) {
            $gate = pr_retur_gate($pdo, 0, $returIdGet);
            if ($gate !== '') { set_flash($gate . '. Retur belum dapat diproses Produksi.', 'warning'); redirect('produksi_retur.php'); }
        }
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
        if ($komplain['jenis'] !== 'retur') { set_flash('Jenis komplain bukan retur.', 'danger'); redirect('produksi_retur.php'); }
        if (status_is_open($komplain['status'])) {
            $gate = pr_retur_gate($pdo, $id);
            if ($gate !== '') { set_flash($gate . '. Retur belum dapat diproses Produksi.', 'warning'); redirect('produksi_retur.php'); }
        }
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

// Baca detail shift; transaksi lama tetap tampil dari header jika belum memiliki detail.
$shiftDetails = [];
$beratGudang = null;
if ($act === 'form' && $komplain) {
    if ($head) {
        $q = $pdo->prepare('SELECT * FROM produksi_retur_shift WHERE produksi_retur_header_id=? ORDER BY urut,id');
        $q->execute([$head['id']]); $shiftDetails = $q->fetchAll();
    }
    if (!$shiftDetails) { $shiftDetails = [$head ?: ['tgl_produksi'=>date('Y-m-d')]]; }
    if ($returKeluhan) {
        $marks = implode(',', array_fill(0,count($returKeluhan),'?'));
        $q = $pdo->prepare("SELECT SUM(d.berat_kg) FROM gudang_retur_detail d
            JOIN gudang_retur_header h ON h.id=d.gudang_retur_header_id
            WHERE h.retur_id IN ($marks) AND h.id=(SELECT MAX(h2.id) FROM gudang_retur_header h2 WHERE h2.retur_id=h.retur_id)");
        $q->execute($returKeluhan); $beratGudang = $q->fetchColumn();
    }
}

$detailSajaRows = [[]];
$itemsSaja = [];
$komplainSaja = null; $tindakanSaja = ''; $tindakanSajaTgl = date('Y-m-d');
if ($act === 'form_saja' && $id > 0) {
    $qs = $pdo->prepare("SELECT * FROM komplain_header WHERE id=? AND jenis='komplain_saja'");
    $qs->execute([$id]); $komplainSaja = $qs->fetch();
    if ($komplainSaja) {
        $qi = $pdo->prepare('SELECT ukuran, keterangan FROM komplain_detail WHERE komplain_header_id=? ORDER BY id');
        $qi->execute([$id]); $itemsSaja = $qi->fetchAll();
        $qh = $pdo->prepare('SELECT * FROM komplain_tindakan_header WHERE komplain_id=? ORDER BY id DESC LIMIT 1');
        $qh->execute([$id]); $th = $qh->fetch();
        if ($th) {
            $tindakanSajaTgl = $th['tgl_tindakan'];
            $savedSaja = json_decode($th['detail_produksi_json'] ?? '[]', true);
            if (is_array($savedSaja) && $savedSaja) { $detailSajaRows = $savedSaja; }
            $qd = $pdo->prepare('SELECT tindakan FROM komplain_tindakan_detail WHERE komplain_tindakan_header_id=? ORDER BY id DESC LIMIT 1');
            $qd->execute([(int) $th['id']]); $tindakanSaja = (string) $qd->fetchColumn();
        }
    }
}

// Master mesin lintas database: hanya ID mesin aktif, dibaca saat form dibuka.
// Nama database dapat dioverride melalui konstanta MASTER_MESIN_DB di config.php.
$masterMesin = [];
$masterMesinWarning = '';
if (($act === 'form' && $komplain) || ($act === 'form_saja' && $komplainSaja)) {
    $masterMesinDb = defined('MASTER_MESIN_DB') ? (string) constant('MASTER_MESIN_DB') : 'mutiarac_db_purchase_system_13112026';
    try {
        if (!preg_match('/^[A-Za-z0-9_]+$/D', $masterMesinDb)) {
            throw new InvalidArgumentException('Nama database master mesin tidak valid.');
        }
        $masterMesin = $pdo->query("SELECT DISTINCT TRIM(id_mesin) AS id_mesin
            FROM `$masterMesinDb`.`master_mesin`
            WHERE active=1 AND TRIM(id_mesin)<>'' ORDER BY id_mesin ASC")->fetchAll(PDO::FETCH_COLUMN);
        if (!$masterMesin) { $masterMesinWarning = 'Master mesin aktif kosong. No. Mesin dapat diisi manual.'; }
    } catch (PDOException | InvalidArgumentException $ex) {
        error_log('Master mesin: ' . $ex->getMessage());
        $masterMesinWarning = 'Master mesin tidak tersedia. No. Mesin dapat diisi manual.';
    }
}

$pageTitle = 'Retur Produksi';
require __DIR__ . '/header.php';
?>

<?php if (($act === 'form' && $komplain) || ($act === 'form_saja' && $komplainSaja)): ?>
  <datalist id="prMasterMesin">
    <?php foreach ($masterMesin as $kodeMesin): ?>
      <option value="<?= e((string) $kodeMesin) ?>"></option>
    <?php endforeach; ?>
  </datalist>
<?php endif; ?>

<?php if ($act === 'form_saja' && $komplainSaja): ?>
<section>
  <div class="page-heading">
    <div><h1>Tindak Lanjut Komplain Tanpa Retur</h1>
      <div class="page-subtitle">Komplain <?= e($komplainSaja['no_komplain']) ?> &middot; SJ <?= e($komplainSaja['no_sj']) ?></div></div>
    <a class="btn btn-outline-secondary" href="<?= BASE_URL ?>produksi_retur.php">&larr; Kembali</a>
  </div>
  <?= audit_card($komplainSaja, 'Audit Komplain Marketing') ?>
  <form method="post" action=""<?= form_readonly_attr($komplainSaja['status'] ?? '', 'komplain_header', (int) ($komplainSaja['id'] ?? 0)) ?>>
  <?php if (!status_is_open($komplainSaja['status'] ?? '')): ?><div class="p-3 pb-0"><?= tombol_request_edit('produksi_retur.php', 'komplain_header', (int) $komplainSaja['id'], 'produksi_retur.php?act=form_saja&id=' . (int) $komplainSaja['id']) ?></div><?php endif; ?>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="save_tindakan_saja">
    <input type="hidden" name="komplain_id" value="<?= (int) $komplainSaja['id'] ?>">
    <div class="card card-mcp">
      <div class="card-header">Data Keluhan</div>
      <div class="card-body">
        <dl class="kv">
          <dt>Customer</dt><dd><?= e($komplainSaja['customer']) ?></dd>
          <dt>No. SJ</dt><dd><?= e($komplainSaja['no_sj']) ?></dd>
          <dt>No. MCP</dt><dd><?= e(trim((string) ($komplainSaja['no_mcp'] ?? '')) ?: '-') ?></dd>
          <dt>Ket. Keluhan</dt><dd style="white-space:pre-wrap;overflow-wrap:anywhere"><?php
              $catatanKeluhan = [];
              foreach ($itemsSaja as $itemKeluhan) {
                  $ketKeluhan = trim((string) ($itemKeluhan['keterangan'] ?? ''));
                  if ($ketKeluhan !== '') { $catatanKeluhan[] = (string) $itemKeluhan['ukuran'] . ' — ' . $ketKeluhan; }
              }
              echo e($catatanKeluhan ? implode("\n", $catatanKeluhan) : '-');
          ?></dd>
          <dt>Jenis</dt><dd>Komplain saja (barang tetap diterima customer)</dd>
          <dt>Status</dt><dd><?= status_tiket($komplainSaja['status']) ?></dd>
          <dt>Keterangan Marketing</dt><dd><?= e($komplainSaja['keterangan_selesai'] ?: '-') ?></dd>
        </dl>
      </div>
    </div>
    <div class="card card-mcp" id="detailProduksiCard">
      <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <span>Detail Produksi (Opsional)</span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="prAddShift">+ Tambah Detail</button>
      </div>
      <div class="card-body">
        <div class="small text-muted mb-3">Isi jika informasi tersedia. Jika diisi, lengkapi semua field pada baris tersebut; jika tidak tersedia, biarkan kosong.</div>
        <?php if ($masterMesinWarning !== ''): ?>
          <div class="alert alert-warning small py-2"><?= e($masterMesinWarning) ?></div>
        <?php else: ?>
          <div class="small text-muted mb-2">Ketik kode mesin untuk mencari pilihan master mesin aktif, atau isi manual bila diperlukan.</div>
        <?php endif; ?>
        <div id="prShiftRows">
        <?php foreach ($detailSajaRows as $i=>$sr): ?>
          <div class="pr-shift-row border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2"><strong class="pr-row-title">Detail <?= $i+1 ?></strong><button type="button" class="btn btn-sm btn-outline-danger pr-remove">Hapus</button></div>
            <div class="row g-2">
              <div class="col-12 col-sm-5 col-lg-3"><label class="form-label">Tanggal Produksi</label><input type="date" class="form-control" data-key="tgl_produksi" name="detail_produksi_saja[<?= $i ?>][tgl_produksi]" value="<?= e($sr['tgl_produksi'] ?? '') ?>"></div>
              <div class="col-6 col-sm-3 col-lg-2"><label class="form-label">Shift</label><select class="form-select" data-key="shift" name="detail_produksi_saja[<?= $i ?>][shift]"><option value="">Pilih</option><?php foreach (['1','2','3'] as $sh): ?><option value="<?= $sh ?>" <?= ((string)($sr['shift'] ?? '') === $sh) ? 'selected' : '' ?>>Shift <?= $sh ?></option><?php endforeach; ?></select></div>
              <div class="col-6 col-sm-4 col-lg-3"><label class="form-label">No. Mesin</label><div class="input-group pr-machine-wrap"><input class="form-control" data-key="no_mesin" autocomplete="off" placeholder="Ketik kode mesin..." name="detail_produksi_saja[<?= $i ?>][no_mesin]" maxlength="50" value="<?= e($sr['no_mesin'] ?? '') ?>"><button type="button" class="btn btn-outline-secondary pr-machine-toggle" aria-label="Tampilkan daftar mesin" aria-expanded="false" title="Pilih mesin">&#9662;</button></div></div>
              <?php foreach (['nama_operator'=>'OP','nama_mandor'=>'MT','nama_kabag'=>'Kabag','nama_qc'=>'QC'] as $key=>$label): ?>
                <div class="col-6 col-lg-2"><label class="form-label"><?= e($label) ?></label><input class="form-control" data-key="<?= e($key) ?>" name="detail_produksi_saja[<?= $i ?>][<?= e($key) ?>]" maxlength="100" value="<?= e($sr[$key] ?? '') ?>"></div>
              <?php endforeach; ?>
              <?php foreach (['bruto'=>'Bruto','bobin'=>'Bobin','netto'=>'Netto'] as $key=>$label): ?>
                <div class="col-12 col-sm-4 col-lg-2"><label class="form-label"><?= e($label) ?> (KG)</label><input type="number" step="0.01" min="0" max="9999999999.99" class="form-control pr-weight" data-key="<?= e($key) ?>" name="detail_produksi_saja[<?= $i ?>][<?= e($key) ?>]" value="<?= e($sr[$key] ?? '') ?>"></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
        <div class="border rounded p-3 bg-light">
          <strong>Total Detail Produksi</strong>
          <div class="row g-2 mt-1">
            <?php foreach (['bruto'=>'Bruto','bobin'=>'Bobin','netto'=>'Netto'] as $key=>$label): ?>
              <div class="col-4"><div class="small">Total <?= e($label) ?></div><strong id="prTotal_<?= e($key) ?>">0,00</strong> KG</div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </div>
    <script>
    (() => {
      const root = document.getElementById('prShiftRows'), add = document.getElementById('prAddShift');
      const form = root.closest('form');
      const fmt = new Intl.NumberFormat('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2});
      const rows = () => [...root.querySelectorAll('.pr-shift-row')];
      const readonly = () => [...root.querySelectorAll('input,select')].some(el=>el.disabled || el.readOnly) || form.hasAttribute('data-readonly');
      function refresh(){
        const sums={bruto:0,bobin:0,netto:0};
        rows().forEach((row,i)=>{
          row.querySelector('.pr-row-title').textContent='Detail '+(i+1);
          row.querySelectorAll('[data-key]').forEach(el=>{el.name=`detail_produksi_saja[${i}][${el.dataset.key}]`; if(el.classList.contains('pr-weight')) sums[el.dataset.key]+=Math.round((Number(el.value)||0)*100);});
          const remove=row.querySelector('.pr-remove'); if(remove) remove.disabled=readonly();
        });
        add.disabled=rows().length>=50 || readonly();
        Object.keys(sums).forEach(k=>document.getElementById('prTotal_'+k).textContent=fmt.format(sums[k]/100));

      }
      add.addEventListener('click',()=>{if(readonly()||rows().length>=50)return; const row=rows()[0].cloneNode(true); row.querySelectorAll('[data-key]').forEach(el=>{el.value=el.dataset.key==='tgl_produksi'?rows().at(-1).querySelector('[data-key="tgl_produksi"]').value:'';}); root.appendChild(row);refresh();});
      root.addEventListener('click',ev=>{const btn=ev.target.closest('.pr-remove');if(btn&&!readonly()){const row=btn.closest('.pr-shift-row'); if(rows().length>1){row.remove();}else{row.querySelectorAll('[data-key]').forEach(el=>el.value='');}refresh();}});
      root.addEventListener('input',refresh); refresh();
      document.addEventListener('DOMContentLoaded',refresh);
    })();
    </script>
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
    <form method="post" action=""<?= form_readonly_attr($komplain['status'] ?? '', $returIdGet ? 'retur_header' : 'komplain_header', $returIdGet ?: (int) ($komplain['id'] ?? 0)) ?>>
  <?php if (!status_is_open($komplain['status'] ?? '')): ?><div class="p-3 pb-0"><?= tombol_request_edit('produksi_retur.php', $returIdGet ? 'retur_header' : 'komplain_header', $returIdGet ?: (int) $komplain['id'], 'produksi_retur.php?act=form' . ($returIdGet ? '&retur_id=' . $returIdGet : '&id=' . (int)$komplain['id'])) ?></div><?php endif; ?>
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
          <dt>No. MCP</dt><dd><?= e(trim((string) ($komplain['no_mcp'] ?? '')) ?: '-') ?></dd>
          <dt>Ket. Keluhan</dt><dd style="white-space:pre-wrap;overflow-wrap:anywhere"><?php
              $catatanKeluhan = [];
              foreach ($items as $itemKeluhan) {
                  $ketKeluhan = trim((string) ($itemKeluhan['keterangan'] ?? ''));
                  if ($ketKeluhan !== '') { $catatanKeluhan[] = (string) $itemKeluhan['ukuran'] . ' — ' . $ketKeluhan; }
              }
              echo e($catatanKeluhan ? implode("\n", $catatanKeluhan) : '-');
          ?></dd>
          <dt>Status</dt><dd><?= status_tiket($komplain['status']) ?></dd>
        </dl>
      </div>
    </div>
    <div class="card card-mcp" id="detailProduksiCard">
      <div class="card-header d-flex align-items-center justify-content-between gap-2">
        <span>Detail Produksi</span>
        <button type="button" class="btn btn-sm btn-outline-primary" id="prAddShift">+ Tambah Detail</button>
      </div>
      <div class="card-body">
        <?php if ($masterMesinWarning !== ''): ?>
          <div class="alert alert-warning small py-2"><?= e($masterMesinWarning) ?></div>
        <?php else: ?>
          <div class="small text-muted mb-2">Ketik kode mesin untuk mencari pilihan master mesin aktif, atau isi manual bila diperlukan.</div>
        <?php endif; ?>
        <div id="prShiftRows">
        <?php foreach ($shiftDetails as $i=>$sr): ?>
          <div class="pr-shift-row border rounded p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2"><strong class="pr-row-title">Detail <?= $i+1 ?></strong><button type="button" class="btn btn-sm btn-outline-danger pr-remove">Hapus</button></div>
            <div class="row g-2">
              <div class="col-12 col-sm-5 col-lg-3"><label class="form-label">Tanggal Produksi</label><input type="date" class="form-control" data-key="tgl_produksi" name="detail_produksi[<?= $i ?>][tgl_produksi]" required value="<?= e($sr['tgl_produksi'] ?? '') ?>"></div>
              <div class="col-6 col-sm-3 col-lg-2"><label class="form-label">Shift</label><select class="form-select" data-key="shift" name="detail_produksi[<?= $i ?>][shift]" required><option value="">Pilih</option><?php foreach (['1','2','3'] as $sh): ?><option value="<?= $sh ?>" <?= ((string)($sr['shift'] ?? '') === $sh) ? 'selected' : '' ?>>Shift <?= $sh ?></option><?php endforeach; ?></select></div>
              <div class="col-6 col-sm-4 col-lg-3"><label class="form-label">No. Mesin</label><div class="input-group pr-machine-wrap"><input class="form-control" data-key="no_mesin" autocomplete="off" placeholder="Ketik kode mesin..." name="detail_produksi[<?= $i ?>][no_mesin]" maxlength="50" required value="<?= e($sr['no_mesin'] ?? '') ?>"><button type="button" class="btn btn-outline-secondary pr-machine-toggle" aria-label="Tampilkan daftar mesin" aria-expanded="false" title="Pilih mesin">&#9662;</button></div></div>
              <?php foreach (['nama_operator'=>'OP','nama_mandor'=>'MT','nama_kabag'=>'Kabag','nama_qc'=>'QC'] as $key=>$label): ?>
                <div class="col-6 col-lg-2"><label class="form-label"><?= e($label) ?></label><input class="form-control" data-key="<?= e($key) ?>" name="detail_produksi[<?= $i ?>][<?= e($key) ?>]" maxlength="100" required value="<?= e($sr[$key] ?? '') ?>"></div>
              <?php endforeach; ?>
              <?php foreach (['bruto'=>'Bruto','bobin'=>'Bobin','netto'=>'Netto'] as $key=>$label): ?>
                <div class="col-12 col-sm-4 col-lg-2"><label class="form-label"><?= e($label) ?> (KG)</label><input type="number" step="0.01" min="0" max="9999999999.99" class="form-control pr-weight" data-key="<?= e($key) ?>" name="detail_produksi[<?= $i ?>][<?= e($key) ?>]" required value="<?= e($sr[$key] ?? '') ?>"></div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endforeach; ?>
        </div>
        <div class="border rounded p-3 bg-light">
          <strong>Total Detail Produksi</strong>
          <div class="row g-2 mt-1">
            <?php foreach (['bruto'=>'Bruto','bobin'=>'Bobin','netto'=>'Netto'] as $key=>$label): ?>
              <div class="col-4"><div class="small">Total <?= e($label) ?></div><strong id="prTotal_<?= e($key) ?>">0,00</strong> KG</div>
            <?php endforeach; ?>
          </div>
          <hr class="my-2">
          <div class="small">Berat aktual Gudang: <strong><?= $beratGudang === null || $beratGudang === false ? 'Belum tersedia' : e(number_format((float)$beratGudang,2,',','.')).' KG' ?></strong></div>
          <div class="small" id="prCompare" data-gudang="<?= e($beratGudang === null || $beratGudang === false ? '' : (string)$beratGudang) ?>"></div>
          <div class="small text-muted">Selisih bruto/netto terhadap berat Gudang sebagai informasi; tidak memblokir penyimpanan.</div>
        </div>
      </div>
    </div>
    <script>
    (() => {
      const root = document.getElementById('prShiftRows'), add = document.getElementById('prAddShift');
      const form = root.closest('form');
      const fmt = new Intl.NumberFormat('id-ID',{minimumFractionDigits:2,maximumFractionDigits:2});
      const rows = () => [...root.querySelectorAll('.pr-shift-row')];
      const readonly = () => [...root.querySelectorAll('input,select')].some(el=>el.disabled || el.readOnly) || form.hasAttribute('data-readonly');
      function refresh(){
        const sums={bruto:0,bobin:0,netto:0};
        rows().forEach((row,i)=>{
          row.querySelector('.pr-row-title').textContent='Detail '+(i+1);
          row.querySelectorAll('[data-key]').forEach(el=>{el.name=`detail_produksi[${i}][${el.dataset.key}]`; if(el.classList.contains('pr-weight')) sums[el.dataset.key]+=Math.round((Number(el.value)||0)*100);});
          row.querySelector('.pr-remove').disabled=rows().length===1 || readonly();
        });
        add.disabled=rows().length>=50 || readonly();
        Object.keys(sums).forEach(k=>document.getElementById('prTotal_'+k).textContent=fmt.format(sums[k]/100));
        const compare=document.getElementById('prCompare');
        if(compare.dataset.gudang!=='') { const g=Math.round(Number(compare.dataset.gudang)*100); compare.textContent='Selisih Bruto: '+fmt.format((sums.bruto-g)/100)+' KG | Selisih Netto: '+fmt.format((sums.netto-g)/100)+' KG'; }
      }
      add.addEventListener('click',()=>{if(readonly()||rows().length>=50)return; const row=rows()[0].cloneNode(true); row.querySelectorAll('[data-key]').forEach(el=>{el.value=el.dataset.key==='tgl_produksi'?rows().at(-1).querySelector('[data-key="tgl_produksi"]').value:'';}); root.appendChild(row);refresh();});
      root.addEventListener('click',ev=>{const btn=ev.target.closest('.pr-remove');if(btn&&!readonly()&&rows().length>1){btn.closest('.pr-shift-row').remove();refresh();}});
      root.addEventListener('input',refresh); refresh();
      document.addEventListener('DOMContentLoaded',refresh);
    })();
    </script>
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
        <div class="mb-3">
          <label class="form-label" for="tindakan_perbaikan">Tindakan Perbaikan</label>
          <textarea class="form-control" name="tindakan_perbaikan" id="tindakan_perbaikan" rows="6"
                    placeholder="Jelaskan tindakan perbaikan yang dilakukan dan langkah pencegahan agar masalah tidak terulang."><?= e($head['tindakan_perbaikan'] ?? '') ?></textarea>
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
<!--   <div class="card card-mcp">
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
  </div>-->

  <div class="card card-mcp">
    <div class="card-header">Antrean Komplain No Retur - Dari Marketing</div>
    <div class="card-body p-0">
      <?php if (!$komplainSajaList): ?><div class="empty-state">Belum ada komplain tanpa retur.</div>
      <?php else: ?>
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari data..." class="table table-mcp mb-0" style="min-width:850px">
          <thead><tr><th>No. Komplain</th><th>No. SJ</th><th>Customer</th><th>Tgl Komplain</th><th>Status</th><th>Tindak Lanjut</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($komplainSajaList as $k): ?><tr>
            <td><?= e($k['no_komplain']) ?></td><td><?= e($k['no_sj']) ?></td><td><?= e($k['customer']) ?></td>
            <td><?= e(format_tanggal($k['tgl_komplain'])) ?></td><td><?= status_tiket($k['status']) ?></td>
            <td><?= (int)$k['tindakan_id'] > 0 ? '<span class="badge bg-info text-dark">Sudah diisi</span>' : '<span class="badge bg-warning text-dark">Belum</span>' ?></td>
            <td class="action-col">
              <a class="btn btn-sm <?= !status_is_open($k['status']) && !akses_edit_dibuka('komplain_header', (int)$k['id']) ? 'btn-outline-secondary' : 'btn-outline-primary' ?>"
                 href="<?= BASE_URL ?>produksi_retur.php?act=form_saja&id=<?= (int) $k['id'] ?>">
                <?= !status_is_open($k['status']) ? (akses_edit_dibuka('komplain_header', (int)$k['id']) ? 'Edit' : 'Lihat') : 'Proses' ?>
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
        <div class="table-responsive-mcp"><table data-scalable data-search-placeholder="Cari data..." class="table table-mcp mb-0" style="min-width:850px">
          <thead><tr><th>No. Komplain</th><th>No. SJ</th><th>Customer</th><th>Tgl Komplain</th><th>Status</th><th>Tindak Lanjut</th><th>Aksi</th></tr></thead>
          <tbody><?php foreach ($list as $k): ?><tr>
            <td><?= e($k['no_komplain']) ?></td><td><?= e($k['no_sj']) ?></td><td><?= e($k['customer']) ?></td>
            <td><?= e(format_tanggal($k['tgl_komplain'] ?? null)) ?></td><td><?= status_tiket($k['status']) ?></td>
            <td><?= (int)$k['sudah'] > 0 ? '<span class="badge bg-info text-dark">Sudah diisi</span>' : '<span class="badge bg-warning text-dark">Belum</span>' ?></td>
            <td>
              <?php if (status_is_open($k['status'])): ?>
                <?php $gate = !empty($k['dari_retur']) ? '' : pr_retur_gate_status((int) $k['retur_tercatat'], (int) $k['retur_mutu'], (int) $k['retur_siap']); ?>
                <?php if ($gate !== ''): ?>
                  <button type="button" class="btn btn-sm btn-outline-secondary" disabled>Proses</button>
                  <div class="text-mute small mt-1"><?= e($gate) ?></div>
                <?php else: ?>
                <a class="btn btn-sm btn-outline-primary" href="<?= BASE_URL ?>produksi_retur.php?act=form<?= !empty($k['dari_retur']) ? '&retur_id=' . (int) $k['id'] : '&id=' . (int) $k['id'] ?>">Proses</a>
                <?php endif; ?>
              <?php else: ?>
                <a class="btn btn-sm <?= akses_edit_dibuka(!empty($k['dari_retur']) ? 'retur_header' : 'komplain_header', (int)$k['id']) ? 'btn-outline-primary' : 'btn-outline-secondary' ?>" href="<?= BASE_URL ?>produksi_retur.php?act=form<?= !empty($k['dari_retur']) ? '&retur_id=' . (int) $k['id'] : '&id=' . (int) $k['id'] ?>"><?= akses_edit_dibuka(!empty($k['dari_retur']) ? 'retur_header' : 'komplain_header', (int)$k['id']) ? 'Edit' : 'Lihat' ?></a>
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
<?php if (($act === 'form' && $komplain) || ($act === 'form_saja' && $komplainSaja)): ?>
<script>
(() => {
  const codes = Array.from(document.getElementById('prMasterMesin').options, o => o.value);
  const panel = document.createElement('div');
  panel.className = 'bg-white border rounded shadow p-2';
  panel.style.cssText = 'position:fixed;z-index:1080;max-height:240px;overflow:auto;';
  panel.hidden = true;
  document.body.appendChild(panel);
  let field = null, toggle = null;
  const editable = el => el && !el.disabled && !el.readOnly && !el.closest('form[data-readonly]');
  function close() {
    if (toggle) toggle.setAttribute('aria-expanded','false');
    panel.hidden = true; field = null; toggle = null;
  }
  function open(el, all) {
    if (!editable(el)) return;
    close(); field = el; toggle = el.closest('.pr-machine-wrap').querySelector('.pr-machine-toggle');
    if (toggle) toggle.setAttribute('aria-expanded','true');
    const q = all ? '' : el.value.trim().toLowerCase();
    const matches = codes.filter(code => code.toLowerCase().includes(q));
    panel.replaceChildren();
    const hint = document.createElement('div');
    hint.className = 'small text-muted px-2 py-1';
    hint.textContent = matches.length ? matches.length + ' kode mesin — ketik untuk mencari' : (codes.length ? 'Kode tidak ditemukan. Input manual tetap tersedia.' : 'Master mesin kosong/tidak tersedia. Isi manual.');
    panel.appendChild(hint);
    matches.forEach(code => {
      const option = document.createElement('button');
      option.type = 'button'; option.className = 'btn btn-light text-start w-100 mb-1';
      option.textContent = code;
      option.addEventListener('click', ev => {
        ev.stopPropagation();
        if (!editable(field)) { close(); return; }
        const target = field; target.value = code; close();
        target.focus(); target.dispatchEvent(new Event('change',{bubbles:true}));
      });
      panel.appendChild(option);
    });
    const r = el.closest('.pr-machine-wrap').getBoundingClientRect();
    const width = Math.min(Math.max(r.width,220),window.innerWidth-16);
    const below = window.innerHeight-r.bottom-8, above = r.top-8;
    panel.style.width = width+'px';
    panel.style.left = Math.max(8,Math.min(r.left,window.innerWidth-width-8))+'px';
    panel.style.maxHeight = Math.max(60,Math.min(240,Math.max(below,above)))+'px';
    panel.style.top = ''; panel.style.bottom = '';
    if (below<160 && above>below) panel.style.bottom = (window.innerHeight-r.top+4)+'px';
    else panel.style.top = (r.bottom+4)+'px';
    panel.hidden = false;
  }
  document.addEventListener('click', ev => {
    const btn = ev.target.closest('.pr-machine-toggle');
    if (btn) {
      const el = btn.closest('.pr-machine-wrap').querySelector('input');
      if (field===el && !panel.hidden) close(); else open(el,true);
      return;
    }
    const el = ev.target.closest('input[data-key="no_mesin"]');
    if (el) { open(el,true); return; }
    if (!panel.contains(ev.target)) close();
  });
  document.addEventListener('input', ev => {
    if (ev.target.matches('input[data-key="no_mesin"]')) open(ev.target,false);
  });
  document.addEventListener('keydown', ev => {
    if (ev.key==='Escape' && !panel.hidden) { ev.preventDefault(); close(); return; }
    if (ev.key==='ArrowDown' && ev.target.matches('input[data-key="no_mesin"]') && editable(ev.target)) {
      ev.preventDefault(); if (panel.hidden || field!==ev.target) open(ev.target,true);
      panel.querySelector('button')?.focus();
    } else if (!panel.hidden && panel.contains(ev.target) && ['ArrowDown','ArrowUp'].includes(ev.key)) {
      ev.preventDefault(); const buttons = Array.from(panel.querySelectorAll('button'));
      const i = buttons.indexOf(ev.target); buttons[i+(ev.key==='ArrowDown'?1:-1)]?.focus();
    }
  });
  document.addEventListener('focusin', ev => { if (!panel.hidden && !panel.contains(ev.target) && ev.target!==field && ev.target!==toggle) close(); });
  window.addEventListener('resize',close);
  window.addEventListener('scroll',ev=>{if(!panel.contains(ev.target))close();},true);
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/footer.php'; ?>
