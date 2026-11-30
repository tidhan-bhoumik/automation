<?php
// Database connection and query helpers.
mysqli_report(MYSQLI_REPORT_OFF);
date_default_timezone_set(TIMEZONE);
$db=new mysqli(DB_HOST,DB_USER,DB_PASS,DB_NAME);
if($db->connect_error)die('Database connection failed. Check the settings in config.php');
$db->set_charset('utf8mb4');$db->query("SET time_zone='".date('P')."'");

function h($s){return htmlspecialchars((string)$s,ENT_QUOTES,'UTF-8');}
function ex($sql,$a=[]){global $db;$st=$db->prepare($sql);if(!$st)die('SQL error: '.h($db->error));
 if($a)$st->bind_param(str_repeat('s',count($a)),...$a);$st->execute();return $st->insert_id;}
function rows($sql,$a=[]){global $db;$st=$db->prepare($sql);if(!$st)die('SQL error: '.h($db->error));
 if($a)$st->bind_param(str_repeat('s',count($a)),...$a);$st->execute();$r=$st->get_result();return $r?$r->fetch_all(MYSQLI_ASSOC):[];}
function one($sql,$a=[]){$r=rows($sql,$a);return $r[0]??null;}
function ph($n){return implode(',',array_fill(0,$n,'?'));}
