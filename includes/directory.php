<?php
// Finds an email from Employee Master and Branch Master using the branch name, branch code or incharge name found in the sheet.
function nkey($s){return preg_replace('/[^a-z0-9]/','',strtolower(trim((string)$s)));}
function email_list($s){$o=[];foreach(preg_split('/[,;\s]+/',(string)$s,-1,PREG_SPLIT_NO_EMPTY) as $e)if(filter_var($e,FILTER_VALIDATE_EMAIL))$o[strtolower($e)]=$e;return array_values($o);}
function emails_ok($s){$p=preg_split('/[,;\s]+/',trim((string)$s),-1,PREG_SPLIT_NO_EMPTY);if(!$p)return false;foreach($p as $e)if(!filter_var($e,FILTER_VALIDATE_EMAIL))return false;return true;}
function valid_email($e){return emails_ok($e);}
// Company names written differently still match: "M/S Shree Traders Pvt. Ltd." = "Shree Traders"
function pkey($s){$s=strtolower(trim((string)$s));$s=str_replace('&',' and ',$s);$s=preg_replace('#\bm\s*/\s*s\b#',' ',$s);
 $s=preg_replace('/\b(pvt|private|ltd|limited|llp|co|company|inc|the|and)\b/',' ',$s);return preg_replace('/[^a-z0-9]/','',$s);}
// Parties saved in Parties and Contacts. Returns the contact plus how it matched: 'party code', 'name' (exact) or 'similar name'.
function saved_find($name,$code=''){static $L=null;if($L===null)$L=rows("SELECT name,code,email FROM contacts WHERE email<>''");
 $code=nkey($code);$pk=pkey($name);$byName=[];
 foreach($L as $c){if($code!==''&&nkey($c['code'])===$code)return $c+['how'=>'party code'];$byName[pkey($c['name'])]=$c;}
 if($pk==='')return null;
 if(isset($byName[$pk]))return $byName[$pk]+['how'=>'name'];
 $f=fuzzy_find($pk,$byName);return $f?$f[0]+['how'=>'similar name']:null;}
function saved_map(){static $m=null;if($m!==null)return $m;$m=[];
 foreach(rows("SELECT name,email FROM contacts WHERE email<>''") as $c)$m[strtolower(trim($c['name']))]=$c;return $m;}
function dir_data(){static $D=null;if($D!==null)return $D;
 return $D=['emp'=>rows("SELECT * FROM employees"),'br'=>rows("SELECT * FROM branches")];}
// exact match, then one clear partial match (Sandeep = Sandeep Verma), then one close spelling (Bhanupratapur = Bhanupratappur)
function fuzzy_find($key,$cands,$strict=false){
 if($key==='')return null;
 if(isset($cands[$key]))return [$cands[$key],'exact'];
 if($strict)return null;
 $hits=[];
 if(strlen($key)>=4)foreach($cands as $k=>$it)if(strlen($k)>=4&&(strpos($k,$key)===0||strpos($key,$k)===0))$hits[]=$it;
 if(count($hits)===1)return [$hits[0],'partial'];
 if(!$hits&&strlen($key)>=5){$best=null;$bd=99;$tie=false;
  foreach($cands as $k=>$it){if(strlen($k)<5)continue;$d=levenshtein($key,$k);if($d<$bd){$bd=$d;$best=$it;$tie=false;}elseif($d===$bd)$tie=true;}
  if($best&&$bd<=2&&!$tie)return [$best,'similar'];}
 return null;
}
function is_head($e){return (bool)preg_match('/incharge|in-charge|in charge|head|manager|owner|supervisor/i',(string)($e['designation']??''));}
function branch_contact($b,$by,$D){
 $staff=array_values(array_filter($D['emp'],fn($e)=>(int)$e['branch_id']===(int)$b['id']&&valid_email($e['email'])));
 foreach($staff as $e)if(is_head($e))return ['email'=>trim($e['email']),'person'=>$e['name'],'src'=>"Employee Master: branch head (by $by)"];
 if(valid_email($b['owner_email']))return ['email'=>trim($b['owner_email']),'person'=>$b['owner_name'],'src'=>"Branch Master (by $by)"];
 if($staff)return ['email'=>trim($staff[0]['email']),'person'=>$staff[0]['name'],'src'=>"Employee Master: branch staff (by $by)"];
 return null;
}
// $ids = ['name'=>branch name, 'code'=>branch code, 'person'=>incharge name]. Returns ['email','person','src'] or null.
function resolve_contact($ids,$strict=false){
 $D=dir_data();$emp=[];$bn=[];$bc=[];$ow=[];
 foreach($D['emp'] as $e)$emp[nkey($e['name'])]=$e;
 foreach($D['br'] as $b){$bn[nkey($b['name'])]=$b;if(trim((string)$b['code'])!=='')$bc[nkey($b['code'])]=$b;if(trim((string)$b['owner_name'])!=='')$ow[nkey($b['owner_name'])]=$b;}
 $p=nkey($ids['person']??'');$c=nkey($ids['code']??'');$n=nkey($ids['name']??'');
 if($p!==''){
  $f=fuzzy_find($p,$emp,$strict);if($f&&valid_email($f[0]['email']))return ['email'=>trim($f[0]['email']),'person'=>$f[0]['name'],'src'=>'Employee Master (by incharge name)'];
  $f=fuzzy_find($p,$ow,$strict);if($f&&valid_email($f[0]['owner_email']))return ['email'=>trim($f[0]['owner_email']),'person'=>$f[0]['owner_name'],'src'=>'Branch Master (by incharge name)'];
 }
 foreach([[$c,'branch code'],[$n,'branch code']] as [$v,$by])if($v!==''&&isset($bc[$v])){$x=branch_contact($bc[$v],$by,$D);if($x)return $x;}
 if($n!==''){$f=fuzzy_find($n,$bn,$strict);if($f){$x=branch_contact($f[0],'branch name',$D);if($x)return $x;}}
 if($n!==''&&isset($emp[$n])&&valid_email($emp[$n]['email']))return ['email'=>trim($emp[$n]['email']),'person'=>$emp[$n]['name'],'src'=>'Employee Master (by name)'];
 return null;
}
