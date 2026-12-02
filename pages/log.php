<?php
 $title='Email Log';
 if($_SERVER['REQUEST_METHOD']==='POST'){$u=one("SELECT email FROM users WHERE id=?",[$_SESSION['uid']]);$r=send_mail($u['email'],'Test email from '.APP_NAME,'<p>Email settings are working.</p>');flash($r===true?'Test email sent to '.$u['email']:'Failed: '.$r,$r!==true);go('log');}
 echo '<div class="box"><form method="post">'.csrf().'<button class="btn g">Send test email to my login email</button></form></div><div class="box"><table><tr><th>Time</th><th>To</th><th>CC / BCC</th><th>Subject</th><th>Result</th></tr>';
 foreach(rows("SELECT * FROM email_log ORDER BY id DESC LIMIT 100") as $r)echo '<tr><td>'.h($r['created']).'</td><td>'.h($r['to_email']).'</td><td class="sm mu">'.($r['cc_email']?'CC: '.h($r['cc_email']).'<br>':'').($r['bcc_email']?'BCC: '.h($r['bcc_email']):'').'</td><td>'.h($r['subject']).'</td><td>'.($r['ok']?'Sent':'<span class="warn">'.h($r['error']).'</span>').'</td></tr>';
 echo '</table></div>';
