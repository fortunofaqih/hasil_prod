<?php
declare(strict_types=1);

// Read-only analysis. All weight amounts are integer hundredths of a kg.
function ngad_scalar(string $key, string $default = ''): string {
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}
function ngad_date(string $str): bool {
    if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D',$str) || substr($str,0,4)==='0000') return false;
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $str);
    return $d !== false && $d->format('Y-m-d') === $str;
}
function ngad_filters(string $today): array {
    $from = ngad_scalar('from', substr($today, 0, 7).'-01');
    $to = ngad_scalar('to', $today);
    $warning = '';
    if (!ngad_date($from) || !ngad_date($to) || $from > $to) {
        $from = substr($today, 0, 7).'-01'; $to = $today;
        $warning = 'Periode tidak valid; ditampilkan bulan berjalan.';
    }
    return ['from'=>$from,'to'=>$to,'bagian'=>substr(ngad_scalar('bagian'),0,255),
        'sumber'=>substr(ngad_scalar('sumber'),0,255),'jenis'=>substr(ngad_scalar('jenis'),0,255),
        'q'=>substr(ngad_scalar('q'),0,255),'warning'=>$warning];
}
function ngad_sql(array $f): array {
    $where = 'h.tanggal BETWEEN ? AND ?'; $args = [$f['from'],$f['to']];
    foreach (['bagian','sumber','jenis'] as $key) {
        if ($f[$key] !== '') { $where .= ' AND h.'.$key.' = ?'; $args[] = $f[$key]; }
    }
    if ($f['q'] !== '') {
        $where .= ' AND (h.no_laporan LIKE ? OR h.customer LIKE ? OR h.no_mcp LIKE ?)';
        $like = '%'.$f['q'].'%'; array_push($args,$like,$like,$like);
    }
    // One statement: coherent report and detail balances, including missing detail.
    // No join to ng_revisi or ng_bon_afal: multiple rounds must not multiply totals.
    $sql = 'SELECT h.id,h.no_laporan,h.tanggal,h.customer,h.bagian,h.sumber,h.jenis,h.asal,
        h.status,h.jumlah,h.diterima,h.afal AS afal_header,h.putaran,h.deskripsi,
        h.masalah,h.status_korektif,h.target,h.tgl_selesai,h.pic_korektif,h.efektivitas,
        d.id AS detail_id,d.berat_ng,d.bagus AS detail_ok,d.afal AS detail_afal,
        d.sisa,d.selisih,d.mesin,d.shift,d.kondisi
        FROM ng_laporan h LEFT JOIN ng_detail d ON d.laporan_id=h.id
        WHERE '.$where.' ORDER BY h.id,d.id';
    return [$sql,$args];
}
function ngad_c($value): int { return (int)round((float)$value * 100); }
function ngad_kg(int $c): string { return number_format($c/100, 2, ',', '.'); }
function ngad_num(int $n): string { return number_format($n, 0, ',', '.'); }
function ngad_pct(int $n, int $d): string { return $d > 0 ? number_format(100*$n/$d,1,',','.').'%' : '—'; }
function ngad_label($v): string { $v=trim((string)$v); return $v===''?'(Belum diisi)':$v; }
function ngad_age(string $date, string $today): int {
    return max(0, (int)(new DateTimeImmutable($date))->diff(new DateTimeImmutable($today))->format('%r%a'));
}
function ngad_rank(array &$map, string $key, int $weight, int $afal=0): void {
    if (!isset($map[$key])) $map[$key]=['count'=>0,'kg'=>0,'afal'=>0];
    ++$map[$key]['count']; $map[$key]['kg'] += $weight; $map[$key]['afal'] += $afal;
}
function ngad_sort(array &$map): void {
    uasort($map, static fn(array $a,array $b): int => ($b['kg']<=>$a['kg']) ?: ($b['count']<=>$a['count']));
}
function ngad_add_notice(array &$list,array $row,string $metric): void {
    // Keep at most 20 most urgent rows in memory.
    $list[]=$row;
    usort($list,static fn(array $a,array $b): int => ($b[$metric]<=>$a[$metric]) ?: strcmp($a['no'],$b['no']));
    if(count($list)>20) array_pop($list);
}
function ngad_empty(): array {
    return ['reports'=>0,'open'=>0,'done'=>0,'potong'=>0,'initial'=>0,'ok'=>0,'afal'=>0,
        'sisa_open'=>0,'sisa_potong'=>0,'sisa_closed'=>0,'diff'=>0,'detail_count'=>0,
        'no_detail'=>0,'mismatch'=>0,'item_diff'=>0,'overdue'=>0,'overdue_unfinished'=>0,
        'overdue_verification'=>0,'corrective_open'=>0,'corrective_closed'=>0,'defect_total'=>0,
        'status'=>[],'months'=>[],'bagian'=>[],'sumber'=>[],'jenis'=>[],'asal'=>[],'customer'=>[],
        'machine'=>[],'shift'=>[],'condition'=>[],'defects'=>[],'aging'=>['0–2 hari'=>0,'3–7 hari'=>0,'8–14 hari'=>0,'15+ hari'=>0],
        'backlog'=>[],'overdue_rows'=>[]];
}
function ngad_finish(array &$a,array $h,string $today): void {
    $status=ngad_label($h['status']);
    $terminal=in_array($status,['SELESAI - REJECT/AFAL','SELESAI - KIRIM GUDANG','SELESAI - LANJUT POTONG'],true);
    $potong=$status==='SELESAI - LANJUT POTONG';
    $initial=ngad_c($h['jumlah']); $a['reports']++;
    $a['initial']+=$initial; $a['ok']+=$h['_ok']; $a['afal']+=$h['_afal']; $a['diff']+=$h['_diff'];
    if ($terminal) {$a['done']++;} else {$a['open']++;}
    if ($potong) {$a['potong']++; $a['sisa_potong']+=$h['_sisa'];}
    elseif ($terminal) {$a['sisa_closed']+=$h['_sisa'];}
    else {$a['sisa_open']+=$h['_sisa'];}
    if (!$h['_n']) $a['no_detail']++;
    if (!$h['_n'] || $initial!==$h['_awal'] || $h['_awal']!==$h['_ok']+$h['_afal']+$h['_sisa']+$h['_diff']
        || ngad_c($h['diterima'])!==$h['_ok'] || ngad_c($h['afal_header'])!==$h['_afal']) $a['mismatch']++;
    ngad_rank($a['status'],$status,$initial);
    foreach (['bagian','sumber','jenis','asal','customer'] as $key) ngad_rank($a[$key],ngad_label($h[$key]),$initial,$h['_afal']);
    $month=substr($h['tanggal'],0,7);
    if(!isset($a['months'][$month]))$a['months'][$month]=['count'=>0,'initial'=>0,'ok'=>0,'afal'=>0];
    $a['months'][$month]['count']++;$a['months'][$month]['initial']+=$initial;
    $a['months'][$month]['ok']+=$h['_ok'];$a['months'][$month]['afal']+=$h['_afal'];
    // Count each distinct selected descriptor once per report, never allocate full kg to each defect.
    $desc=trim((string)$h['deskripsi']); if($desc==='')$desc=(string)$h['masalah'];
    $unique=[];
    foreach(explode(',',$desc) as $v) { $v=trim($v); if($v!=='') $unique[strtolower($v)]=$v; }
    if(!$unique)$unique=[''=>'(Belum diisi)'];
    foreach($unique as $key=>$label) {
        if(!isset($a['defects'][$key]))$a['defects'][$key]=['label'=>$label,'count'=>0];
        $a['defects'][$key]['count']++;$a['defect_total']++;
    }
    $age=ngad_age($h['tanggal'],$today);
    if (!$terminal) {
        $bucket=$age<=2?'0–2 hari':($age<=7?'3–7 hari':($age<=14?'8–14 hari':'15+ hari'));
        $a['aging'][$bucket]++;
        ngad_add_notice($a['backlog'],['no'=>$h['no_laporan'],'customer'=>$h['customer'],'bagian'=>$h['bagian'],
            'tanggal'=>$h['tanggal'],'status'=>$status,'age'=>$age,'sisa'=>$h['_sisa'],'putaran'=>(int)$h['putaran']],'age');
    }
    $corrective=strtoupper(trim((string)$h['status_korektif']));
    $target=(string)$h['target'];
    if($corrective==='CLOSED')$a['corrective_closed']++;
    elseif($corrective!=='')$a['corrective_open']++;
    // Target refers to completion of corrective action, not QC's effectiveness verification.
    // A completion date by the target means no overdue execution even if QC still needs to verify.
    $finished=(string)($h['tgl_selesai']??'');
    if($corrective!=='CLOSED' && ngad_date($target) && $target<$today
        && (!ngad_date($finished) || $corrective==='PERLU PERBAIKAN')) {
        $a['overdue']++; $a['overdue_unfinished']++;
        ngad_add_notice($a['overdue_rows'],['no'=>$h['no_laporan'],'tanggal'=>$h['tanggal'],'target'=>$target,
            'pic'=>$h['pic_korektif'],'status'=>ngad_label($h['status_korektif']),'late'=>ngad_age($target,$today)],'late');
    }
    if($corrective==='MENUNGGU VERIFIKASI' && ngad_date($finished))$a['overdue_verification']++;
}
function ngad_aggregate(iterable $rows,string $today): array {
    $a=ngad_empty();$h=null;
    foreach($rows as $r) {
        if($h===null || (string)$h['id']!==(string)$r['id']) {
            if($h!==null)ngad_finish($a,$h,$today);
            $h=$r+['_ok'=>0,'_afal'=>0,'_sisa'=>0,'_diff'=>0,'_awal'=>0,'_n'=>0];
        }
        if($r['detail_id']===null) continue;
        $weight=ngad_c($r['berat_ng']);$diff=ngad_c($r['selisih']);
        $h['_n']++;$a['detail_count']++;
        $h['_awal']+=$weight;$h['_ok']+=ngad_c($r['detail_ok']);$h['_afal']+=ngad_c($r['detail_afal']);
        $h['_sisa']+=ngad_c($r['sisa']);$h['_diff']+=$diff;
        if($diff!==0)$a['item_diff']++;
        foreach(['machine'=>'mesin','shift'=>'shift','condition'=>'kondisi'] as $key=>$col) {
            $label=ngad_label($r[$col]);
            if($key==='shift' && preg_match('/^(?:shift\s*)?([123])$/i',$label,$m))$label='Shift '.$m[1];
            ngad_rank($a[$key],$label,$weight,ngad_c($r['detail_afal']));
        }
    }
    if($h!==null)ngad_finish($a,$h,$today);
    foreach(['status','bagian','sumber','jenis','asal','customer','machine','shift','condition'] as $key)ngad_sort($a[$key]);
    uasort($a['defects'],static fn(array $x,array $y):int=>($y['count']<=>$x['count'])?:strcmp($x['label'],$y['label']));
    ksort($a['months']);
    return $a;
}
function ngad_options(PDO $pdo,string $column,string $selected): array {
    if(!in_array($column,['bagian','sumber','jenis'],true))throw new InvalidArgumentException('Invalid column');
    $values=$pdo->query('SELECT DISTINCT '.$column.' FROM ng_laporan WHERE '.$column." <> '' ORDER BY ".$column)->fetchAll(PDO::FETCH_COLUMN);
    if($selected!==''&&!in_array($selected,$values,true))$values[]=$selected;
    return $values;
}
