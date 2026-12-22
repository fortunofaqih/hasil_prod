<?php
declare(strict_types=1);
require_once __DIR__.'/config/functions.php';
date_default_timezone_set('Asia/Jakarta');
function ng_user(string|array $role, ?string $menu=null): array {
    $u=require_login();
    $q=db()->prepare('SELECT id,username,nama,role,is_active FROM db_mcp_prod.users WHERE id=?');$q->execute([$u['id']]);$a=$q->fetch(PDO::FETCH_ASSOC);
    if (!$a || !$a['is_active'] || !in_array($a['role'],(array)$role,true) || $a['role']!==$u['role']) {http_response_code(403);exit('Akses NG ditolak.');}
    $q=db()->prepare('SELECT COUNT(*) FROM menus m JOIN role_menus r ON r.menu_id=m.id WHERE m.menu_key=? AND r.role=? AND r.is_active=1 AND m.is_active=1');$q->execute([$menu ?? ($a['role']==='manager'?'ng_laporan':$a['role']),$a['role']]);if(!$q->fetchColumn()){http_response_code(403);exit('Menu NG tidak aktif.');}return $a;
}
function ng_q(string $sql,array $args=[]): PDOStatement {$s=db()->prepare($sql);$s->execute($args);return $s;}
function ng_one(string $sql,array $args=[]): array {$r=ng_q($sql,$args)->fetch(PDO::FETCH_ASSOC);if(!$r)throw new DomainException('Data tidak ditemukan.');return $r;}
function ng_all(string $sql,array $args=[]): array {return ng_q($sql,$args)->fetchAll(PDO::FETCH_ASSOC);}
function ng_assert(bool $ok,string $message): void {if(!$ok)throw new DomainException($message);}
function ng_text(array $a,string $k,bool $required=false,int $max=255): string {$v=$a[$k]??'';ng_assert(is_scalar($v),'Input tidak valid.');$v=trim((string)$v);ng_assert(strlen($v)<=$max && (!$required || $v!==''),'Periksa isian '.$k.'.');return $v;}
function ng_num(array $a,string $k,bool $required=true,bool $integer=false): int { $v=ng_text($a,$k,$required);if($v==='')return 0;ng_assert((bool)preg_match($integer?'/^\d{1,9}$/D':'/^\d{1,9}(?:\.\d{1,2})?$/D',$v),'Angka tidak valid: '.$k);return $integer?(int)$v:(int)round((float)$v*100);}
function ng_kg(int $n): string {return number_format($n/100,2,'.','');}
function ng_c($v): int {return (int)round((float)$v*100);}
function ng_date(array $a,string $k,bool $required=false): ?string {$v=ng_text($a,$k,$required);if($v==='')return null;$d=DateTimeImmutable::createFromFormat('!Y-m-d',$v);ng_assert($d!==false && $d->format('Y-m-d')===$v,'Tanggal tidak valid: '.$k);return $v;}
function ng_choice(array $a,string $k,array $options): string {$v=ng_text($a,$k,true);ng_assert(in_array($v,$options,true),'Pilihan tidak valid: '.$k);return $v;}
function ng_insert(string $table,array $data): int { $ks=array_keys($data);ng_q('INSERT INTO `'.$table.'` (`'.implode('`,`',$ks).'`) VALUES ('.implode(',',array_fill(0,count($ks),'?')).')',array_values($data));return (int)db()->lastInsertId();}
function ng_update(string $table,int $id,array $data): void {ng_q('UPDATE `'.$table.'` SET '.implode(',',array_map(fn($k)=>'`'.$k.'`=?',array_keys($data))).' WHERE id=?',[...array_values($data),$id]);}
function ng_lock_sequence(string $prefix): array { $year=(int)(new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y');ng_q('INSERT INTO ng_sequence(prefix,tahun,last_no) VALUES(?,?,0) ON DUPLICATE KEY UPDATE last_no=last_no',[$prefix,$year]);$n=(int)ng_one('SELECT last_no FROM ng_sequence WHERE prefix=? AND tahun=? FOR UPDATE',[$prefix,$year])['last_no'];return [$year,$n]; }
function ng_number(string $prefix): string { [$year,$last]=ng_lock_sequence($prefix);$n=$last+1;ng_q('UPDATE ng_sequence SET last_no=? WHERE prefix=? AND tahun=?',[$n,$prefix,$year]);return sprintf('%s-%02d-%04d',$prefix,$year%100,$n); }
function ng_log(array $h,array $u,string $stage,string $action,string $note='',string $qc=''): void {ng_insert('ng_riwayat',['laporan_id'=>$h['id'],'putaran'=>$h['putaran'],'tahap'=>$stage,'tindakan'=>$action,'hasil_qc'=>$qc,'petugas'=>$u['nama'],'user_id'=>$u['id'],'keterangan'=>$note]);}
function ng_today(): string {return (new DateTimeImmutable('now',new DateTimeZone('Asia/Jakarta')))->format('Y-m-d');}
function ng_machine(string $m): string {ng_assert($m!=='','No mesin wajib.');$q=ng_q('SELECT id_mesin FROM mutiarac_db_purchase_system_13112026.master_mesin WHERE id_mesin=? LIMIT 1',[$m]);$v=$q->fetchColumn();ng_assert($v!==false,'No mesin tidak ditemukan di master.');return (string)$v;}
function ng_bon(array $h,array $d,array $u,int $kg,string $jenis,?int $rev=null): void {if($kg<=0)return;ng_insert('ng_bon_afal',['no_bon'=>ng_number('AFAL'),'laporan_id'=>$h['id'],'detail_id'=>$d['id'],'revisi_id'=>$rev,'berat'=>ng_kg($kg),'jenis'=>$jenis,'petugas'=>$u['nama']]);}
function ng_totals(int $id): array {return ng_one('SELECT COALESCE(SUM(sisa),0) sisa,COALESCE(SUM(bagus),0) bagus,COALESCE(SUM(afal),0) afal FROM ng_detail WHERE laporan_id=?',[$id]);}
function ng_sync(array $h,string $status,array $extra=[]): void {$t=ng_totals((int)$h['id']);ng_update('ng_laporan',(int)$h['id'],array_merge(['status'=>$status,'diterima'=>$t['bagus'],'afal'=>$t['afal'],'version'=>(int)$h['version']+1,'putaran'=>$h['putaran']],$extra));}
function ng_form_start(string $action,?array $h=null): void {echo '<form method="post" class="card card-mcp mb-3"><div class="card-body"><input type="hidden" name="csrf_token" value="'.e(csrf_token()).'"><input type="hidden" name="action" value="'.e($action).'">';if($h)echo '<input type="hidden" name="id" value="'.(int)$h['id'].'"><input type="hidden" name="version" value="'.(int)$h['version'].'">';}
function ng_form_end(string $label='Simpan'): void {echo '<button class="btn btn-primary mt-3 w-100" type="submit">'.e($label).'</button></div></form>';}
function ng_field(string $key,string $label,string $type='text',string $value='',bool $req=false,?array $options=null): void {if($key==='shift'||str_ends_with($key,'[shift]'))$options=['Shift 1','Shift 2','Shift 3'];echo '<div class="col-12 col-md-6 col-xl-4"><label class="form-label">'.e($label).'</label>'; $r=$req?' required':'';if($options!==null){echo '<select class="form-select" name="'.e($key).'"'.$r.'><option value="">Pilih...</option>';foreach($options as $o)echo '<option '.($o===$value?'selected ':'').'value="'.e($o).'">'.e($o).'</option>';echo '</select>';}elseif($type==='textarea'){echo '<textarea class="form-control" name="'.e($key).'"'.$r.'>'.e($value).'</textarea>';}else{echo '<input class="form-control" name="'.e($key).'" type="'.e($type==='kg'||$type==='int'?'number':$type).'" '.($type==='kg'?'min="0" step="0.01"':($type==='int'?'min="0" step="1"':'')).($key==='mesin'||str_ends_with($key,'[mesin]')?' list="ng-machines" placeholder="Pilih/ketik nomor mesin"':'').' value="'.e($value).'"'.$r.'>'; }echo '</div>';}

function ng_physical(int $bal,int $isi,int $kg): void {ng_assert($kg>0?($bal>0&&$isi>0):($bal===0&&$isi===0),'Jumlah fisik BAL dan isi wajib positif jika berat positif; jika berat nol isi keduanya nol.');}
