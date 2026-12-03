<?php
$title='Send Report';
$uid=(int)($_GET['u']??0);$up=one("SELECT * FROM uploads WHERE id=?",[$uid]);
if(!$up){flash('File not found.',true);go('upload');}
$types=doc_types();$type=$_GET['type']??$up['doc_type'];if(!isset($types[$type]))$type='other';
if($type!==$up['doc_type'])ex("UPDATE uploads SET doc_type=? WHERE id=?",[$type,$uid]);
$T=$types[$type];$meta=json_decode($up['meta'],true);
$sh=isset($_GET['sheet'],$meta[(int)$_GET['sheet']])?(int)$_GET['sheet']:0;
$H=$meta[$sh]['headers'];
$data=array_map(fn($r)=>json_decode($r['data'],true),rows("SELECT data FROM upload_rows WHERE upload_id=? AND sheet=? ORDER BY id",[$uid,$sh]));
$C=cfg_get($H,$type,$_GET);$f=$T['f'];
$R=build_report($data,$H,$C,$type);

if($_SERVER['REQUEST_METHOD']==='POST'){
 $q=preg_replace('/^p=/','',$_SERVER['QUERY_STRING']).'#send';
 if($R['err']){flash($R['err'],true);go($q);}
 $em=(array)($_POST['em']??[]);$bad=[];$saved=0;
 foreach($R['groups'] as $k=>$g){$v=trim($em[$g['id']]??'');if($v===''||$R['single'])continue;
  if(!emails_ok($v)){$bad[]=$g['name'].': '.$v;continue;}
  $v=implode(', ',email_list($v));
  if(strtolower($v)!==strtolower($g['email'])&&$g['name']!=='(blank)'){
   $x=one("SELECT id FROM contacts WHERE LOWER(name)=?",[$k]);
   if($x)ex("UPDATE contacts SET email=? WHERE id=?",[$v,$x['id']]);else ex("INSERT INTO contacts(name,code,email) VALUES(?,?,?)",[$g['name'],$g['ids']['code'],$v]);
   $saved++;}
  $R['groups'][$k]['email']=$v;}
 if($bad){flash('These email addresses are not valid: '.implode(', ',$bad),true);go($q);}
 $act=$_POST['act']??'';$one=(string)($_POST['one']??'');
 if($act==='save'){flash($saved?"Saved $saved email address(es). They will be filled in automatically next time.":'Nothing new to save.');go($q);}
 $ids=$one!==''?[$one]:(array)($_POST['sel']??[]);
 $sel=array_values(array_filter(array_keys($R['groups']),fn($k)=>in_array($R['groups'][$k]['id'],$ids)));
 $toG=$one!==''||(!empty($_POST['to_group'])&&!$R['single']);$extra=[];
 if($one===''){
  foreach((array)($_POST['emp']??[]) as $id)foreach($emps as $e)if((string)$e['id']===(string)$id&&$e['email'])$extra[]=$e['email'];
  foreach(preg_split('/[,;\s]+/',$_POST['extra']??'',-1,PREG_SPLIT_NO_EMPTY) as $x)$extra[]=$x;
  $extra=array_values(array_unique($extra));$badx=array_filter($extra,fn($x)=>!filter_var($x,FILTER_VALIDATE_EMAIL));
  if($badx){flash('Invalid email address: '.implode(', ',$badx),true);go($q);}
 }
 if(!$sel){flash('Tick at least one row in the list.',true);go($q);}
 if(!$toG&&!$extra){flash('Choose who should receive it: tick "Send each one their own rows", pick people, or type an email address.',true);go($q);}
 $cc=preg_split('/[,;\s]+/',$_POST['cc']??'',-1,PREG_SPLIT_NO_EMPTY);$bcc=preg_split('/[,;\s]+/',$_POST['bcc']??'',-1,PREG_SPLIT_NO_EMPTY);
 $badc=array_filter(array_merge($cc,$bcc),fn($x)=>!filter_var($x,FILTER_VALIDATE_EMAIL));
 if($badc){flash('Invalid CC / BCC address: '.implode(', ',$badc),true);go($q);}
 $msgIn=trim($_POST['note']??'');$auto=($msgIn===''||$msgIn===trim($_POST['auto_msg']??''));
 $subj=trim($_POST['subject']??'')?:auto_subject($type,$C);
 $sent=0;$skip=[];$fail=[];$okto=[];
 if($toG)foreach($sel as $k){$g=$R['groups'][$k];
  if(!$g['email']){$skip[]=$g['name'];continue;}
  [$sj,$bd]=email_group($type,$R,$C,$H,$g,$auto?msg_tpl($type,$C,$g):$msgIn,$subj);
  $r=send_mail(email_list($g['email']),$sj,$bd,$cc,$bcc);if($r===true){$sent++;$okto[]=$g['name'].' ('.$g['email'].')';}else $fail[]=$g['name'].': '.$r;}
 if($extra){
  [$sj,$bd]=email_combined($type,$R,$C,$H,array_map(fn($k)=>$R['groups'][$k],$sel),$auto?comb_tpl($type,$C):$msgIn,$subj);
  $r=send_mail($extra,$sj,$bd,$cc,$bcc);if($r===true){$sent++;$okto[]='combined copy ('.count($extra).' people)';}else $fail[]='Combined copy: '.$r;}
 $m=$sent?($sent===1&&$okto?'Mail sent to '.$okto[0].'.':"$sent mail(s) sent: ".implode(', ',$okto).'.'):'No mail was sent.';
 if($skip)$m.=' No email address for: '.implode(', ',$skip).'. Type it in the Email column and try again.';
 if($fail)$m.=' Failed: '.implode(' | ',$fail);
 flash($m,(bool)($skip||$fail)||!$sent);go($q);
}

