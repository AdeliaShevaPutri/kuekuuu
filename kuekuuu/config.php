<?php
session_start();
date_default_timezone_set('Asia/Jakarta');
$pdo=new PDO('mysql:host=localhost;dbname=kueku;charset=utf8mb4','root','',[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
try{$pdo->exec("SET time_zone = '+07:00'");}catch(Throwable $x){}
// Akun awal: admin / admin123 (ganti setelah login pertama)
if(!$pdo->query("SELECT 1 FROM users LIMIT 1")->fetch())
  $pdo->prepare("INSERT INTO users(username,password) VALUES('admin',?)")->execute([password_hash('admin123',PASSWORD_DEFAULT)]);
try{$pdo->query("SELECT aktif FROM mitra LIMIT 1");}catch(Throwable $x){$pdo->exec("ALTER TABLE mitra ADD COLUMN aktif TINYINT(1) NOT NULL DEFAULT 1");}
try{
  $col=$pdo->query("SHOW COLUMNS FROM titip LIKE 'tanggal'")->fetch();
  if($col&&stripos($col['Type'],'datetime')===false){
    $pdo->exec("ALTER TABLE titip MODIFY tanggal DATETIME NOT NULL");
  }
  $wJam=date('H:i:s');
  $pdo->exec("UPDATE titip SET tanggal=CONCAT(DATE(tanggal),' $wJam') WHERE TIME(tanggal)='00:00:00'");
}catch(Throwable $x){}
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function rp($n){return 'Rp '.number_format((int)$n,0,',','.');}
function q($sql,$p=[]){global $pdo;$s=$pdo->prepare($sql);$s->execute($p);return $s;}
function auth(){if(empty($_SESSION['u'])){header('Location: login.php');exit;}}
function tok(){$_SESSION['t']=$_SESSION['t']??bin2hex(random_bytes(16));return '<input type="hidden" name="t" value="'.$_SESSION['t'].'">';}
function chk(){if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['t']??'',$_POST['t']??''))die('Sesi tidak valid.');}
function bln($m){return ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'][$m-1];}
function tglid($t){return date('j',$t).' '.substr(bln((int)date('n',$t)),0,3).' '.date('Y',$t);}
// Rentang waktu laporan/dashboard: [awal, akhir, label, tanggal acuan]; 'semua' = tanpa batas
function periode($per,$d){$ts=strtotime((string)$d)?:time();
 switch($per){
  case 'harian':$a=$b=date('Y-m-d',$ts);$lb=date('j',$ts).' '.bln((int)date('n',$ts)).' '.date('Y',$ts);break;
  case 'mingguan':$a=date('Y-m-d',strtotime('monday this week',$ts));$b=date('Y-m-d',strtotime($a.' +6 days'));$lb=tglid(strtotime($a)).' – '.tglid(strtotime($b));break;
  case 'bulanan':$a=date('Y-m-01',$ts);$b=date('Y-m-t',$ts);$lb=bln((int)date('n',$ts)).' '.date('Y',$ts);break;
  case 'tahunan':$a=date('Y-01-01',$ts);$b=date('Y-12-31',$ts);$lb='Tahun '.date('Y',$ts);break;
  default:return [null,null,'Semua waktu',date('Y-m-d',$ts)];}
 return [$a.' 00:00:00',$b.' 23:59:59',$lb,date('Y-m-d',$ts)];}
function ver($f){return @filemtime(__DIR__.'/assets/'.$f)?:1;}
function fonts(){return '<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@400;600&family=Nunito:wght@400;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/style.css?v='.ver('style.css').'">';}
function head($title,$act=''){auth();
 $m=['index'=>'🏠 Dashboard','produk'=>'🍰 Produk','mitra'=>'🏪 Mitra','titip'=>'📦 Titip Jual','laporan'=>'📒 Laporan'];
 echo '<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.e($title).' · KUEKU</title>'.fonts().'</head><body><div id="fl" aria-hidden="true"></div><aside><div class="brand-bar"><div class="brand"><span class="mascot">🧁</span>Kueku<small>Kue Bu Zulfa</small></div><button type="button" class="nav-toggle" id="navToggle" aria-label="Menu navigasi">☰</button></div><div class="nav-collapse" id="navCollapse"><nav>';
 foreach($m as $k=>$v)echo '<a href="'.$k.'.php" class="'.($k==$act?'on':'').'">'.$v.'</a>';
 echo '</nav><a class="out" href="logout.php">👋 Keluar</a></div></aside><main><h1>'.e($title).'</h1>';}
function foot(){echo '</main><script src="assets/app.js?v='.ver('app.js').'"></script></body></html>';}