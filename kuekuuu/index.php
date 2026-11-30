<?php require 'config.php'; auth();
$pl=['semua'=>'Semua waktu','harian'=>'Harian','mingguan'=>'Mingguan','bulanan'=>'Bulanan','tahunan'=>'Tahunan'];
$per=array_key_exists($_GET['p']??'',$pl)?$_GET['p']:'semua';
[$a,$b,$lb,$d]=periode($per,$_GET['d']??date('Y-m-d'));
$w=$a?' WHERE t.tanggal BETWEEN ? AND ?':''; $pr=$a?[$a,$b]:[];

// Semua angka di dashboard memakai periode yang sama
$t=q("SELECT COALESCE(SUM(t.jumlah),0) j,COALESCE(SUM(t.terjual),0) t,COALESCE(SUM(t.retur),0) r,COALESCE(SUM(t.terjual*t.harga),0) p FROM titip t".$w,$pr)->fetch();
$mitra=q("SELECT m.nama,SUM(t.terjual) terjual,SUM(t.retur) retur,SUM(t.terjual*t.harga) pend FROM titip t JOIN mitra m ON m.id=t.mitra_id".$w." GROUP BY m.id ORDER BY pend DESC LIMIT 5",$pr)->fetchAll();
$prod=q("SELECT p.nama,SUM(t.terjual) terjual FROM titip t JOIN produk p ON p.id=t.produk_id".$w." GROUP BY p.id HAVING SUM(t.terjual)>0 ORDER BY terjual DESC",$pr)->fetchAll();

// Data diagram produk terlaris: 5 teratas + "Lainnya"
$warna=['#fdc200','#ee2000','#7c3aed','#ff6a00','#c2185b'];
$total=array_sum(array_column($prod,'terjual'));
$sl=[];foreach(array_slice($prod,0,5) as $i=>$p)$sl[]=['n'=>$p['nama'],'v'=>(int)$p['terjual'],'c'=>$warna[$i]];
if(count($prod)>5)$sl[]=['n'=>'Lainnya','v'=>$total-array_sum(array_column($sl,'v')),'c'=>'#b9a5ad'];
$cg=[];$acc=0;foreach($sl as $s){$from=$acc;$acc+=$s['v']/$total*100;$cg[]=$s['c'].' '.round($from,2).'% '.round($acc,2).'%';}

head('Dashboard','index'); ?>
<form method="get" class="card pbar noprint"><input type="hidden" name="p" value="<?=e($per)?>">
<div class="seg"><?php foreach($pl as $k=>$v)echo '<a href="?p='.$k.'&d='.e($d).'" class="'.($k==$per?'on':'').'">'.$v.'</a>';?></div>
<input type="date" name="d" value="<?=e($d)?>" onchange="this.form.submit()" <?=$per==='semua'?'hidden':''?> aria-label="Tanggal acuan">
</form>

<section class="stats">
<div class="stat big"><span>Total Pendapatan</span><small><?=e($lb)?></small><b><?=rp($t['p'])?></b></div>
<div class="stat"><span>Kue dititipkan</span><b><?=$t['j']?></b></div>
<div class="stat"><span>Terjual</span><b><?=$t['t']?></b></div>
<div class="stat"><span>Retur</span><b><?=$t['r']?></b></div></section>

<div class="two"><section class="card"><h2>Mitra teraktif</h2><p class="sub">Periode: <?=e($lb)?></p>
<table class="tbl-resp">
  <thead><tr><th>Mitra</th><th>Terjual</th><th>Retur</th><th>Total Pendapatan</th></tr></thead>
  <tbody>
  <?php foreach($mitra as $m){ ?>
  <tr>
    <td class="td-head"><b><?=e($m['nama'])?></b></td>
    <td data-label="🛍️ Terjual"><span><?=$m['terjual']?> kue</span></td>
    <td data-label="↩️ Retur"><span><?=$m['retur']?> kue</span></td>
    <td data-label="💰 Pendapatan"><b><?=rp($m['pend'])?></b></td>
  </tr>
  <?php }
  if(!$mitra)echo '<tr><td colspan=4 class="empty">Belum ada transaksi pada periode ini.</td></tr>';?>
  </tbody>
</table></section>

<section class="card"><h2>Produk Terlaris</h2><p class="sub">Berdasarkan jumlah produk terjual · <?=e($lb)?></p>
<?php if($sl){ ?>
<div class="pie" style="background:conic-gradient(<?=implode(',',$cg)?>)" role="img" aria-label="Diagram produk terlaris"></div>
<ol class="legend"><?php foreach($sl as $i=>$s)echo '<li><i style="background:'.$s['c'].'"></i><em>'.($s['n']==='Lainnya'?'':'#'.($i+1)).'</em><span>'.e($s['n']).'</span><b>'.round($s['v']/$total*100).'%</b></li>';?></ol>
<?php }else echo '<p class="empty">Belum ada penjualan pada periode ini.</p>'; ?></section></div>
<?php foot();