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
function build_report($rows,$H,$C,$t){
 $T=doc_type($t);$f=$T['f'];$sum=!empty($T['summary']);
 $R=['label'=>$T['name'],'cols'=>[],'groups'=>[],'err'=>'','single'=>$C['g']==='','amt'=>false];
 if($sum&&$C['s']===''){$R['err']='This report needs a status column. Choose it under "Status column" and press Apply.';return $R;}
 $g_=$C['g'];$e_=$C['e'];$s_=$C['s'];$a_=$C['a'];$c_=$C['c'];$n_=$C['n'];
 $show=[];foreach($H as $i=>$x)if($i!==$e_)$show[]=$i;
 $amt=(in_array('amount',$f)&&$a_!=='')?array_search($a_,$show,true):false;$R['amt']=$amt;
 $G=[];
 foreach($rows as $r){
  $nm=$g_!==''?trim($r[$g_]??''):'All rows';$k=strtolower($nm);
  if(!isset($G[$k]))$G[$k]=['name'=>$nm!==''?$nm:'(blank)','rows'=>[],'email'=>'','person'=>'','src'=>'','total'=>0,'deliv'=>0,'undel'=>0,'n'=>0,'id'=>'','ids'=>['name'=>'','code'=>'','person'=>'']];
  $g=&$G[$k];$g['n']++;
  if($g['ids']['code']===''&&$c_!=='')$g['ids']['code']=trim($r[$c_]??'');
  if($g['ids']['person']===''&&$n_!=='')$g['ids']['person']=trim($r[$n_]??'');
  if($s_!==''){if(norm_status($r[$s_]??'')==='delivered')$g['deliv']++;else $g['undel']++;}
  if($e_!==''&&!$g['email']&&($el=email_list($r[$e_]??''))){$g['email']=implode(', ',$el);$g['src']='Sheet';}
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
 $useDir=in_array($T['who'],['Branch','Employee','Group by column'],true)&&!$R['single'];
 $gh=$g_!==''?strtolower($H[$g_]??''):'';$gPerson=$gh!==''&&((preg_match('/incharge|in-charge|manager|owner|responsible|person|head|employee|staff/',$gh)&&!preg_match('/office|destination|station|city|location/',$gh))||(preg_match('/\bname\b/',$gh)&&!preg_match('/branch|party|customer|client|destination|station|city|location/',$gh)));
 foreach($G as $k=>&$g){$g['id']=substr(md5($k),0,12);$nm=$g['name']==='(blank)'||$R['single']?'':$g['name'];
  $d=$nm!==''||$g['ids']['code']!==''?saved_find($nm,$g['ids']['code']):null;
  if($d&&$d['how']!=='similar name'){$g['email']=$d['email'];$g['src']='Saved ('.$d['how'].')';$g['person']=$d['name'];}
  elseif($g['email']){$g['person']=$g['ids']['person'];}
  elseif($d){$g['email']=$d['email'];$g['src']='Saved ('.$d['how'].')';$g['person']=$d['name'];}
  elseif(!$R['single']){$ids=$g['ids'];$ids['name']=$nm;if($ids['person']===''&&($T['who']==='Employee'||$gPerson))$ids['person']=$nm;
   $x=resolve_contact($ids,!$useDir);if($x){$g['email']=$x['email'];$g['person']=$x['person'];$g['src']=$x['src'];}else $g['person']=$g['ids']['person'];}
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
