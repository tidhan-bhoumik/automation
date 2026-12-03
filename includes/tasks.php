<?php
/* ---------- Tasks and cron ---------- */
function advance($d,$r){return date('Y-m-d',strtotime($d.($r==='daily'?' +1 day':($r==='weekly'?' +7 days':' +1 month'))));}
function mail_task($t,$prefix='Task assigned'){
 if(!$t['assignee_id'])return;$e=one("SELECT name,email FROM employees WHERE id=?",[$t['assignee_id']]);
 if(!$e||!$e['email'])return;
 $b='<p>Hello '.h($e['name']).',</p><table cellpadding="6" style="border-collapse:collapse"><tr><td><b>Task</b></td><td>'.h($t['title']).'</td></tr><tr><td><b>Due date</b></td><td>'.h($t['due_date']?:'Not set').'</td></tr><tr><td><b>Priority</b></td><td>'.h($t['priority']).'</td></tr><tr><td valign="top"><b>Details</b></td><td>'.nl2br(h($t['descr'])).'</td></tr></table>';
 send_mail($e['email'],"$prefix: ".$t['title'],$b);
}
function state_get($k){$r=one("SELECT v FROM app_state WHERE k=?",[$k]);return $r?$r['v']:'';}
function state_set($k,$v){ex("INSERT INTO app_state(k,v) VALUES(?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)",[$k,$v]);}
function recur_label($r){return ['none'=>'Does not repeat','every5min'=>'Every 5 minutes (test)','daily'=>'Daily','weekly'=>'Weekly','monthly'=>'Monthly'][$r]??$r;}
function run_cron(){
 $log=[];$now=date('Y-m-d H:i:s');$today=date('Y-m-d');
 // 1) test schedules: a new task every 5 minutes
 foreach(rows("SELECT * FROM tasks WHERE is_template=1 AND active=1 AND recur='every5min' AND next_run<=?",[$now]) as $tp){
  $id=ex("INSERT INTO tasks(title,descr,assignee_id,due_date,priority,recur,last_reminder) VALUES(?,?,?,?,?,?,?)",[$tp['title'].' ['.date('H:i').']',$tp['descr'],$tp['assignee_id'],$today,$tp['priority'],'every5min',$today]);
  mail_task(one("SELECT * FROM tasks WHERE id=?",[$id]),'Recurring task');
  $n=strtotime($tp['next_run']);while($n<=time())$n+=300;$nr=date('Y-m-d H:i:s',$n);
  ex("UPDATE tasks SET next_run=? WHERE id=?",[$nr,$tp['id']]);$log[]="Created 5-minute test task: {$tp['title']} (next $nr)";
 }
 // 2) daily / weekly / monthly schedules
 foreach(rows("SELECT * FROM tasks WHERE is_template=1 AND active=1 AND recur<>'every5min' AND next_date<=?",[$today]) as $tp){
  $id=ex("INSERT INTO tasks(title,descr,assignee_id,due_date,priority,recur,last_reminder) VALUES(?,?,?,?,?,?,?)",[$tp['title'],$tp['descr'],$tp['assignee_id'],$tp['next_date'],$tp['priority'],$tp['recur'],$today]);
  mail_task(one("SELECT * FROM tasks WHERE id=?",[$id]),'Recurring task');
  $n=advance($tp['next_date'],$tp['recur']);while($n<=$today)$n=advance($n,$tp['recur']);
  ex("UPDATE tasks SET next_date=? WHERE id=?",[$n,$tp['id']]);$log[]="Created recurring task: {$tp['title']} (next $n)";
 }
 // 3) reminders for due or overdue tasks, once a day
 foreach(rows("SELECT * FROM tasks WHERE is_template=0 AND status<>'done' AND due_date IS NOT NULL AND due_date<=? AND (last_reminder IS NULL OR last_reminder<?)",[$today,$today]) as $t){
  mail_task($t,$t['due_date']<$today?'Overdue task':'Task due today');
  ex("UPDATE tasks SET last_reminder=? WHERE id=?",[$today,$t['id']]);$log[]="Reminder sent: {$t['title']}";
 }
 state_set('last_cron',$now);
 return $now." cron done. ".($log?"\n".implode("\n",$log):"Nothing to do.")."\n";
}
