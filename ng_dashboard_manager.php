<?php
declare(strict_types=1);
require_once __DIR__.'/ng_common.php';
require_once __DIR__.'/ng_analisis_data.php';

// Same login and menu authorization for the full page AND every polling request.
$user=ng_user('manager','ng_laporan');
$pdo=db();
$today=ng_today();
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');

function ngad_live_kind(array $h): string {
    $s=strtoupper(trim((string)$h['sumber']));
    if(in_array($s,['QC','KEMBALIAN QC'],true)) return 'QC';
    if($s==='WIP') return 'WIP';
    if(in_array($s,['RTR','RETUR','RETUR CUSTOMER'],true)) return 'RTR';
    if(preg_match('/^(QC|WIP|RTR)(?:-|\/)/i',(string)$h['no_laporan'],$m)) return strtoupper($m[1]);
    return $s!==''?$s:'Lainnya';
}
function ngad_live_collect(iterable $rows,array &$live): Generator {
    $last=null;
    foreach($rows as $r) {
        $id=(string)$r['id'];
        if($last!==$id) {
            $last=$id;
            $date=(string)$r['tanggal'];
            if(ngad_date($date)){
                $live['from']=min($live['from'],$date);
                $live['to']=max($live['to'],$date);
            }
            // Same terminal product status rules as ngad_finish.
            $status=ngad_label($r['status']);
            $done=in_array($status,['SELESAI - REJECT/AFAL','SELESAI - KIRIM GUDANG','SELESAI - LANJUT POTONG'],true);
            $kind=ngad_live_kind($r);
            if(!isset($live['groups'][$kind]))$live['groups'][$kind]=['active'=>0,'processing'=>0];
            if(!$done){
                $live['groups'][$kind]['active']++;
                // A fresh report awaiting the first decision is not yet in execution.
                // After revision starts, a later wait for admin remains in processing.
                if((int)$r['putaran']>0 || in_array($status,['PROSES REVISI/SORTIR','MENUNGGU IZIN QC','MENUNGGU QC'],true)){
                    $live['groups'][$kind]['processing']++;
                }
                $kg=ngad_c($r['jumlah']);
                $live['rows'][]=['no'=>(string)$r['no_laporan'],'jenis'=>ngad_label($r['jenis']),'kg'=>$kg,'tanggal'=>$date];
                $live['total']+=$kg;
            }
        }
        yield $r; // unchanged rows for the existing analytics aggregator
    }
}
function ngad_live_report_url(int $report,array $live,?array $row=null): string {
    return BASE_URL.'ng_laporan.php?'.http_build_query([
        'report'=>$report,'from'=>$row['tanggal']??$live['from'],'to'=>$row['tanggal']??$live['to'],'q'=>$row['no']??''
    ]);
}
function ngad_live_snapshot(PDO $pdo,string $today): array {
    // No dashboard filters. Valid DB date bounds include all historical/future dated reports.
    $f=['from'=>'1000-01-01','to'=>'9999-12-31','bagian'=>'','sumber'=>'','jenis'=>'','q'=>'','warning'=>''];
    $live=['from'=>$today,'to'=>$today,'groups'=>['QC'=>['active'=>0,'processing'=>0],'WIP'=>['active'=>0,'processing'=>0],'RTR'=>['active'=>0,'processing'=>0]],'rows'=>[],'total'=>0];
    [$sql,$args]=ngad_sql($f);
    $stmt=$pdo->prepare($sql);$stmt->execute($args);
    try { $a=ngad_aggregate(ngad_live_collect($stmt,$live),$today); }
    finally { $stmt->closeCursor(); }
    $live['rows']=array_reverse($live['rows']);
    return [$a,$live];
}

$error=false;$a=ngad_empty();
$live=['from'=>$today,'to'=>$today,'groups'=>[],'rows'=>[],'total'=>0];
try { [$a,$live]=ngad_live_snapshot($pdo,$today); }
catch(Throwable $ex){ error_log('NG dashboard: '.$ex->getMessage()); $error=true; }