$sv=[];if($C['s']!==''){foreach($data as $r){$v=strtolower(trim($r[$C['s']]??''));if($v!=='')$sv[$v]=($sv[$v]??0)+1;}}
$distinct=function($col)use($data){$o=[];foreach($data as $r){$v=trim((string)($r[$col]??''));if($v!=='')$o[$v]=1;if(count($o)>200)return [];}$k=array_keys($o);sort($k,SORT_NATURAL|SORT_FLAG_CASE);return $k;};
$shown=0;if(!$R['err'])foreach($R['groups'] as $g)$shown+=empty($T['summary'])?count($g['rows']):$g['n'];
$colsOpen=($T['who']!==''&&$C['g']==='')||(!empty($T['summary'])&&$C['s']==='');
$lines=array_values(array_filter($C['fl_raw'],fn($l)=>$l['c']!==''));if(count($lines)<4)$lines[]=['c'=>'','o'=>'has','v'=>''];
$clear='?p=report&u='.$uid.'&type='.urlencode($type);
?>
<div class="box strip">
 <div><b><?=h($up['filename'])?></b><span class="mu"> &nbsp;<?=count($data)?> rows</span></div>
 <form method="get" class="inl"><input type="hidden" name="p" value="report"><input type="hidden" name="u" value="<?=$uid?>">
  <span class="mu">Document type</span>
  <select name="type" onchange="this.form.submit()"><?php foreach($types as $k=>$t)echo '<option value="'.h($k).'"'.($k===$type?' selected':'').'>'.h($t['name']).'</option>';?></select>
 </form>
</div>

