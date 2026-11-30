<?php
// Report engine: applies the filters, groups the rows, finds emails, adds totals.
function norm_status($s){$s=strtolower(trim($s));
 if($s==='')return 'undelivered';
 if(preg_match('/(^|\b)(un|not|non|pending|rto|return|hold|failed)/',$s))return 'undelivered';
 if(preg_match('/^(d|y|yes|1|done)$/',$s)||strpos($s,'deliver')!==false)return 'delivered';
 return 'undelivered';}
function norm_date($v){$v=trim((string)$v);if($v==='')return '';
 if(is_numeric($v)&&$v>20000&&$v<80000)return date('Y-m-d',(int)(($v-25569)*86400));
 $t=strtotime(str_replace('/','-',$v));return $t?date('Y-m-d',$t):'';}
function num($v){return (float)preg_replace('/[^0-9.\-]/','',(string)$v);}
function money($n){return number_format($n,2);}
function dob_match($d,$p){if($d==='')return false;$t=strtotime($d);$md=date('m-d',$t);
 if($p==='today')return $md===date('m-d');
 if($p==='week'){for($i=0;$i<7;$i++)if($md===date('m-d',strtotime("+$i day")))return true;return false;}
 if($p==='month')return date('m',$t)===date('m');
 if($p==='nextmonth')return date('m',$t)===date('m',strtotime('first day of next month'));
 return true;}
// Known emails: saved by the user (wins), then Branch Master, then Employee Master.
function dir_map(){$m=[];
 foreach(rows("SELECT name,email FROM contacts WHERE email<>''") as $c)$m[strtolower(trim($c['name']))]=['email'=>$c['email'],'person'=>$c['name'],'src'=>'Saved'];
 foreach(rows("SELECT name,code,owner_name,owner_email FROM branches WHERE owner_email<>''") as $b)foreach([$b['name'],$b['code']] as $n){$k=strtolower(trim((string)$n));if($k!==''&&!isset($m[$k]))$m[$k]=['email'=>$b['owner_email'],'person'=>$b['owner_name'],'src'=>'Branch Master'];}
 foreach(rows("SELECT name,email FROM employees WHERE email<>''") as $e){$k=strtolower(trim($e['name']));if(!isset($m[$k]))$m[$k]=['email'=>$e['email'],'person'=>$e['name'],'src'=>'Employee Master'];}
 return $m;}
function build_report($rows,$H,$C,$t){
 $T=doc_type($t);$f=$T['f'];$sum=!empty($T['summary']);
 $R=['label'=>$T['name'],'cols'=>[],'groups'=>[],'err'=>'','single'=>$C['g']==='','amt'=>false];
 if($sum&&$C['s']===''){$R['err']='This report needs a status column. Choose it under "Status column" and press Apply.';return $R;}
 $g_=$C['g'];$e_=$C['e'];$s_=$C['s'];$a_=$C['a'];$dir=dir_map();
 $show=[];foreach($H as $i=>$x)if($i!==$e_)$show[]=$i;
 $amt=(in_array('amount',$f)&&$a_!=='')?array_search($a_,$show,true):false;$R['amt']=$amt;
 $G=[];
 foreach($rows as $r){
  $nm=$g_!==''?trim($r[$g_]??''):'All rows';$k=strtolower($nm);
  if(!isset($G[$k]))$G[$k]=['name'=>$nm!==''?$nm:'(blank)','rows'=>[],'email'=>'','person'=>'','src'=>'','total'=>0,'deliv'=>0,'undel'=>0,'n'=>0,'id'=>''];
  $g=&$G[$k];$g['n']++;
  if($s_!==''){if(norm_status($r[$s_]??'')==='delivered')$g['deliv']++;else $g['undel']++;}
  if($e_!==''&&!$g['email']&&filter_var(trim($r[$e_]??''),FILTER_VALIDATE_EMAIL)){$g['email']=trim($r[$e_]);$g['src']='Sheet';}
  $keep=true;
  if(in_array('status',$f)&&$s_!==''&&$C['show']!=='all'){$ns=norm_status($r[$s_]??'');$sv=$C['show'];
   $keep=$sv==='undelivered'?$ns==='undelivered':($sv==='delivered'?$ns==='delivered':strtolower(trim($r[$s_]??''))===substr($sv,7));}
  if($keep&&in_array('amount',$f)&&$a_!==''&&$C['minamt']!=='')$keep=num($r[$a_]??'')>=(float)$C['minamt'];
  if($keep&&in_array('date',$f)&&$C['d']!==''&&($C['dfrom']!==''||$C['dto']!=='')){$d=norm_date($r[$C['d']]??'');$keep=$d!==''&&($C['dfrom']===''||$d>=$C['dfrom'])&&($C['dto']===''||$d<=$C['dto']);}
  if($keep&&in_array('dob',$f)&&$C['b']!==''&&$C['dobp']!=='all')$keep=dob_match(norm_date($r[$C['b']]??''),$C['dobp']);
  if($keep&&$C['fc']!==''&&$C['fv']!=='')$keep=stripos($r[$C['fc']]??'',$C['fv'])!==false;
  if($keep){$g['rows'][]=array_map(fn($i)=>$r[$i]??'',$show);if($amt!==false)$g['total']+=num($r[$a_]??'');}
  unset($g);
 }
 ksort($G);
 foreach($G as $k=>&$g){$d=$dir[$k]??null;
  if($d&&$d['src']==='Saved'){$g['email']=$d['email'];$g['src']='Saved';}
  elseif(!$g['email']&&$d){$g['email']=$d['email'];$g['src']=$d['src'];}
  $g['person']=$d['person']??'';$g['id']=substr(md5($k),0,12);
 }unset($g);
 if($sum){$R['cols']=[$T['who'],'Total','Delivered','Undelivered','Delivery %'];
  foreach($G as $k=>&$g)$g['rows']=[[$g['name'],$g['n'],$g['deliv'],$g['undel'],$g['n']?round($g['deliv']*100/$g['n'],1).'%':'0%']];unset($g);
 }else $R['cols']=array_map(fn($i)=>$H[$i],$show);
 foreach($G as $k=>$g)if($g['rows'])$R['groups'][$k]=$g;
 if(!$R['groups'])$R['err']='No rows match these filters. Change the filters above and press Apply.';
 return $R;
}
function tot_row($R,$g){if($R['amt']===false||!$g['total'])return null;$r=array_fill(0,count($R['cols']),'');if($R['amt']>0)$r[0]='Total';$r[$R['amt']]=money($g['total']);return $r;}
function tbl_html($cols,$rows,$limit=300,$tot=null){
 $t='<table cellpadding="6" border="1" style="border-collapse:collapse;border-color:#d9dee4;font-size:13px"><tr style="background:#eef1f4">';
 foreach($cols as $c)$t.='<th align="left">'.h($c).'</th>';$t.='</tr>';
 foreach(array_slice($rows,0,$limit) as $r){$t.='<tr>';foreach($r as $v)$t.='<td>'.h($v).'</td>';$t.='</tr>';}
 if($tot){$t.='<tr style="background:#f6f8fa;font-weight:bold">';foreach($tot as $v)$t.='<td>'.h($v).'</td>';$t.='</tr>';}
 $t.='</table>';if(count($rows)>$limit)$t.='<p>Showing first '.$limit.' of '.count($rows).' rows.</p>';return $t;
}
function opts($H,$sel,$blank='Not in sheet'){$o='<option value="">'.h($blank).'</option>';foreach($H as $i=>$t)$o.='<option value="'.$i.'"'.($sel!==''&&(int)$sel===$i?' selected':'').'>'.h($t).'</option>';return $o;}
