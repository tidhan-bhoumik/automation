<?php
/* ---------- Email (Gmail SMTP, no libraries needed) ---------- */
function smtp_send($to,$subject,$html){
 $s=@stream_socket_client('ssl://'.SMTP_HOST.':'.SMTP_PORT,$en,$es,20);
 if(!$s)return "Connect failed: $es";
 stream_set_timeout($s,20);
 $rd=function()use($s){$r='';while(($l=fgets($s,515))!==false){$r.=$l;if(substr($l,3,1)==' ')break;}return $r;};
 $cmd=function($c,$ok)use($s,$rd){fwrite($s,$c."\r\n");$r=$rd();return strpos($r,$ok)===0?true:trim($r);};
 $rd();
 $steps=[["EHLO ".(gethostname()?:'localhost'),'250'],["AUTH LOGIN",'334'],[base64_encode(SMTP_USER),'334'],[base64_encode(SMTP_PASS),'235'],["MAIL FROM:<".SMTP_USER.">",'250']];
 foreach($to as $t)$steps[]=["RCPT TO:<$t>",'25'];
 $steps[]=["DATA",'354'];
 foreach($steps as [$c,$ok]){$r=$cmd($c,$ok);if($r!==true){fclose($s);return "SMTP error: $r";}}
 $hd="From: =?UTF-8?B?".base64_encode(MAIL_FROM_NAME)."?= <".SMTP_USER.">\r\nTo: ".implode(', ',$to)."\r\nSubject: =?UTF-8?B?".base64_encode($subject)."?=\r\nDate: ".date('r')."\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
 $body=chunk_split(base64_encode($html));
 $r=$cmd($hd.$body."\r\n.",'250');
 $cmd("QUIT",'221');fclose($s);
 return $r===true?true:"SMTP error: $r";
}
function send_mail($to,$subject,$html){
 $to=array_values(array_unique(array_filter((array)$to,fn($e)=>filter_var($e,FILTER_VALIDATE_EMAIL))));
 if(!$to)return 'No valid recipient email';
 $r=smtp_send($to,$subject,mail_wrap($subject,$html));
 ex("INSERT INTO email_log(to_email,subject,ok,error) VALUES(?,?,?,?)",[implode(', ',$to),$subject,$r===true?1:0,$r===true?'':substr($r,0,240)]);
 return $r;
}
function mail_wrap($title,$body){return '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:14px;color:#1b2430;max-width:720px"><h2 style="margin:0 0 12px;font-size:18px;color:#1f4e79">'.h($title).'</h2>'.$body.'<p style="margin-top:20px;color:#5d6b7a;font-size:12px">Sent by '.h(MAIL_FROM_NAME).' via '.h(APP_NAME).'. This is an automated message.</p></div>';}
