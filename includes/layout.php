<?php
function ico($n){$p=[
 'home'=>'<path d="M3 11l9-8 9 8v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
 'send'=>'<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/>',
 'check'=>'<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
 'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="M22 6l-10 7L2 6"/>',
 'building'=>'<rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M12 6h.01M16 6h.01M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01"/>',
 'users'=>'<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
 'brief'=>'<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>'];
 return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($p[$n]??'').'</svg>';}
$nav=['Main'=>['dashboard'=>['Dashboard','home'],'upload'=>['Send Report','send'],'tasks'=>['Tasks','check'],'log'=>['Email Log','mail']],
      'Masters'=>['branches'=>['Branches','building'],'employees'=>['Employees','users'],'contacts'=>['Parties and Contacts','brief']]];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=h($title)?> | <?=h(APP_NAME)?></title>
<link rel="stylesheet" href="assets/style.css"></head><body>
<aside class="side">
 <div class="brand"><div class="logo">T</div><div><b>Tidhan Software Solutions</b><span>Your Thing, We Develop</span></div></div>
 <nav>
 <?php foreach($nav as $sec=>$items){echo '<div class="sec">'.h($sec).'</div>';foreach($items as $k=>[$l,$i])echo '<a href="?p='.$k.'" class="'.($p===$k||($k==='upload'&&$p==='report')?'on':'').'">'.ico($i).'<span>'.h($l).'</span></a>';}?>
 </nav>
 <div class="foot">Developed by<br><b>Tidhan Software Developer</b></div>
</aside>
<div class="main">
 <header class="top"><h1><?=h($title)?></h1>
  <div class="chips"><span class="chip"><?=date('Y-m-d')?></span>
  <div class="me"><span class="av"><?=h(strtoupper(substr($_SESSION['u'],0,1)))?></span><div><b><?=h($_SESSION['u'])?></b><a href="?p=logout">Sign out</a></div></div></div>
 </header>
 <main class="wrap">
 <?php if(!empty($_SESSION['f'])){[$m,$e]=$_SESSION['f'];unset($_SESSION['f']);echo '<div class="msg'.($e?' err':'').'">'.h($m).'</div>';}?>
 <?=$content?>
 </main>
</div>
<script>function pv(b){var r=b.closest('tr').nextElementSibling;r.hidden=!r.hidden;b.textContent=r.hidden?'Preview':'Hide';}</script>
</body></html>
