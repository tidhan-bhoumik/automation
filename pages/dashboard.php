<?php
$title='Dashboard';$c=fn($q)=>one($q)['c'];$types=doc_types();
?>
<div class="welcome">
 <div><h2>Welcome, <?=h($_SESSION['u'])?></h2><p>Upload a sheet, tell us what kind of document it is, then email it to the right people.</p></div>
 <div class="acts"><a class="btn w" href="?p=upload">Send a report</a> <a class="btn wg" href="?p=tasks">Assign a task</a></div>
</div>
<div class="cards">
 <?php foreach([['Saved files',$c("SELECT COUNT(*) c FROM uploads")],['Emails sent',$c("SELECT COUNT(*) c FROM email_log WHERE ok=1")],['Emails failed',$c("SELECT COUNT(*) c FROM email_log WHERE ok=0")],['Open tasks',$c("SELECT COUNT(*) c FROM tasks WHERE is_template=0 AND status<>'done'")],['Overdue tasks',$c("SELECT COUNT(*) c FROM tasks WHERE is_template=0 AND status<>'done' AND due_date<CURDATE()")]] as [$l,$v])echo '<div class="card"><span>'.h($l).'</span><b>'.h($v).'</b></div>';?>
</div>
<div class="cols">
 <div class="box"><h3>Recent files</h3>
  <?php $fl=rows("SELECT * FROM uploads ORDER BY id DESC LIMIT 6");if(!$fl)echo '<p class="mu">No files yet. Start with Send a report.</p>';else{echo '<table>';
  foreach($fl as $r)echo '<tr><td>'.h($r['filename']).'<br><span class="mu sm">'.h(doc_type($r['doc_type'])['name']).'</span></td><td class="act"><a class="btn g sm" href="?p=report&u='.$r['id'].'">Open</a></td></tr>';echo '</table>';}?>
 </div>
 <div class="box"><h3>Latest emails</h3>
  <?php $el=rows("SELECT * FROM email_log ORDER BY id DESC LIMIT 6");if(!$el)echo '<p class="mu">No emails sent yet.</p>';else{echo '<table>';
  foreach($el as $r)echo '<tr><td>'.h($r['subject']).'<br><span class="mu sm">'.h(mb_strimwidth($r['to_email'],0,40,'...')).'</span></td><td>'.($r['ok']?'Sent':'<span class="warn">Failed</span>').'</td></tr>';echo '</table>';}?>
 </div>
</div>