<form method="get" class="box" id="ff" onchange="this.submit()">
 <input type="hidden" name="p" value="report"><input type="hidden" name="u" value="<?=$uid?>"><input type="hidden" name="type" value="<?=h($type)?>">
 <div class="row between"><h3>Filters</h3>
  <span class="mu"><?=$R['err']?'No rows match':'Showing <b>'.$shown.'</b> of '.count($data).' rows in '.count($R['groups']).' '.h(strtolower($T['who']?:'group')).'(s)'?></span></div>
 <div class="grid">
  <?php if(count($meta)>1){echo '<label>Sheet<select name="sheet">';foreach($meta as $i=>$mm)echo '<option value="'.$i.'"'.($i==$sh?' selected':'').'>'.h($mm['name']).'</option>';echo '</select></label>';}
  if((in_array('status',$f)&&empty($T['summary']))&&$C['s']!==''){?>
   <label>Delivery status<select name="show">
    <option value="all"<?=$C['show']==='all'?' selected':''?>>All rows</option>
    <option value="undelivered"<?=$C['show']==='undelivered'?' selected':''?>>Undelivered / pending only</option>
    <option value="delivered"<?=$C['show']==='delivered'?' selected':''?>>Delivered only</option>
    <?php foreach($sv as $k=>$n)echo '<option value="status:'.h($k).'"'.($C['show']==='status:'.$k?' selected':'').'>Only: '.h($k).' ('.$n.')</option>';?>
   </select></label>
  <?php }
  if(in_array('amount',$f)&&$C['a']!==''){?><label>Amount at least<input type="number" step="any" name="minamt" value="<?=h($C['minamt'])?>" placeholder="No minimum"></label><?php }
  if(in_array('date',$f)&&$C['d']!==''){?><label>From date<input type="date" name="dfrom" value="<?=h($C['dfrom'])?>"></label><label>To date<input type="date" name="dto" value="<?=h($C['dto'])?>"></label><?php }
  if(in_array('dob',$f)&&$C['b']!==''){?><label>Birthdays<select name="dobp"><?php foreach(['today'=>'Today','week'=>'Next 7 days','month'=>'This month','nextmonth'=>'Next month','all'=>'All'] as $k=>$l)echo '<option value="'.$k.'"'.($C['dobp']===$k?' selected':'').'>'.$l.'</option>';?></select></label><?php }?>
 </div>
 <p class="mu sm" style="margin:6px 0">Your own filters (every line must match). Pick a column, a condition and a value.</p>
 <?php foreach($lines as $i=>$l){$dv=$l['c']!==''?$distinct($l['c']):[];
  echo '<div class="fline"><select name="fc[]">'.opts($H,$l['c'],'Choose column').'</select><select name="fo[]">';
  foreach(cond_ops() as $k=>$lab)echo '<option value="'.$k.'"'.($l['o']===$k?' selected':'').'>'.h($lab).'</option>';
  echo '</select><input name="fv[]" value="'.h($l['v']).'" placeholder="Value"'.($dv?' list="dl'.$i.'"':'').'>';
  if($dv){echo '<datalist id="dl'.$i.'">';foreach($dv as $x)echo '<option value="'.h($x).'">';echo '</datalist>';}
  echo '</div>';}?>
 <details class="dd"<?=$colsOpen?' open':''?>><summary>Columns (detected automatically, change only if wrong)</summary>
  <div class="grid">
   <?php if($T['who']!=='')echo '<label>Group by: '.h(strtolower($T['who'])).' name<select name="g">'.opts($H,$C['g'],'None').'</select></label>';
   if($T['who']==='Party')echo '<label>Party code<select name="c">'.opts($H,$C['c'],'Not in sheet').'</select></label>';
   if(in_array($T['who'],['Branch','Group by column'],true))echo '<label>Branch code<select name="c">'.opts($H,$C['c'],'Not in sheet').'</select></label><label>Incharge / person name<select name="n">'.opts($H,$C['n'],'Not in sheet').'</select></label>';?>
   <label>Email in the sheet<select name="e"><?=opts($H,$C['e'],'No email column')?></select></label>
   <?php if(in_array('status',$f)||!empty($T['summary']))echo '<label>Status<select name="s">'.opts($H,$C['s'],'None').'</select></label>';
   if(in_array('amount',$f))echo '<label>Amount<select name="a">'.opts($H,$C['a'],'None').'</select></label>';
   if(in_array('date',$f))echo '<label>Date<select name="d">'.opts($H,$C['d'],'None').'</select></label>';
   if(in_array('dob',$f))echo '<label>Birth date<select name="b">'.opts($H,$C['b'],'None').'</select></label>';?>
  </div>
  <?php if(in_array($T['who'],['Branch','Group by column'],true))echo '<p class="mu sm">No email in the sheet? It is found automatically from Employee Master and Branch Master by branch name, branch code or incharge name.</p>';
  if($T['who']==='Party')echo '<p class="mu sm">Party emails come from Parties and Contacts (by party name or code), or from the sheet email column.</p>';?>
 </details>
 <p class="acts"><button class="btn">Apply</button> <a class="btn g" href="<?=h($clear)?>">Clear filters</a></p>
</form>

