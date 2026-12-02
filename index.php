<?php
// Setup check: shows a readable message if the folder was not extracted completely.
$need=['config.php','includes/bootstrap.php','includes/db.php','includes/schema.php','includes/mailer.php','includes/reader.php','includes/doctypes.php','includes/directory.php','includes/reports.php','includes/messages.php','includes/tasks.php','includes/web.php','includes/layout.php','pages/login.php','pages/dashboard.php','pages/upload.php','pages/report.php','pages/masters.php','pages/tasks.php','pages/log.php','assets/style.css','lib/SimpleXLSX.php','lib/SimpleXLS.php'];
$miss=array_values(array_filter($need,function($f){return !is_file(__DIR__.'/'.$f);}));
if($miss){
 http_response_code(500);
 echo '<!doctype html><meta charset="utf-8"><title>Setup problem</title><body style="font:15px Segoe UI,Arial,sans-serif;max-width:720px;margin:40px auto;padding:0 16px;color:#1c2433">';
 echo '<h2>Setup problem: some files are missing</h2><p>This page is running from:<br><code>'.htmlspecialchars(__DIR__).'</code></p>';
 if(is_file(__DIR__.'/taskautomate/index.php'))echo '<p><b>Found a "taskautomate" folder inside this folder.</b> Either open <code>.../taskautomate/</code> in the browser, or move everything from that inner folder up into the folder above.</p>';
 if(!is_file(__DIR__.'/config.php')&&is_file(__DIR__.'/config.sample.php'))echo '<p><b>config.php is missing.</b> Copy <code>config.sample.php</code> to <code>config.php</code> and fill in your details.</p>';
 echo '<p>These files were not found next to index.php:</p><ul>';foreach($miss as $m)echo '<li><code>'.htmlspecialchars($m).'</code></li>';
 echo '</ul><p>Fix: delete this folder\'s contents, then right-click the zip and choose <b>Extract All</b>, and copy the complete folder (index.php, config.php, cron.php, and the includes, pages, assets, lib folders) here. Do not copy single files out of the zip.</p></body>';
 exit;
}
require __DIR__.'/includes/bootstrap.php';
session_start();
require __DIR__.'/includes/web.php';

$p=$_GET['p']??'dashboard';
if($_SERVER['REQUEST_METHOD']==='POST'&&!hash_equals($_SESSION['c']??'x',$_POST['c']??'')){http_response_code(400);die('Invalid request. Go back and reload the page.');}
if($p==='logout'){session_destroy();header('Location: ?p=login');exit;}
if($p==='login'){include __DIR__.'/pages/login.php';exit;}
if(empty($_SESSION['u']))go('login');

$branches=rows("SELECT * FROM branches ORDER BY name");
$emps=rows("SELECT * FROM employees ORDER BY name");
$routes=['dashboard'=>'dashboard','upload'=>'upload','report'=>'report','tasks'=>'tasks','log'=>'log','branches'=>'masters','employees'=>'masters','contacts'=>'masters'];
$title='';
ob_start();
if(isset($routes[$p]))include __DIR__.'/pages/'.$routes[$p].'.php';
else{http_response_code(404);$title='Not found';echo '<div class="box">Page not found.</div>';}
$content=ob_get_clean();
include __DIR__.'/includes/layout.php';
