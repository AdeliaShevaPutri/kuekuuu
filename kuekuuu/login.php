<?php require 'config.php'; $err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $u=q("SELECT * FROM users WHERE username=?",[trim($_POST['username']??'')])->fetch();
 if($u&&password_verify($_POST['password']??'',$u['password'])){session_regenerate_id(true);$_SESSION['u']=$u['username'];header('Location: index.php');exit;}
 $err='Username atau password salah.';}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk · KUEKU</title><?=fonts()?></head>
<body class="login"><div id="fl" aria-hidden="true"></div>
<form method="post" class="box"><div class="brand"><span class="mascot big">🧁</span>Kueku<small>Catatan titip-jual kue Bu Zulfa</small></div>
<?php if($err)echo '<p class="err">'.e($err).'</p>'; ?>
<label>Username<input name="username" required autofocus></label><label>Password<input type="password" name="password" required></label>
<button>Masuk yuk 🍰</button></form><script src="assets/app.js"></script></body></html>
