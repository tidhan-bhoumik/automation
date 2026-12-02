<?php
$M=['branches'=>['Branches',['name'=>['Branch name','text'],'code'=>['Code','text'],'owner_name'=>['Owner / responsible person','text'],'owner_email'=>['Owner email','email']],'Branch'],
    'employees'=>['Employees',['name'=>['Name','text'],'email'=>['Email','email'],'phone'=>['Phone','text'],'designation'=>['Designation','text'],'branch_id'=>['Branch','branch']],'Employee'],
    'contacts'=>['Parties and Contacts',['name'=>['Party or contact name','text'],'code'=>['Party code (optional)','text'],'email'=>['Email (more than one allowed, separate with commas)','email'],'phone'=>['Phone','text']],'Party or contact']];
 [$title,$F,$one]=$M[$p];
 if($_SERVER['REQUEST_METHOD']==='POST'){
  if(($_POST['act']??'')==='del'){ex("DELETE FROM $p WHERE id=?",[(int)$_POST['id']]);flash('Deleted.');go($p);}
  $v=[];foreach($F as $k=>$d)$v[$k]=trim($_POST[$k]??'');
  if($v['name']===''){flash('Name is required.',true);go($p);}
  foreach(['email','owner_email'] as $ef)if(!empty($v[$ef])){if(!emails_ok($v[$ef])){flash('Enter a valid email address (separate several with commas).',true);go($p);}$v[$ef]=implode(', ',email_list($v[$ef]));}
  if(isset($v['branch_id']))$v['branch_id']=$v['branch_id']===''?null:$v['branch_id'];
  $id=(int)($_POST['id']??0);
  if($id)ex("UPDATE $p SET ".implode('=?,',array_keys($v))."=? WHERE id=?",array_merge(array_values($v),[$id]));
  else ex("INSERT INTO $p(".implode(',',array_keys($v)).") VALUES(".ph(count($v)).")",array_values($v));
  flash('Saved.');go($p);
 }
 $ed=isset($_GET['edit'])?one("SELECT * FROM $p WHERE id=?",[(int)$_GET['edit']]):null;
 if($p==='employees')echo '<div class="msg">Tip: pick the <b>Branch</b> and set <b>Designation</b> to Branch Incharge (or Head, Manager). When a sheet has a branch name, branch code or incharge name but no email, the email is taken from here automatically.</div>';
if($p==='branches')echo '<div class="msg">Tip: the <b>Code</b> (for example RPR, BSP) is matched with the branch code column in your sheet. Owner email is used when no employee is marked as the branch incharge.</div>';
if($p==='contacts')echo '<div class="msg">Tip: add every client or party here with its email. When you upload a client outstanding, bill or delivery sheet, the email is filled in automatically by party name (extra words like M/S, Pvt Ltd and small spelling differences are ignored) or by party code.</div>';
echo '<div class="box"><h3>'.($ed?'Edit':'Add').' '.h($one).'</h3><form method="post" class="grid">'.csrf().'<input type="hidden" name="id" value="'.(int)($ed['id']??0).'">';
 foreach($F as $k=>[$l,$ty]){echo '<label>'.h($l);
  if($ty==='branch'){echo '<select name="'.$k.'"><option value="">None</option>';foreach($branches as $b)echo '<option value="'.$b['id'].'"'.(($ed[$k]??'')==$b['id']?' selected':'').'>'.h($b['name']).'</option>';echo '</select>';}
  else echo '<input type="'.$ty.'"'.($ty==='email'?' multiple':'').' name="'.$k.'" value="'.h($ed[$k]??'').'">';echo '</label>';}
 echo '<div><button class="btn">Save</button> '.($ed?'<a class="btn g" href="?p='.$p.'">Cancel</a>':'').'</div></form></div>';
 $q=$p==='employees'?"SELECT e.*,b.name branch FROM employees e LEFT JOIN branches b ON b.id=e.branch_id ORDER BY e.name":"SELECT * FROM $p ORDER BY name";
 echo '<div class="box"><table><tr>';foreach($F as $k=>[$l,$ty])echo '<th>'.h($l).'</th>';echo '<th></th></tr>';
 foreach(rows($q) as $r){echo '<tr>';foreach($F as $k=>[$l,$ty])echo '<td>'.h($ty==='branch'?$r['branch']:$r[$k]).'</td>';
  echo '<td class="act"><a href="?p='.$p.'&edit='.$r['id'].'">Edit</a><form method="post" onsubmit="return confirm(\'Delete this record?\')">'.csrf().'<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="'.$r['id'].'"><button class="lnk">Delete</button></form></td></tr>';}
 echo '</table></div>';
