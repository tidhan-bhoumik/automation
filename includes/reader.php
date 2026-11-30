<?php
/* ---------- File reading: xlsx, xls, csv, html-table "xls" ---------- */
foreach(['SimpleXLSX','SimpleXLS'] as $lib)if(is_file(dirname(__DIR__)."/lib/$lib.php"))require_once dirname(__DIR__)."/lib/$lib.php";
function read_xlsx($f){
 $z=new ZipArchive;if($z->open($f)!==true)return [];
 $ss=[];if(($x=$z->getFromName('xl/sharedStrings.xml'))!==false){$o=simplexml_load_string($x);
  foreach($o->si as $si){if(isset($si->t))$ss[]=(string)$si->t;else{$t='';foreach($si->r as $r)$t.=(string)$r->t;$ss[]=$t;}}}
 $sx=$z->getFromName('xl/worksheets/sheet1.xml');if($sx===false)return [];
 $o=simplexml_load_string($sx);$out=[];
 foreach($o->sheetData->row as $r){$row=[];
  foreach($r->c as $c){preg_match('/^[A-Z]+/',(string)$c['r'],$m);$col=0;foreach(str_split($m[0]) as $ch)$col=$col*26+ord($ch)-64;$col--;
   $t=(string)$c['t'];$v=(string)$c->v;if($t=='s')$v=$ss[(int)$v]??'';elseif($t=='inlineStr')$v=(string)$c->is->t;$row[$col]=trim($v);}
  if($row){$full=[];for($i=0;$i<=max(array_keys($row));$i++)$full[]=$row[$i]??'';$out[]=$full;}}
 return $out;
}
function read_csv($f){
 $fh=fopen($f,'r');$first=fgets($fh);rewind($fh);
 $cnt=[','=>substr_count($first,','),';'=>substr_count($first,';'),"\t"=>substr_count($first,"\t"),'|'=>substr_count($first,'|')];arsort($cnt);$d=key($cnt);
 $out=[];while(($r=fgetcsv($fh,0,$d))!==false){if(isset($r[0]))$r[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$r[0]);$out[]=$r;}
 fclose($fh);return $out;
}
function html_sheets($t){
 $d=new DOMDocument;@$d->loadHTML('<?xml encoding="UTF-8">'.$t);$out=[];$i=1;
 foreach($d->getElementsByTagName('table') as $tb){$rows=[];
  foreach($tb->getElementsByTagName('tr') as $tr){$r=[];foreach($tr->childNodes as $c)if(in_array(strtolower($c->nodeName),['td','th']))$r[]=trim($c->textContent);if($r)$rows[]=$r;}
  if($rows)$out[]=['name'=>'Table '.$i++,'rows'=>$rows];}
 return $out;
}
function load_sheets($tmp){try{return load_sheets_x($tmp);}catch(Throwable $e){return [];}}
function load_sheets_x($tmp){
 $m=(string)file_get_contents($tmp,false,null,0,8);$raw=[];
 if(substr($m,0,2)==='PK'){
  if(class_exists('Shuchkin\SimpleXLSX')&&($x=\Shuchkin\SimpleXLSX::parse($tmp))){foreach($x->sheetNames() as $i=>$n)$raw[]=['name'=>$n,'rows'=>$x->rows($i)];}
  else $raw[]=['name'=>'Sheet1','rows'=>read_xlsx($tmp)];
 }elseif(substr($m,0,4)==="\xD0\xCF\x11\xE0"){
  if(class_exists('Shuchkin\SimpleXLS')&&($x=\Shuchkin\SimpleXLS::parse($tmp))){foreach($x->sheetNames() as $i=>$n)$raw[]=['name'=>$n,'rows'=>$x->rows($i)];}
 }else{
  $t=(string)file_get_contents($tmp);
  if(preg_match('/<table/i',$t))$raw=html_sheets($t);else $raw[]=['name'=>'Sheet1','rows'=>read_csv($tmp)];
 }
 $out=[];
 foreach($raw as $s){$rows=[];
  foreach($s['rows'] as $r){$r=array_map(function($v){$v=trim((string)$v);if($v!==''&&function_exists('mb_check_encoding')&&!mb_check_encoding($v,'UTF-8'))$v=mb_convert_encoding($v,'UTF-8','Windows-1252');return $v;},$r);
   if(array_filter($r,fn($x)=>$x!==''))$rows[]=$r;}
  if(count($rows)>=2)$out[]=['name'=>$s['name'],'rows'=>$rows];}
 return $out;
}
function save_upload($tmp,$name,$type='other'){
 global $db;$sheets=load_sheets($tmp);
 if(!$sheets)return [false,'Could not read any data from this file. Supported: .xlsx, .xls, .csv, .txt, and HTML-table .xls exports. For old .xls files the PHP mbstring extension must be enabled (hPanel > PHP Configuration > Extensions).'];
 $meta=[];$all=[];$cap=MAX_ROWS;
 foreach($sheets as $si=>$s){
  $hi=0;foreach($s['rows'] as $i=>$r){if(count(array_filter($r,fn($x)=>$x!==''))>=2){$hi=$i;break;}}
  $H=[];foreach($s['rows'][$hi] as $i=>$t)$H[]=$t!==''?$t:'Column '.($i+1);
  $n=0;foreach(array_slice($s['rows'],$hi+1) as $r){if(count($all)>=$cap)break;$r=array_slice(array_pad($r,count($H),''),0,count($H));$all[]=[$si,json_encode($r,JSON_UNESCAPED_UNICODE)];$n++;}
  $meta[$si]=['name'=>$s['name'],'headers'=>$H,'count'=>$n];
 }
 $uid=ex("INSERT INTO uploads(filename,doc_type,meta) VALUES(?,?,?)",[$name,$type,json_encode($meta,JSON_UNESCAPED_UNICODE)]);
 $st=$db->prepare("INSERT INTO upload_rows(upload_id,sheet,data) VALUES(?,?,?)");
 foreach($all as [$si,$j]){$st->bind_param('sss',$uid,$si,$j);$st->execute();}
 return [true,$uid];
}