<?php if($R['err']){echo '<div class="msg err">'.h($R['err']).'</div>';}else{
 $miss=$R['single']?0:count(array_filter($R['groups'],fn($g)=>!$g['email']));
 $autoSubj=auto_subject($type,$C);$autoMsg=msg_tpl($type,$C,null);
 $first=reset($R['groups']);[$pvS,$pvB]=email_group($type,$R,$C,$H,$first,msg_tpl($type,$C,$first),$autoSubj);
 $last=[];foreach(rows("SELECT to_email,MAX(created) c FROM email_log WHERE ok=1 GROUP BY to_email") as $x)$last[strtolower($x['to_email'])]=$x['c'];?>
<form method="post" action="?<?=h($_SERVER['QUERY_STRING'])?>#send" class="box" id="send">
 <?=csrf()?><input type="hidden" name="auto_msg" value="<?=h($autoMsg)?>">
 <button name="act" value="save" class="hid" tabindex="-1" aria-hidden="true">Save</button>
 <h3>Send <small>(<?=count($R['groups'])?> <?=$R['single']?'report':'to send'?>)</small></h3>
 <?php if($miss)echo '<div class="msg err">'.$miss.' of '.count($R['groups']).' have no email address. Type it in the Email column and press <b>Save emails</b>. It is remembered for next time.</div>';?>
 <div class="tw"><table>
  <tr><th><input type="checkbox" checked onclick="document.querySelectorAll('.cb').forEach(c=>c.checked=this.checked)"></th><th><?=h($T['who']?:'Report')?></th><th>Rows</th><?php if(!$R['single'])echo '<th>Email</th><th>Last sent</th>';?><th></th></tr>
  <?php foreach($R['groups'] as $k=>$g){$ls=$g['email']?($last[strtolower($g['email'])]??''):'';
   echo '<tr><td><input class="cb" type="checkbox" name="sel[]" value="'.$g['id'].'" checked></td><td>'.h($g['name']).'</td><td>'.count($g['rows']).'</td>';
   if(!$R['single'])echo '<td><input type="email" multiple class="em'.($g['email']?'':' miss').'" name="em['.$g['id'].']" value="'.h($g['email']).'" placeholder="Add email">'.($g['src']?' <span class="mu sm">'.h($g['src']).'</span>':'').'</td><td class="sm mu">'.($ls?h(date('d M, H:i',strtotime($ls))):'Not sent').'</td>';
   echo '<td class="act"><button type="button" class="btn g sm" onclick="pv(this)">Preview</button>'.($R['single']?'':' <button class="btn sm" name="one" value="'.$g['id'].'">Send mail</button>').'</td></tr><tr class="pv" hidden><td colspan="6"><div class="tw">'.tbl_html($R['cols'],$g['rows'],60,tot_row($R,$g)).'</div></td></tr>';}?>
 </table></div>
 <details class="dd"<?=$R['single']?' open':''?>><summary>More options: combined copy, CC and BCC, subject and message</summary>
  <?php if(!$R['single']){?><label class="ck"><input type="checkbox" name="to_group" value="1" checked> Send each <?=h(strtolower($T['who']))?> its own rows on its email (used by "Send to all ticked")</label><?php }?>
  <p class="mu sm" style="margin:10px 0 4px">Combined copy of all ticked rows to other people:</p>
  <?php if(!$emps)echo '<p class="mu">No employees yet. Add them in Employees.</p>';
  foreach($emps as $e)if($e['email'])echo '<label class="ck"><input type="checkbox" name="emp[]" value="'.$e['id'].'"> '.h($e['name']).' <span class="mu">'.h($e['email']).'</span></label>';?>
  <div class="grid">
   <label>Other email addresses (commas)<input name="extra" placeholder="name@example.com, other@example.com"></label>
   <label>CC (optional)<input name="cc" list="emlist" value="<?=h(mc('MAIL_DEFAULT_CC',''))?>" placeholder="manager@example.com"></label>
   <label>BCC (optional, hidden)<input name="bcc" list="emlist" value="<?=h(mc('MAIL_DEFAULT_BCC',''))?>" placeholder="owner@example.com"></label>
  </div>
  <datalist id="emlist"><?php foreach($emps as $e)if($e['email'])echo '<option value="'.h($e['email']).'">'.h($e['name']).'</option>';?></datalist>
  <div class="grid">
   <label>Subject<input name="subject" value="<?=h($autoSubj)?>"></label>
   <label>Message (changes with the filter, you can edit it)<textarea name="note" rows="3"><?=h($autoMsg)?></textarea></label>
  </div>
  <p><b>Preview for <?=h($first['name'])?>.</b> Subject: <?=h($pvS)?></p><div class="tw mailpv"><?=$pvB?></div>
 </details>
 <p class="acts"><?php if(!$R['single'])echo '<button class="btn g" name="act" value="save">Save emails</button> ';?><button class="btn" name="act" value="send" onclick="return confirm('Send mail to all ticked rows now?')">Send to all ticked</button></p>
</form>
<?php }?>
