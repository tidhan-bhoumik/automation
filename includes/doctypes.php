<?php
// What kind of sheet is it? Each type decides the grouping, the filters and the default email text.
// f = filters shown for this type: status, amount, date, dob.  who = what each group is called.
function doc_types(){
 $party='/party|client|customer|account|ledger|debtor|buyer|name/';
 return [
 'bilty'=>['name'=>'Bilty delivery status (branch-wise)','who'=>'Branch','g'=>'/branch|destination|dest\b|station|hub|office|city|location/','f'=>['status'],'show'=>'undelivered',
   'subject'=>'Undelivered bilties','msg'=>'The following bilties are still undelivered. Please check and update the status at the earliest.','hint'=>'Needs a bilty number, a branch and a delivered / undelivered status.'],
 'branchperf'=>['name'=>'Branch performance report','who'=>'Branch','g'=>'/branch|destination|dest\b|station|hub|office|city|location/','f'=>['status'],'summary'=>1,
   'subject'=>'Branch performance report','msg'=>'Please find the delivery performance of your branch below.','hint'=>'Counts delivered and undelivered per branch and shows the delivery percentage.'],
 'outstanding'=>['name'=>'Client outstanding report','who'=>'Party','g'=>$party,'f'=>['amount'],'a'=>['/outstanding|o\/s|balance|pending|due\s*amount/','/amount|net|total|due/'],
   'subject'=>'Outstanding statement','msg'=>'Please find your outstanding details below. Kindly arrange the payment at the earliest. If already paid, please ignore this message.','hint'=>'Party-wise pending amounts. Each party gets only its own rows, with a total.'],
 'sales'=>['name'=>'Sales register','who'=>'Party','g'=>$party,'f'=>['date','amount'],'a'=>['/net\s*(amount|value)|total\s*(amount|value)|invoice\s*(amount|value)|sales\s*(amount|value)/','/amount|value|total|net|sales/'],
   'subject'=>'Sales register','msg'=>'Please find the sales details below.','hint'=>'Filter by date range. Send party-wise or one combined copy to your team.'],
 'bill'=>['name'=>'Party bill / billing statement','who'=>'Party','g'=>$party,'f'=>['date','amount'],'a'=>['/net\s*(amount|value)|total\s*(amount|value)|bill\s*(amount|value)|invoice\s*(amount|value)/','/amount|value|total|net|bill/'],
   'subject'=>'Your bill details','msg'=>'Please find your bill details below.','hint'=>'Each party receives only its own bills.'],
 'delivery'=>['name'=>'Party delivery report (send to customer)','who'=>'Party','g'=>$party,'f'=>['status'],
   'subject'=>'Your delivery report','msg'=>'Please find the delivery status of your consignments below.','hint'=>'Each customer receives the delivery status of its own consignments.'],
 'cost'=>['name'=>'Final cost analysis report (internal)','who'=>'','g'=>'','f'=>['amount'],'a'=>['/final\s*cost|total\s*cost|net\s*cost/','/cost|amount|total|net|value/'],
   'subject'=>'Final cost analysis report','msg'=>'Please find the final cost analysis report below.','hint'=>'One report for your own team. Choose the people to send it to.'],
 'dob'=>['name'=>'Employee date of birth / birthdays','who'=>'Employee','g'=>'/employee|name|staff/','f'=>['dob'],'dobp'=>'month','wish'=>1,
   'subject'=>'Birthday wishes','msg'=>'Happy Birthday! Wishing you a wonderful year ahead from everyone at the company.','hint'=>'Send a birthday wish to each employee, or the birthday list to HR.'],
 'other'=>['name'=>'Other sheet','who'=>'Group by column','g'=>'/branch|party|client|customer|name/','f'=>['status','amount','date'],
   'subject'=>'Report','msg'=>'Please find the details below.','hint'=>'Any other sheet. Pick the grouping column and filters yourself.'],
 ];
}
function doc_type($t){$a=doc_types();return $a[$t]??$a['other'];}

