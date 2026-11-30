<?php
$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 $em=trim($_POST['email']??'');$pw=(string)($_POST['pass']??'');
 // The admin login in config.php always works, even if it was changed after the first run.
 if(strcasecmp($em,ADMIN_EMAIL)===0&&hash_equals((string)ADMIN_PASS,$pw)){
  $f=one("SELECT id FROM users ORDER BY id LIMIT 1");
  if($f)ex("UPDATE users SET name=?,email=?,pass=? WHERE id=?",[ADMIN_NAME,ADMIN_EMAIL,password_hash($pw,PASSWORD_DEFAULT),$f['id']]);
  else ex("INSERT INTO users(name,email,pass) VALUES(?,?,?)",[ADMIN_NAME,ADMIN_EMAIL,password_hash($pw,PASSWORD_DEFAULT)]);
 }
 $u=one("SELECT * FROM users WHERE email=?",[$em]);
 if($u&&password_verify($pw,$u['pass'])){session_regenerate_id(true);$_SESSION['u']=$u['name'];$_SESSION['uid']=$u['id'];go('dashboard');}
 $err='Wrong email or password. Use ADMIN_EMAIL and ADMIN_PASS from config.php (not your Gmail login).';}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sign in | <?=h(APP_NAME)?></title><link rel="stylesheet" href="assets/style.css"></head>
<body class="loginpg"><form method="post" class="lg"><?=csrf()?>
 <div class="logo">T</div><h1><?=h(APP_NAME)?></h1><p class="mu">Tidhan Software Solutions</p>
 <?php if($err)echo '<div class="msg err">'.h($err).'</div>';?>
 <label>Email<input name="email" type="email" required autofocus></label>
 <label>Password<input name="pass" type="password" required></label>
 <button class="btn wide">Sign in</button>
</form></body></html>
