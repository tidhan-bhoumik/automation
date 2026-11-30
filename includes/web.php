<?php
// Helpers used by the web pages only.
function flash($m,$err=false){$_SESSION['f']=[$m,$err];}
function go($p){header('Location: ?p='.$p);exit;}
function csrf(){if(empty($_SESSION['c']))$_SESSION['c']=bin2hex(random_bytes(16));return '<input type="hidden" name="c" value="'.$_SESSION['c'].'">';}