function ngad_live_render(array $a,array $live,bool $error): void { ?>
<div id="ng-live-content">
  <div class="card card-mcp mb-3">
    <div class="card-header">4 laporan NG</div>
    <div class="card-body"><div class="row g-2">
      <?php foreach([1=>'Laporan NG',2=>'Hasil Revisi Sortir',3=>'Riwayat Proses',4=>'Detail NG'] as $i=>$label): ?>
        <div class="col-12 col-sm-6 col-xl-3"><a class="btn btn-outline-primary w-100" href="<?= e(ngad_live_report_url($i,$live)) ?>"><?= e($label) ?></a></div>
      <?php endforeach; ?>
    </div></div>
  </div>
  <?php if($error): ?>
    <div class="alert alert-danger">Analisis NG tidak dapat dimuat. Periksa koneksi dan struktur tabel NG.</div>
  <?php else: ?>
    <?php if(!$a['reports']): ?><div class="alert alert-info">Belum ada laporan NG.</div><?php endif; ?>
    <h2 class="h5 mt-4 mb-3">Ringkasan penanganan</h2>
    <div class="row g-2 g-md-3 mb-3">
      <?php
      $metrics=[
        ['Total laporan',ngad_num($a['reports']),''],
        ['Dalam penanganan',ngad_num($a['open']),'ng-amber'],
        ['Selesai',ngad_num($a['done']),'ng-green']
      ]; foreach($metrics as [$label,$value,$class]): ?>
        <div class="col-4"><div class="ng-kpi"><div class="small ng-subtitle"><?= e($label) ?></div><strong class="<?= e($class) ?>"><?= e($value) ?></strong></div></div>
      <?php endforeach; ?>
    </div>
    <div class="small text-muted mb-3">Total laporan mencakup riwayat selesai; dalam penanganan mencakup semua laporan aktif.</div>
    <?php if($a['mismatch']||$a['sisa_closed']!==0): ?>
      <div class="alert alert-warning">
        <strong>Periksa konsistensi data.</strong>
        <?= ngad_num($a['mismatch']) ?> laporan memiliki ketidaksesuaian header/detail, neraca berat, atau tidak memiliki detail (<?= ngad_num($a['no_detail']) ?> tanpa detail).
        Sisa pada laporan selesai selain lanjut potong: <?= ngad_kg($a['sisa_closed']) ?> kg.
        Silakan periksa Laporan NG dan Detail NG; tidak ada data yang diubah otomatis.
      </div>
    <?php endif; ?>
    <div class="card card-mcp mb-3">
      <div class="card-header">Laporan aktif dan penanganan per jenis laporan</div>
      <div class="card-body">
        <p class="small text-muted mb-2">Laporan aktif mencakup seluruh laporan belum selesai. Dalam proses penanganan adalah bagian dari laporan aktif yang telah mulai revisi/sortir atau pemeriksaan. QC = Kembalian QC, RTR = Retur Customer.</p>
        <div class="ng-plot" id="ng-active-wrap" hidden><canvas id="ng-active-chart" role="img" aria-label="Grafik laporan aktif dan dalam proses penanganan per jenis laporan"></canvas></div>
        <div class="table-responsive"><table class="table table-sm table-mcp ng-table mb-0"><thead><tr><th>Jenis laporan</th><th class="text-end">Laporan aktif</th><th class="text-end">Dalam proses penanganan</th></tr></thead>
          <tbody><?php $activeTotal=0;$processingTotal=0;foreach($live['groups'] as $kind=>$g):$activeTotal+=$g['active'];$processingTotal+=$g['processing']; ?>
            <tr><td><?= e((string)$kind) ?></td><td class="ng-num"><?= ngad_num($g['active']) ?></td><td class="ng-num"><?= ngad_num($g['processing']) ?></td></tr>
          <?php endforeach; ?></tbody>
          <tfoot><tr><th>Total</th><th class="text-end"><?= ngad_num($activeTotal) ?></th><th class="text-end"><?= ngad_num($processingTotal) ?></th></tr></tfoot>
        </table></div>
      </div>
    </div>
    <div class="card card-mcp mb-3">
      <div class="card-header">Rincian jumlah NG per laporan aktif</div>
      <div class="card-body">
        <p class="small text-muted mb-2">Jumlah NG awal (kg) per nomor laporan yang belum selesai, bukan saldo sisa sortir.</p>
        <div class="table-responsive ng-live-table" id="ng-active-list"><table class="table table-sm table-mcp ng-table mb-0"><thead><tr><th>No. laporan</th><th>Jenis produk</th><th class="text-end">Jumlah NG (kg)</th></tr></thead>
          <tbody><?php foreach($live['rows'] as $r): ?>
            <tr><td><a href="<?= e(ngad_live_report_url(1,$live,$r)) ?>"><?= e($r['no']) ?></a></td><td><?= e($r['jenis']) ?></td><td class="ng-num"><?= ngad_kg($r['kg']) ?></td></tr>
          <?php endforeach; if(!$live['rows']): ?><tr><td colspan="3" class="text-muted">Tidak ada laporan aktif.</td></tr><?php endif; ?></tbody>
          <tfoot><tr><th colspan="2">Total NG (<?= ngad_num(count($live['rows'])) ?> laporan)</th><th class="text-end"><?= ngad_kg($live['total']) ?></th></tr></tfoot>
        </table></div>
      </div>
    </div>
    <div class="row g-3 mb-3">
      <div class="col-12 col-xl-5"><div class="card card-mcp h-100"><div class="card-header">Pareto deskripsi NG</div><div class="card-body">
        <p class="small text-muted">Frekuensi pilihan deskripsi pada laporan awal, termasuk pilihan ganda. Persentase kumulatif dihitung dari seluruh kemunculan deskripsi.</p>
        <div class="table-responsive"><table class="table table-sm table-mcp ng-table mb-0"><thead><tr><th>Deskripsi</th><th class="text-end">Frekuensi</th><th class="text-end">Kumulatif</th></tr></thead><tbody>
          <?php $cumulative=0;foreach(array_slice($a['defects'],0,10,true) as $r): $cumulative+=$r['count']; ?>
            <tr><td class="ng-name"><?= e($r['label']) ?><div class="ng-track"><div class="ng-fill" style="width:<?= number_format(100*$r['count']/max(1,$a['defect_total']),3,'.','') ?>%"></div></div></td><td class="ng-num"><?= ngad_num($r['count']) ?></td><td class="ng-num"><?= ngad_pct($cumulative,$a['defect_total']) ?></td></tr>
          <?php endforeach; if(!$a['defects']): ?><tr><td colspan="3" class="text-muted">Belum ada data.</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php if(count($a['defects'])>10): ?><p class="small text-muted mb-0 mt-2">10 dari <?= count($a['defects']) ?> deskripsi ditampilkan (total <?= ngad_num($a['defect_total']) ?> kemunculan).</p><?php endif; ?>
      </div></div></div>
      <div class="col-12 col-xl-7"><div class="card card-mcp h-100">
        <div class="card-header">Tren berat NG per bulan laporan</div>
        <div class="card-body">
          <p class="small text-muted mb-2">Berat awal NG, OK dan afal disetujui dikelompokkan berdasarkan bulan laporan awal.</p>
          <?php if($a['months']): ?><div class="ng-plot" id="ng-trend-wrap" hidden><canvas id="ng-trend" role="img" aria-label="Grafik berat awal, OK disetujui dan afal disetujui menurut bulan laporan"></canvas></div><?php endif; ?>
          <div class="table-responsive"><table class="table table-sm table-mcp ng-table mb-0"><thead><tr><th>Bulan</th><th class="text-end">Laporan</th><th class="text-end">Awal kg</th><th class="text-end">OK kg</th><th class="text-end">Afal kg</th></tr></thead><tbody>
            <?php foreach($a['months'] as $month=>$m): ?><tr><td><?= e($month) ?></td><td class="ng-num"><?= ngad_num($m['count']) ?></td><td class="ng-num"><?= ngad_kg($m['initial']) ?></td><td class="ng-num"><?= ngad_kg($m['ok']) ?></td><td class="ng-num"><?= ngad_kg($m['afal']) ?></td></tr><?php endforeach; ?>
            <?php if(!$a['months']): ?><tr><td colspan="5" class="text-muted">Belum ada data.</td></tr><?php endif; ?>
          </tbody></table></div>
        </div>
      </div></div>
    </div>
    <script type="application/json" id="ng-chart-data"><?= json_encode(['months'=>$a['months'],'groups'=>$live['groups']],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
  <?php endif; ?>
</div>
<?php }
if(($_GET['ng_live']??'')==='1'){
    header('Content-Type: text/html; charset=UTF-8');
    if($error)http_response_code(500);
    ngad_live_render($a,$live,$error);
    exit;
}
$pageTitle='Analisis Produk Non Good';
require __DIR__.'/header.php';
?>
<style>
#ng-analysis{--ng-blue:#17558d;min-width:0}
#ng-analysis .ng-kpi{height:100%;border:1px solid #dce3ea;border-radius:.7rem;background:#fff;padding:1rem;box-shadow:0 2px 8px rgba(25,55,83,.04)}
#ng-analysis .ng-kpi strong{display:block;font-size:clamp(1.15rem,3vw,1.85rem);line-height:1.25;color:#173855;overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
#ng-analysis .ng-kpi .ng-green{color:#16704a}#ng-analysis .ng-kpi .ng-amber{color:#976016}
#ng-analysis .ng-track{height:8px;background:#e8eef3;border-radius:20px;overflow:hidden;margin:4px 0 2px}
#ng-analysis .ng-fill{height:100%;background:var(--ng-blue);border-radius:20px}
#ng-analysis .ng-plot{position:relative;height:300px;min-width:0}
#ng-analysis .ng-table th{white-space:nowrap;font-size:.83rem}
#ng-analysis .ng-table td{font-size:.86rem;vertical-align:middle}
#ng-analysis .ng-table .ng-num{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
#ng-analysis .ng-table .ng-name{min-width:125px;overflow-wrap:anywhere}
#ng-analysis .ng-subtitle{color:#566879}
#ng-analysis .card-header{font-weight:600}
@media(max-width:575px){#ng-analysis .ng-plot{height:245px}#ng-analysis .ng-kpi{padding:.6rem}#ng-analysis .ng-kpi .ng-subtitle{font-size:.75rem;min-height:2.2em;overflow-wrap:anywhere}}
#ng-analysis .ng-live-table{max-height:360px;overflow:auto}
#ng-analysis .ng-live-table thead th,#ng-analysis .ng-live-table tfoot th{position:sticky;background:#fff;z-index:1}
#ng-analysis .ng-live-table thead th{top:0}#ng-analysis .ng-live-table tfoot th{bottom:0}
#ng-analysis .ng-live-status{font-size:.8rem;color:#586575}
</style>
<section id="ng-analysis" class="mb-4">
  <div class="page-heading">
    <div><h1>Sistem Pengendalian Produk Non Good</h1><div class="page-subtitle">Dashboard analisis Manager · akses hanya baca</div></div>
    <div class="d-flex gap-2 flex-wrap"><a class="btn btn-outline-secondary" href="<?= e(BASE_URL.'dashboard.php') ?>">Dashboard Utama</a><a class="btn btn-outline-secondary" href="<?= e(BASE_URL.'manager.php') ?>">Halaman Manager</a></div>
  </div>
  <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <span class="ng-live-status" id="ng-live-status" role="status">Diperbarui otomatis setiap 15 detik saat halaman aktif.</span>
    <button class="btn btn-sm btn-outline-secondary" id="ng-refresh" type="button">Perbarui sekarang</button>
  </div>
  <?php ngad_live_render($a,$live,$error); ?>
</section>
<script src="<?= e(BASE_URL.'library/chartjs/chart.umd.js') ?>"></script>
<script>
(function(){
    const endpoint=<?= json_encode(BASE_URL.'ng_dashboard_manager.php?ng_live=1',JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
    const indicator=document.getElementById('ng-live-status');
    const button=document.getElementById('ng-refresh');
    let charts=[],busy=false,timer=null;

    function renderCharts(){
        if(typeof Chart==='undefined')return; // Tables remain available.
        const el=document.getElementById('ng-chart-data');
        if(!el)return;
        const data=JSON.parse(el.textContent);
        function draw(id,config){
            const canvas=document.getElementById(id);
            if(!canvas)return;
            const wrapper=canvas.parentElement;
            try {wrapper.hidden=false;charts.push(new Chart(canvas,config));}
            catch(e){wrapper.hidden=true;}
        }
        const labels=Object.keys(data.groups);
        draw('ng-active-chart',{
            type:'bar',
            data:{labels:labels,datasets:[
               {label:'Laporan aktif',data:labels.map(k=>data.groups[k].active),backgroundColor:'#17558d',borderRadius:3},
               {label:'Dalam proses penanganan',data:labels.map(k=>data.groups[k].processing),backgroundColor:'#d99a32',borderRadius:3}
            ]},
            options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{precision:0},title:{display:true,text:'Laporan'}}},plugins:{legend:{position:'bottom'}}}
        });
        const months=Object.keys(data.months);
        const series=(key,label,color)=>({label:label,data:months.map(m=>data.months[m][key]/100),backgroundColor:color,borderRadius:3});
        draw('ng-trend',{
            type:'bar',data:{labels:months,datasets:[series('initial','NG awal','#17558d'),series('ok','OK disetujui','#16815b'),series('afal','Afal disetujui','#c35857')]},
            options:{responsive:true,maintainAspectRatio:false,scales:{y:{beginAtZero:true,title:{display:true,text:'kg'}}},plugins:{legend:{position:'bottom'}}}
        });
    }
    function schedule(){clearTimeout(timer);if(!document.hidden)timer=setTimeout(refresh,15000);}
    function stamp(){
        return new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',second:'2-digit'});
    }
    // Compare pristine fragments rather than live DOM mutated by Chart.js.
    let previous=document.getElementById('ng-live-content').innerHTML;
    async function refresh(){
        if(busy)return;
        clearTimeout(timer);
        if(document.hidden){schedule();return;}
        busy=true;button.disabled=true;
        const controller=new AbortController();
        const timeout=setTimeout(()=>controller.abort(),12000);
        try{
            const response=await fetch(endpoint,{credentials:'same-origin',cache:'no-store',signal:controller.signal});
            if(!response.ok||response.redirected)throw new Error('HTTP '+response.status);
            const doc=new DOMParser().parseFromString(await response.text(),'text/html');
            const next=doc.getElementById('ng-live-content');
            const current=document.getElementById('ng-live-content');
            if(!next||!next.querySelector('#ng-chart-data'))throw new Error('Respons NG tidak valid');
            if(next.innerHTML!==previous){
                const list=document.getElementById('ng-active-list');
                const scrollTop=list?list.scrollTop:0,scrollLeft=list?list.scrollLeft:0;
                charts.forEach(chart=>chart.destroy());charts=[];
                previous=next.innerHTML;
                current.replaceWith(document.importNode(next,true));
                renderCharts();
                const newList=document.getElementById('ng-active-list');
                if(newList){newList.scrollTop=scrollTop;newList.scrollLeft=scrollLeft;}
            }
            indicator.textContent='Terakhir diperbarui '+stamp()+' • otomatis setiap 15 detik';
        }catch(err){
            indicator.textContent='Pembaruan gagal. Data sebelumnya tetap ditampilkan; coba lagi atau login ulang.';
        }finally{
            clearTimeout(timeout);busy=false;button.disabled=false;schedule();
        }
    }
    renderCharts();
    button.addEventListener('click',refresh);
    document.addEventListener('visibilitychange',()=>{if(document.hidden)clearTimeout(timer);else refresh();});
    schedule();
})();
</script>
<?php require __DIR__.'/footer.php'; ?>
