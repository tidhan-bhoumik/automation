<?php
/* ---------- Email over SMTP (works with a no-reply mailbox, Hostinger, Gmail or any SMTP) ---------- */
function mc($n,$d=''){return defined($n)?constant($n):$d;}
// Local development (browser on localhost, or any Windows PC such as XAMPP, including the cron job) skips the certificate check.
function on_localhost(){return PHP_OS_FAMILY==='Windows'||in_array($_SERVER['SERVER_NAME']??'',['localhost','127.0.0.1','::1'],true);}
function smtp_send($to,$subject,$html,$cc=[],$bcc=[]){
 if(!extension_loaded('openssl'))return 'PHP openssl extension is off. In XAMPP open php.ini, remove the ; before extension=openssl, then restart Apache.';
 $secure=strtolower(mc('SMTP_SECURE','ssl'));$from=mc('MAIL_FROM',SMTP_USER)?:SMTP_USER;
 $verify=(bool)mc('SMTP_VERIFY_SSL',true)&&!on_localhost();
 $ctx=stream_context_create(['ssl'=>['verify_peer'=>$verify,'verify_peer_name'=>$verify,'allow_self_signed'=>!$verify]]);
 $s=@stream_socket_client(($secure==='ssl'?'ssl://':'tcp://').SMTP_HOST.':'.SMTP_PORT,$en,$es,20,STREAM_CLIENT_CONNECT,$ctx);
 if(!$s)return 'Could not connect to '.SMTP_HOST.':'.SMTP_PORT.($es?" ($es)":'').'. Check SMTP_HOST, SMTP_PORT and SMTP_SECURE in config.php (port 465 = ssl, port 587 = tls). On local XAMPP also try SMTP_VERIFY_SSL = false, and make sure your firewall allows the port.';
 stream_set_timeout($s,20);
 $rd=function()use($s){$r='';while(($l=fgets($s,515))!==false){$r.=$l;if(substr($l,3,1)==' ')break;}return $r;};
 $cmd=function($c,$ok)use($s,$rd){fwrite($s,$c."\r\n");$r=$rd();return strpos($r,$ok)===0?true:trim($r);};
 $rd();
 $host=gethostname()?:'localhost';
 $r=$cmd("EHLO $host",'250');if($r!==true){fclose($s);return "SMTP error: $r";}
 if($secure==='tls'){
  $r=$cmd('STARTTLS','220');if($r!==true){fclose($s);return "SMTP error (STARTTLS): $r";}
  if(!@stream_socket_enable_crypto($s,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)){fclose($s);return 'Could not start TLS encryption. If this is local XAMPP, set SMTP_VERIFY_SSL to false in config.php.';}
  $r=$cmd("EHLO $host",'250');if($r!==true){fclose($s);return "SMTP error: $r";}
 }
 $steps=[["AUTH LOGIN",'334'],[base64_encode(SMTP_USER),'334'],[base64_encode(SMTP_PASS),'235'],["MAIL FROM:<$from>",'250']];
 foreach(array_unique(array_merge($to,$cc,$bcc)) as $t)$steps[]=["RCPT TO:<$t>",'25'];
 $steps[]=["DATA",'354'];
 foreach($steps as [$c,$ok]){$r=$cmd($c,$ok);if($r!==true){fclose($s);return "SMTP error: $r";}}
 $rt=mc('MAIL_REPLY_TO','');
 $hd="From: =?UTF-8?B?".base64_encode(MAIL_FROM_NAME)."?= <$from>\r\n".(filter_var($rt,FILTER_VALIDATE_EMAIL)?"Reply-To: $rt\r\n":'')."To: ".implode(', ',$to)."\r\n".($cc?"Cc: ".implode(', ',$cc)."\r\n":'')."Subject: =?UTF-8?B?".base64_encode($subject)."?=\r\nDate: ".date('r')."\r\nMessage-ID: <".bin2hex(random_bytes(8))."@".(preg_replace('/^.*@/','',$from)?:'localhost').">\r\nAuto-Submitted: auto-generated\r\nMIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n";
 $r=$cmd($hd.chunk_split(base64_encode($html))."\r\n.",'250');
 $cmd("QUIT",'221');fclose($s);
 return $r===true?true:"SMTP error: $r";
}
function clean_list($l,$not=[]){$o=[];$not=array_map('strtolower',$not);foreach((array)$l as $e){$e=trim((string)$e);if(filter_var($e,FILTER_VALIDATE_EMAIL)&&!in_array(strtolower($e),$not))$o[strtolower($e)]=$e;}return array_values($o);}
function send_mail($to,$subject,$html,$cc=[],$bcc=[]){
 $to=clean_list($to);
 if(!$to)return 'No valid recipient email';
 $cc=clean_list($cc,$to);$bcc=clean_list($bcc,array_merge($to,$cc));
 $r=smtp_send($to,$subject,mail_wrap($subject,$html),$cc,$bcc);
 ex("INSERT INTO email_log(to_email,cc_email,bcc_email,subject,ok,error) VALUES(?,?,?,?,?,?)",[implode(', ',$to),implode(', ',$cc),implode(', ',$bcc),$subject,$r===true?1:0,$r===true?'':substr($r,0,240)]);
 return $r;
}
function mail_wrap($title,$body){
 $rt=mc('MAIL_REPLY_TO','');
 $note=mc('MAIL_NOREPLY',true)?'This is an automated message from a no-reply address. Please do not reply to this email.'.(filter_var($rt,FILTER_VALIDATE_EMAIL)?' For any query, write to '.h($rt).'.':''):'This is an automated message.';
 return '<div style="font-family:Segoe UI,Arial,sans-serif;font-size:14px;color:#1b2430;max-width:720px"><h2 style="margin:0 0 12px;font-size:18px;color:#1f4e79">'.h($title).'</h2>'.$body.'<p style="margin-top:20px;color:#5d6b7a;font-size:12px">Sent by '.h(MAIL_FROM_NAME).'. '.$note.'</p></div>';
}