function pickx($h,$re,$not='',$skip=[]){foreach((array)$re as $r){foreach($h as $i=>$t){$t=strtolower(trim($t));if(in_array($i,$skip,true))continue;if($not&&preg_match($not,$t))continue;if(preg_match($r,$t))return $i;}}return '';}
function auto_cfg($H,$t){
 $T=doc_type($t);
 $nm='/incharge|in-charge|manager|owner|e-?mail|mail|person|item|product|desc|\bno\b|number|code|date/';
 $nameCol=pickx($H,'/branch|destination|dest\b|station|hub|office|city|location/','/incharge|in-charge|manager|owner|e-?mail|mail|person|code|\bcd\b|\bno\b|number/');
 $codeCol=pickx($H,'/\bcode\b|\bcd\b/','/pin|zip|hsn|item|product|party|cust|ledger|account|e-?mail|mail/');
 $perCol=pickx($H,'/incharge|in-charge|manager|owner|responsible|contact\s*person|head|person/','/e-?mail|mail/');
 $g=$T['g']?pickx($H,$T['g'],$nm):'';
 if($T['who']==='Branch')$g=$nameCol!==''?$nameCol:($codeCol!==''?$codeCol:$perCol);
 $useIds=in_array($T['who'],['Branch','Group by column'],true);
 $partyCode=($T['who']==='Party')?pickx($H,'/\bcode\b|\bcd\b|a\/c\s*no|account\s*no|ledger\s*no/','/pin|zip|hsn|item|product|e-?mail|mail|bill|invoice|voucher/'):'';
 return ['g'=>$g,'c'=>($useIds&&$codeCol!==''&&$codeCol!==$g)?$codeCol:(($partyCode!==''&&$partyCode!==$g)?$partyCode:''),'n'=>($useIds&&$perCol!==''&&$perCol!==$g)?$perCol:'',
  'e'=>pickx($H,'/e-?mail|mail\s*id/'),'s'=>pickx($H,'/status|deliver/','/e-?mail|mail/'),
  'a'=>pickx($H,$T['a']??['/amount|total|net|value|outstanding|balance|due/'],'/date|\bno\b|number|rate|qty|quantity|days|code/'),
  'd'=>pickx($H,'/date|\bdt\b/','/birth|dob|due/'),'b'=>pickx($H,'/dob|birth|b.?day/')];
}
function cfg_get($H,$t,$q){
 $T=doc_type($t);$a=auto_cfg($H,$t);$c=[];
 foreach(['g','c','n','e','s','a','d','b'] as $k){$v=$q[$k]??null;$c[$k]=$v===null?$a[$k]:($v===''?'':(int)$v);if($c[$k]!==''&&!isset($H[$c[$k]]))$c[$k]='';}
 $c['show']=$q['show']??($T['show']??'all');$c['minamt']=trim($q['minamt']??'');$c['dfrom']=trim($q['dfrom']??'');$c['dto']=trim($q['dto']??'');
 $c['dobp']=$q['dobp']??($T['dobp']??'all');
 // your own filters: up to 4 lines, each = column + condition + value (all must match)
 $c['fl']=[];$c['fl_raw']=[];$fc=array_values((array)($q['fc']??[]));$fo=array_values((array)($q['fo']??[]));$fv=array_values((array)($q['fv']??[]));
 for($i=0;$i<count($fc)&&$i<4;$i++){$col=($fc[$i]??'')===''?'':(int)$fc[$i];if($col!==''&&!isset($H[$col]))$col='';
  $op=isset(cond_ops()[$fo[$i]??''])?$fo[$i]:'has';$val=trim((string)($fv[$i]??''));
  $c['fl_raw'][]=['c'=>$col,'o'=>$op,'v'=>$val];
  if($col!==''&&(in_array($op,['empty','notempty'],true)||$val!==''))$c['fl'][]=['c'=>$col,'o'=>$op,'v'=>$val];}
 return $c;
}
