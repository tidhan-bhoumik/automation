<?php
$title='Send Report';$types=doc_types();
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(($_POST['act']??'')==='del'){ex("DELETE FROM upload_rows WHERE upload_id=?",[(int)$_POST['id']]);ex("DELETE FROM uploads WHERE id=?",[(int)$_POST['id']]);flash('File deleted.');go('upload');}
 $ty=$_POST['type']??'';
 if(!isset($types[$ty])){flash('Please choose what kind of document this is.',true);go('upload');}
 if(!empty($_FILES['f']['tmp_name'])&&$_FILES['f']['error']===0&&$_FILES['f']['size']<MAX_UPLOAD_MB*1048576){
  [$ok,$m]=save_upload($_FILES['f']['tmp_name'],basename($_FILES['f']['name']),$ty);
  if($ok)go("report&u=$m");flash($m,true);
 }else flash('Please choose a file smaller than '.MAX_UPLOAD_MB.' MB.',true);
 go('upload');
}
?>
<div class="box">
 <h3><span class="step">1</span> Upload your sheet</h3>
 <form method="post" enctype="multipart/form-data"><?=csrf()?>
  <div class="grid">
   <label>What kind of document is this?
    <select name="type" id="dt" required onchange="document.getElementById('dh').textContent=this.options[this.selectedIndex].dataset.hint||''">
     <option value="" data-hint="">Select document type</option>
     <?php foreach($types as $k=>$t)echo '<option value="'.h($k).'" data-hint="'.h($t['hint']).'">'.h($t['name']).'</option>';?>
    </select>
   </label>
   <label>Excel (.xlsx, .xls) or CSV file<input type="file" name="f" accept=".xlsx,.xlsm,.xls,.csv,.txt,.tsv,.html,.htm" required></label>
   <div><button class="btn">Upload and continue</button></div>
  </div>
  <p class="mu" id="dh"></p>
 </form>
</div>
<div class="box">
 <h3>Saved files</h3>
 <?php $fl=rows("SELECT * FROM uploads ORDER BY id DESC LIMIT 30");
 if(!$fl)echo '<p class="mu">No files yet.</p>';else{?>
 <table><tr><th>File</th><th>Document type</th><th>Uploaded</th><th></th></tr>
 <?php foreach($fl as $r)echo '<tr><td>'.h($r['filename']).'</td><td>'.h(doc_type($r['doc_type'])['name']).'</td><td>'.h($r['created']).'</td><td class="act"><a class="btn g sm" href="?p=report&u='.$r['id'].'">Open</a><form method="post" onsubmit="return confirm(\'Delete this file?\')">'.csrf().'<input type="hidden" name="act" value="del"><input type="hidden" name="id" value="'.$r['id'].'"><button class="lnk">Delete</button></form></td></tr>';?>
 </table><?php }?>
</div>
