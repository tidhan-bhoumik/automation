<?php
// Finds an email from Employee Master and Branch Master using the branch name, branch code or incharge name found in the sheet.
function nkey($s){return preg_replace('/[^a-z0-9]/','',strtolower(trim((string)$s)));}
function valid_email($e){return filter_var(trim((string)$e),FILTER_VALIDATE_EMAIL)!==false;}
function saved_map(){static $m=null;if($m!==null)return $m;$m=[];
 foreach(rows("SELECT name,email FROM contacts WHERE email<>''") as $c)$m[strtolower(trim($c['name']))]=$c;return $m;}
function dir_data(){static $D=null;if($D!==null)return $D;
 return $D=['emp'=>rows("SELECT * FROM employees"),'br'=>rows("SELECT * FROM branches")];}
// exact match, then one clear partial match (Sandeep = Sandeep Verma), then one close spelling (Bhanupratapur = Bhanupratappur)
function fuzzy_find($key,$cands){
 if($key==='')return null;
 if(isset($cands[$key]))return [$cands[$key],'exact'];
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
function resolve_contact($ids){
 $D=dir_data();$emp=[];$bn=[];$bc=[];$ow=[];
 foreach($D['emp'] as $e)$emp[nkey($e['name'])]=$e;
 foreach($D['br'] as $b){$bn[nkey($b['name'])]=$b;if(trim((string)$b['code'])!=='')$bc[nkey($b['code'])]=$b;if(trim((string)$b['owner_name'])!=='')$ow[nkey($b['owner_name'])]=$b;}
 $p=nkey($ids['person']??'');$c=nkey($ids['code']??'');$n=nkey($ids['name']??'');
 if($p!==''){
  $f=fuzzy_find($p,$emp);if($f&&valid_email($f[0]['email']))return ['email'=>trim($f[0]['email']),'person'=>$f[0]['name'],'src'=>'Employee Master (by incharge name)'];
  $f=fuzzy_find($p,$ow);if($f&&valid_email($f[0]['owner_email']))return ['email'=>trim($f[0]['owner_email']),'person'=>$f[0]['owner_name'],'src'=>'Branch Master (by incharge name)'];
 }
 foreach([[$c,'branch code'],[$n,'branch code']] as [$v,$by])if($v!==''&&isset($bc[$v])){$x=branch_contact($bc[$v],$by,$D);if($x)return $x;}
 if($n!==''){$f=fuzzy_find($n,$bn);if($f){$x=branch_contact($f[0],'branch name',$D);if($x)return $x;}}
 if($n!==''&&isset($emp[$n])&&valid_email($emp[$n]['email']))return ['email'=>trim($emp[$n]['email']),'person'=>$emp[$n]['name'],'src'=>'Employee Master (by name)'];
 return null;
}
