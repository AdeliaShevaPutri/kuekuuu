<?php require 'config.php'; auth();
$pl=['semua'=>'Semua waktu','harian'=>'Harian','mingguan'=>'Mingguan','bulanan'=>'Bulanan','tahunan'=>'Tahunan'];
$per=array_key_exists($_GET['p']??'',$pl)?$_GET['p']:'harian';
[$a,$b,$lb,$d]=periode($per,$_GET['d']??date('Y-m-d'));
$w=$a?' WHERE t.tanggal BETWEEN ? AND ?':''; $pr=$a?[$a,$b]:[];

// Ambil transaksi menggunakan LEFT JOIN agar riwayat transaksi tetap aman
$rows=q("SELECT t.*,
                COALESCE(m.nama, '(Mitra nonaktif)') mn,
                COALESCE(p.nama, '(Kue nonaktif)') pn 
         FROM titip t 
         LEFT JOIN mitra m ON m.id=t.mitra_id 
         LEFT JOIN produk p ON p.id=t.produk_id".$w." 
         ORDER BY t.tanggal DESC, t.id DESC",$pr)->fetchAll();

// Hitung total rekapan
$T=['j'=>0,'t'=>0,'r'=>0,'p'=>0];
foreach($rows as $r){
    $T['j'] += (int)$r['jumlah'];
    $T['t'] += (int)$r['terjual'];
    $T['r'] += (int)$r['retur'];
    $T['p'] += ((int)$r['terjual'] * (int)$r['harga']);
}

// Unduh file CSV
if(isset($_GET['csv'])){
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=laporan-$per-$d.csv");
    $o=fopen('php://output','w');
    fprintf($o, chr(0xEF).chr(0xBB).chr(0xBF));
    fputcsv($o,['Tanggal','Mitra','Kue','Titip','Terjual','Retur','Pendapatan']);
    foreach($rows as $r){
        fputcsv($o,[
            $r['tanggal'],
            $r['mn'],
            $r['pn'],
            (int)$r['jumlah'],
            (int)$r['terjual'],
            (int)$r['retur'],
            ((int)$r['terjual'] * (int)$r['harga'])
        ]);
    }
    fputcsv($o,['TOTAL REKAPAN','','',$T['j'],$T['t'],$T['r'],$T['p']]);
    fclose($o);
    exit;
}

head('Laporan Penjualan','laporan'); ?>

<!-- Header Khusus Cetak / PDF -->
<div class="print-header" style="display:none">
  <div style="display:flex;justify-content:space-between;align-items:flex-end">
    <div>
      <h2 style="margin:0;font-size:20px;color:#000;font-family:Arial,sans-serif">KUEKU · KUE BU ZULFA</h2>
      <p style="margin:2px 0 0;font-size:12px;color:#444">Laporan Penjualan Titip Jual (Konsinyasi)</p>
    </div>
    <div style="text-align:right;font-size:11px;color:#555">
      Dicetak: <?=date('d/m/Y H:i')?> WIB
    </div>
  </div>
  <div style="margin-top:10px;padding-top:6px;border-top:1px solid #333;display:flex;justify-content:space-between;font-size:12px">
    <span><b>Filter:</b> <?=e($pl[$per])?></span>
    <span><b>Periode:</b> <?=e($lb)?></span>
  </div>
</div>

<form method="get" class="card pbar noprint"><input type="hidden" name="p" value="<?=e($per)?>">
<div class="seg"><?php foreach($pl as $k=>$v)echo '<a href="?p='.$k.'&d='.e($d).'" class="'.($k==$per?'on':'').'">'.$v.'</a>';?></div>
<input type="date" name="d" value="<?=e($d)?>" onchange="this.form.submit()" <?=$per==='semua'?'hidden':''?> aria-label="Tanggal acuan">
<span class="grow"></span>
<a class="btn" href="?p=<?=$per?>&d=<?=e($d)?>&csv=1">Unduh CSV</a><button type="button" class="ghost" onclick="print()">Cetak</button></form>

<section class="card">
<h2 class="noprint">Laporan <?=strtolower($pl[$per])?>: <?=e($lb)?></h2>
<table class="tbl-resp tbl-laporan">
  <thead>
    <tr>
      <th class="col-no text-center">No</th>
      <th class="col-tgl">Tanggal &amp; Jam</th>
      <th class="col-mitra">Mitra / Warung</th>
      <th class="col-kue">Kue</th>
      <th class="col-titip text-center">Titip</th>
      <th class="col-terjual text-center">Terjual</th>
      <th class="col-retur text-center">Retur</th>
      <th class="col-pend text-right">Pendapatan</th>
    </tr>
  </thead>
  <tbody>
  <?php 
  $no = 1;
  foreach($rows as $r){
      $p = (int)$r['terjual'] * (int)$r['harga']; ?>
  <tr>
    <td class="col-no text-center" data-label="No"><?=$no++?></td>
    <td class="col-tgl" data-label="🗓️ Tanggal"><span class="tgl-d"><?=date('d/m/Y',strtotime($r['tanggal']))?></span> <span class="tgl-h"><?=date('H:i',strtotime($r['tanggal']))?></span></td>
    <td class="col-mitra" data-label="🏪 Mitra"><b><?=e($r['mn'])?></b></td>
    <td class="col-kue" data-label="🧁 Kue"><b><?=e($r['pn'])?></b></td>
    <td class="col-titip text-center" data-label="📦 Dititipkan"><?=number_format((int)$r['jumlah'], 0, ',', '.')?></td>
    <td class="col-terjual text-center" data-label="🛍️ Terjual"><span style="color:#1f7a55;font-weight:700"><?=number_format((int)$r['terjual'], 0, ',', '.')?></span></td>
    <td class="col-retur text-center" data-label="↩️ Retur"><span style="color:#a12a3d;font-weight:700"><?=number_format((int)$r['retur'], 0, ',', '.')?></span></td>
    <td class="col-pend text-right" data-label="💰 Pendapatan"><b><?=rp($p)?></b></td>
  </tr>
  <?php }
  if(empty($rows)): ?>
  <tr><td colspan="8" class="empty">Tidak ada transaksi pada periode ini.</td></tr>
  <?php else: ?>
  <tr class="tot">
    <td colspan="4" class="td-total-label text-right" data-label="Rekapan"><b>TOTAL REKAPAN</b></td>
    <td class="col-titip text-center" data-label="Total Titip"><b><?=number_format($T['j'], 0, ',', '.')?></b></td>
    <td class="col-terjual text-center" data-label="Total Terjual"><b><?=number_format($T['t'], 0, ',', '.')?></b></td>
    <td class="col-retur text-center" data-label="Total Retur"><b><?=number_format($T['r'], 0, ',', '.')?></b></td>
    <td class="col-pend text-right" data-label="Total Pendapatan"><b><?=rp($T['p'])?></b></td>
  </tr>
  <?php endif; ?>
  </tbody>
</table>

<div class="print-footer" style="display:none">
  Dokumen dicetak otomatis melalui Aplikasi Kueku (Kue Bu Zulfa).
</div>
</section>
<?php foot();
