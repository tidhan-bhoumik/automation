<?php
// Email subject and body text that change with the document type and the selected filter.
function filter_text($T,$C,$H){
 $p=[];$f=$T['f'];
 if(in_array('status',$f)&&empty($T['summary'])&&$C['s']!==''&&$C['show']!=='all')$p[]=['undelivered'=>'Undelivered / pending only','delivered'=>'Delivered only'][$C['show']]??('Status: '.substr($C['show'],7));
 if(in_array('amount',$f)&&$C['minamt']!=='')$p[]='Amount of at least '.$C['minamt'];
 if(in_array('date',$f)&&($C['dfrom']!==''||$C['dto']!==''))$p[]=($C['dfrom']!==''&&$C['dto']!=='')?'Date '.$C['dfrom'].' to '.$C['dto']:($C['dfrom']!==''?'Date from '.$C['dfrom']:'Date up to '.$C['dto']);
 if(in_array('dob',$f)&&$C['dobp']!=='all')$p[]='Birthdays '.['today'=>'today','week'=>'in the next 7 days','month'=>'this month','nextmonth'=>'next month'][$C['dobp']];
 foreach($C['fl'] as $l)$p[]=($H[$l['c']]??'').' '.(cond_ops()[$l['o']]??'').(in_array($l['o'],['empty','notempty'],true)?'':' "'.$l['v'].'"');
 return $p?implode('; ',$p):'All rows';
}
function auto_subject($type,$C){
 $T=doc_type($type);$s=$C['show'];$st=strpos($s,'status:')===0?substr($s,7):'';
 if($type==='bilty')return $s==='undelivered'?'Undelivered bilties':($s==='delivered'?'Delivered bilties':($st?'Bilties with status '.$st:'Bilty delivery status'));
 if($type==='delivery')return $s==='undelivered'?'Your pending deliveries':($s==='delivered'?'Your delivered consignments':($st?'Your consignments: '.$st:'Your delivery report'));
 if($type==='outstanding'&&$C['minamt']!=='')return 'Outstanding statement (above '.$C['minamt'].')';
 if(($type==='sales'||$type==='bill')&&($C['dfrom']!==''||$C['dto']!==''))return $T['subject'].' ('.trim($C['dfrom'].' to '.$C['dto'],' to').')';
 if($type==='dob')return $C['dobp']==='today'?'Happy Birthday!':'Birthday wishes';
 return $T['subject'];
}
// Message with placeholders {name} {total} {count} {deliv} {undel} {pct} {minamt} {filter}. $g = one group, or null for the general text.
function msg_tpl($type,$C,$g=null){
 $T=doc_type($type);$s=$C['show'];$st=strpos($s,'status:')===0?substr($s,7):'';
 if($type==='branchperf'){
  if(!$g)return 'Please find the delivery performance of your branch below.';
  $pct=$g['n']?$g['deliv']*100/$g['n']:0;
  if($pct>=100)return 'Excellent work. All your bilties are delivered ({pct}% delivery). Keep it up.';
  if($pct>=80)return 'Good performance with {pct}% delivery. Please clear the remaining {undel} undelivered bilties soon.';
  return 'Your delivery rate is {pct}%, which is below the expected level. Please clear the {undel} undelivered bilties on priority.';
 }
 if($type==='bilty'||$type==='delivery'){
  $cust=$type==='delivery';
  $d=$cust?'Good news. All the consignments listed below have been delivered. Thank you for your business.':'Good work. All the bilties listed below are delivered. You are doing well, please keep it up.';
  $u=$cust?'The consignments listed below are not delivered yet. We are following up and will update you as soon as possible.':'The bilties listed below are still undelivered. Please check them and update the delivery status at the earliest.';
  $w=$cust?'consignments':'bilties';
  if($s==='delivered')return $d;
  if($s==='undelivered')return $u;
  if($st)return 'Please find the '.$w.' with status "'.$st.'" below.';
  if(!$g)return 'Please find the delivery status of your '.$w.' below. '.($cust?'':'Kindly follow up on any that are undelivered.');
  if($g['undel']==0)return $d;
  if($g['deliv']==0)return $cust?$u:'None of the bilties below are delivered yet. Please follow up on all of them on priority.';
  return $cust?'{deliv} of your {count} consignments are delivered. The remaining {undel} are in progress and we will update you shortly.':'{deliv} of your {count} bilties are delivered and {undel} are still undelivered. Please follow up on the undelivered ones at the earliest.';
 }
 if($type==='outstanding')return ($C['minamt']!==''?'These are the bills of '.$C['minamt'].' or more. ':'').'Please find your outstanding details below. Your total outstanding amount is {total}. Kindly arrange the payment at the earliest. If already paid, please ignore this message.';
 if($type==='bill')return 'Please find your bill details below. Total amount: {total}.';
 if($type==='sales')return 'Please find the sales details below. Total amount: {total}.';
 if($type==='cost')return 'Please find the final cost analysis report below. Total amount: {total}.';
 if($type==='other'&&in_array('status',$T['f'])&&$C['s']!==''){
  if($s==='delivered')return 'All of the rows below are delivered. Thank you.';
  if($s==='undelivered')return 'The rows below are still pending. Please check and update them at the earliest.';
 }
 return $T['msg'];
}
function comb_tpl($type,$C){$T=doc_type($type);
 if(!empty($T['wish']))return 'Please find the birthday list below. Filter: {filter}. Employees listed: {count}.';
 return msg_tpl($type,$C,null);}
