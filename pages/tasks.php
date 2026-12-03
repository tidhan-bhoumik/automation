<?php
 $title='Task Management';
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $a=$_POST['act']??'';
  if($a==='add'){
   $tt=trim($_POST['title']??'');$due=($_POST['due_date']??'')?:null;$rc=in_array($_POST['recur']??'',['every5min','daily','weekly','monthly'])?$_POST['recur']:'none';
   $pr=in_array($_POST['priority']??'',['Low','Medium','High'])?$_POST['priority']:'Medium';
   if($rc==='every5min'&&!$due)$due=date('Y-m-d');
   if($tt===''||($rc!=='none'&&!$due)){flash('Title is required, and daily, weekly or monthly tasks need a start date.',true);go('tasks');}
   $as=($_POST['assignee_id']??'')?:null;
   $id=ex("INSERT INTO tasks(title,descr,assignee_id,due_date,priority,recur,last_reminder) VALUES(?,?,?,?,?,?,?)",[$tt,trim($_POST['descr']??''),$as,$due,$pr,$rc,$rc!=='none'?date('Y-m-d'):null]);
   if($rc==='every5min')ex("INSERT INTO tasks(title,descr,assignee_id,due_date,priority,recur,is_template,next_run) VALUES(?,?,?,?,?,?,1,?)",[$tt,trim($_POST['descr']??''),$as,$due,$pr,$rc,date('Y-m-d H:i:s',time()+300)]);
   elseif($rc!=='none')ex("INSERT INTO tasks(title,descr,assignee_id,due_date,priority,recur,is_template,next_date) VALUES(?,?,?,?,?,?,1,?)",[$tt,trim($_POST['descr']??''),$as,$due,$pr,$rc,advance($due,$rc)]);
   mail_task(one("SELECT * FROM tasks WHERE id=?",[$id]));flash('Task created and the assignee was emailed.');
  }
  elseif($a==='status'&&in_array($_POST['status'],['open','in_progress','done']))ex("UPDATE tasks SET status=? WHERE id=?",[$_POST['status'],(int)$_POST['id']]);
  elseif($a==='toggle')ex("UPDATE tasks SET active=1-active WHERE id=? AND is_template=1",[(int)$_POST['id']]);
  elseif($a==='runcron'){flash(trim(str_replace("\n",' | ',run_cron())));}
  elseif($a==='del')ex("DELETE FROM tasks WHERE id=?",[(int)$_POST['id']]);
  go('tasks');
 }
 echo '<div class="box"><h3>Assign a task</h3><form method="post" class="grid">'.csrf().'<input type="hidden" name="act" value="add"><label>Title<input name="title" required></label><label>Assign to<select name="assignee_id"><option value="">Select employee</option>';
 foreach($emps as $e)echo '<option value="'.$e['id'].'">'.h($e['name']).'</option>';
 echo '</select></label><label>Due / start date<input type="date" name="due_date"></label><label>Priority<select name="priority"><option>Low</option><option selected>Medium</option><option>High</option></select></label><label>Repeat<select name="recur"><option value="none">Does not repeat</option><option value="every5min">Every 5 minutes (testing only)</option><option value="daily">Daily</option><option value="weekly">Weekly</option><option value="monthly">Monthly</option></select></label><label>Details<textarea name="descr" rows="2"></textarea></label><div><button class="btn">Create task</button></div></form></div>';
 $en=[];foreach($emps as $e)$en[$e['id']]=$e['name'];
 echo '<div class="box"><h3>Tasks</h3><div class="tw"><table><tr><th>Title</th><th>Assigned to</th><th>Due</th><th>Priority</th><th>Repeat</th><th>Status</th><th></th></tr>';
 foreach(rows("SELECT * FROM tasks WHERE is_template=0 ORDER BY (status='done'),due_date IS NULL,due_date LIMIT 300") as $t){
  $o=$t['due_date']&&$t['due_date']<date('Y-m-d')&&$t['status']!=='done';
  echo '<tr><td>'.h($t['title']).'</td><td>'.h($en[$t['assignee_id']]??'-').'</td><td>'.h($t['due_date']?:'-').($o?' <span class="warn">Overdue</span>':'').'</td><td>'.h($t['priority']).'</td><td>'.h(recur_label($t['recur'])).'</td><td><form method="post">'.csrf().'<input type="hidden" name="act" value="status"><input type="hidden" name="id" value="'.$t['id'].'"><select name="status" onchange="this.form.submit()">';
  foreach(['open'=>'Open','in_progress'=>'In progress','done'=>'Done'] as $k=>$l)echo '<option value="'.$k.'"'.($t['status']===$k?' selected':'').'>'.$l.'</option>';
  echo '</select></form></td><td class="act"><form method="post" onsubmit="return confirm(\'Delete task?\')">'.csrf().'<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="'.$t['id'].'"><button class="lnk">Delete</button></form></td></tr>';}
 echo '</table></div></div><div class="box"><h3>Recurring schedules</h3><table><tr><th>Title</th><th>Assigned to</th><th>Repeat</th><th>Next run</th><th>State</th><th></th></tr>';
 foreach(rows("SELECT * FROM tasks WHERE is_template=1 ORDER BY id DESC") as $t)
  echo '<tr><td>'.h($t['title']).'</td><td>'.h($en[$t['assignee_id']]??'-').'</td><td>'.h(recur_label($t['recur'])).'</td><td>'.h($t['recur']==='every5min'?$t['next_run']:$t['next_date']).'</td><td>'.($t['active']?'Active':'Paused').'</td><td class="act"><form method="post">'.csrf().'<input type="hidden" name="act" value="toggle"><input type="hidden" name="id" value="'.$t['id'].'"><button class="lnk">'.($t['active']?'Pause':'Resume').'</button></form><form method="post" onsubmit="return confirm(\'Delete schedule?\')">'.csrf().'<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="'.$t['id'].'"><button class="lnk">Delete</button></form></td></tr>';
 echo '</table><p class="mu">Recurring tasks are created and emailed by the cron job (cron.php). Overdue reminders go out once a day.</p></div>';
 $lc=state_get('last_cron');
 echo '<div class="box"><h3>Cron job test</h3><p>'.($lc?'Last cron run: <b>'.h($lc).'</b> ('.max(0,floor((time()-strtotime($lc))/60)).' min ago).':'<span class="warn">The cron job has not run yet.</span>').'</p><form method="post">'.csrf().'<input type="hidden" name="act" value="runcron"><button class="btn g">Run cron now (test)</button></form><p class="mu sm">For the every 5 minutes test, schedule cron.php to run every minute. Windows (XAMPP), run once in Command Prompt: <code>schtasks /create /sc minute /mo 1 /tn "TaskAutomate Cron" /tr "C:\\xampp\\php\\php.exe C:\\xampp\\htdocs\\taskautomate\\cron.php"</code></p></div>';
