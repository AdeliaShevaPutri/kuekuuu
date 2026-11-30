<?php require 'config.php'; auth(); chk();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $a=$_POST['a']??''; $id=(int)($_POST['id']??0);
 if($a==='del'){
  q("DELETE FROM produk WHERE id=?",[$id]);
  $_SESSION['ok']='Produk beserta data transaksinya berhasil dihapus.';
 }else{
  $d=[trim($_POST['nama']??''),max(0,(int)($_POST['harga']??0)),max(0,(int)($_POST['produksi']??0))];
  if($d[0]!==''){
   if($id)q("UPDATE produk SET nama=?,harga=?,produksi=? WHERE id=?",[...$d,$id]);
   else q("INSERT INTO produk(nama,harga,produksi) VALUES(?,?,?)",$d);
   $_SESSION['ok']=$id?'Data produk kue berhasil diperbarui.':'Produk kue baru berhasil ditambahkan.';
  }
 }
 header('Location: produk.php');exit;
}
$ed=isset($_GET['edit'])?q("SELECT * FROM produk WHERE id=?",[(int)$_GET['edit']])->fetch():null;
$prods=q("SELECT * FROM produk ORDER BY nama")->fetchAll();

head('Produk','produk');
foreach(['err','ok'] as $k){
 if(!empty($_SESSION[$k])){echo '<p class="'.$k.'">'.e($_SESSION[$k]).'</p>';unset($_SESSION[$k]);}
}
?>
<form method="post" class="card row"><?=tok()?><input type="hidden" name="id" value="<?=$ed['id']??''?>">
<label>Nama kue<input name="nama" required value="<?=e($ed['nama']??'')?>"></label>
<label>Harga (Rp)<input type="number" name="harga" min="0" required value="<?=e($ed['harga']??'')?>"></label>
<label>Jumlah produksi<input type="number" name="produksi" min="0" required value="<?=e($ed['produksi']??'')?>"></label>
<div class="form-actions">
  <button><?=$ed?'Simpan perubahan':'Tambah produk'?></button>
  <?php if($ed): ?><a class="btn ghost" href="produk.php">Batal</a><?php endif; ?>
</div>
</form>

<section class="card">
<h2>Daftar Produk Kue</h2>
<table class="tbl-resp tbl-produk">
  <thead><tr>
    <th class="col-nama">Nama Kue</th>
    <th class="col-harga">Harga Satuan</th>
    <th class="col-prod text-center">Kapasitas Produksi</th>
    <th class="col-aksi text-center">Aksi</th>
  </tr></thead>
  <tbody>
  <?php foreach($prods as $p){ ?>
  <tr>
    <td class="td-head col-nama"><b><?=e($p['nama'])?></b></td>
    <td class="col-harga" data-label="💰 Harga"><b><?=rp($p['harga'])?></b></td>
    <td class="col-prod text-center" data-label="🧁 Produksi"><span><?=$p['produksi']?> biji</span></td>
    <td class="col-aksi td-actions text-center">
      <div class="act-btns">
        <a class="btn mini ghost" href="?edit=<?=$p['id']?>">✏️ Ubah</a>
        <form method="post"><?=tok()?><input type="hidden" name="a" value="del"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="btn mini btn-del-danger" data-confirm="Hapus produk ini beserta seluruh data transaksinya?">🗑️ Hapus</button></form>
      </div>
    </td>
  </tr>
  <?php }
  if(!$prods)echo '<tr><td colspan=4 class="empty">Belum ada produk kue. Tambahkan kue di atas.</td></tr>';
  ?>
  </tbody>
</table>
</section>
<?php foot();