function fill_msg($tpl,$g,$C,$H,$T,$name){
 $v=['{name}'=>$name,'{total}'=>money($g['total']??0),'{count}'=>$g['n_rows']??count($g['rows']??[]),'{deliv}'=>$g['deliv']??0,'{undel}'=>$g['undel']??0,
  '{pct}'=>($g['n']??0)?round($g['deliv']*100/$g['n'],1):0,'{minamt}'=>$C['minamt'],'{filter}'=>filter_text($T,$C,$H)];
 return str_replace(array_keys($v),array_values($v),$tpl);
}
// Builds [subject, html] for one group, exactly as it will be emailed.
function email_group($type,$R,$C,$H,$g,$tpl,$subj){
 $T=doc_type($type);$name=$g['person']?:$g['name'];
 $msg=fill_msg($tpl,$g,$C,$H,$T,$name);
 $html='<p>Dear '.h($name).',</p><p>'.nl2br(h($msg)).'</p>';
 if(empty($T['wish'])){
  $html.='<p style="color:#5d6b7a;font-size:13px">Showing: '.h(filter_text($T,$C,$H)).' | Rows: '.count($g['rows']).($R['amt']!==false&&$g['total']?' | Total: '.h(money($g['total'])):'').'</p>'.tbl_html($R['cols'],$g['rows'],300,tot_row($R,$g));
 }
 return [empty($T['wish'])&&!$R['single']?$subj.' - '.$g['name']:$subj,$html];
}
function email_combined($type,$R,$C,$H,$groups,$tpl,$subj){
 $T=doc_type($type);$tot=0;$cnt=0;foreach($groups as $g){$tot+=$g['total'];$cnt+=count($g['rows']);}
 $msg=fill_msg($tpl,['total'=>$tot,'n_rows'=>$cnt,'rows'=>[]],$C,$H,$T,'Team');
 $html='<p>Dear Team,</p><p>'.nl2br(h($msg)).'</p><p style="color:#5d6b7a;font-size:13px">Showing: '.h(filter_text($T,$C,$H)).' | Rows: '.$cnt.'</p>';
 if(!empty($T['summary'])){$rr=[];foreach($groups as $g)$rr=array_merge($rr,$g['rows']);$html.=tbl_html($R['cols'],$rr);}
 else foreach($groups as $g)$html.=($R['single']?'':'<h3 style="margin:18px 0 6px">'.h($g['name']).' ('.count($g['rows']).')</h3>').tbl_html($R['cols'],$g['rows'],300,tot_row($R,$g));
 return [count($groups)>1?$subj.' ('.count($groups).' '.strtolower($T['who']?:'report').'s)':$subj,$html];
}
