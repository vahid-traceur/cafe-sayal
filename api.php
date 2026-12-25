<?php
ini_set('display_errors','0');
header('Content-Type: application/json; charset=utf-8'); header('Cache-Control: no-store');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Strict','secure'=>!empty($_SERVER['HTTPS']),'path'=>'/']); session_start();
$file=__DIR__.'/db.php'; $guard="<?php exit; ?>\n";
function out($x,$code=200){http_response_code($code);echo json_encode($x,JSON_UNESCAPED_UNICODE);exit;}
$fp=fopen($file,'c+'); if(!$fp) out(['error'=>'not writable'],500);
$a=$_GET['a']??''; flock($fp,$a=='list'||$a=='me'?LOCK_SH:LOCK_EX);
$raw=stream_get_contents($fp); $db=$raw?json_decode(substr($raw,strlen($guard)),true):[];
if(!is_array($db)) out(['error'=>'db damaged'],500);
function save(){global $fp,$db,$guard;$t=$guard.json_encode($db,JSON_UNESCAPED_UNICODE);ftruncate($fp,0);rewind($fp);if(fwrite($fp,$t)!==strlen($t)) out(['error'=>'write failed'],500);fflush($fp);}
$cols=['players','games','meta']; $admin=!empty($_SESSION['admin']);
if($a=='list'){$c=$_GET['c']??'';if(!in_array($c,$cols))out([],400);$r=[];foreach($db[$c]??[] as $id=>$d)$r[]=['id'=>(string)$id,'data'=>$d];out($r);}
if($a=='me') out(['admin'=>$admin]);
if($_SERVER['REQUEST_METHOD']!='POST'||($_SERVER['HTTP_X_SAYAL']??'')!='1') out([],403);
$in=json_decode(file_get_contents('php://input'),true)?:[];
$check=function($p)use(&$db){return isset($db['pass'])?password_verify($p,$db['pass']):hash_equals('12344321',$p);};
if($a=='login'){
  if(($db['until']??0)>time()) out(['error'=>'wait'],429);
  if($check((string)($in['pw']??''))){$db['fails']=0;save();session_regenerate_id(true);$_SESSION['admin']=1;out(['ok'=>1]);}
  $db['fails']=($db['fails']??0)+1; if($db['fails']>=5){$db['until']=time()+600;$db['fails']=0;} save(); out(['error'=>'bad'],401);
}
if(!$admin) out([],401);
if($a=='pass'){$n=(string)($in['new']??'');if(!$check((string)($in['old']??''))||strlen($n)<8)out(['error'=>'bad'],400);$db['pass']=password_hash($n,PASSWORD_DEFAULT);save();out(['ok'=>1]);}
if($a=='set'||$a=='del'){
  $c=$in['c']??'';$id=(string)($in['id']??'');if(!in_array($c,$cols)||!preg_match('/^[a-z0-9]{1,40}$/i',$id))out([],400);
  if($a=='set')$db[$c][$id]=$in['data'];else unset($db[$c][$id]); save();out(['ok'=>1]);
}
if($a=='upload'){
  $f=$_FILES['f']??null;if(!$f||$f['error']||$f['size']>5e6)out([],400);
  $i=@getimagesize($f['tmp_name']);$ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$i['mime']??'']??null;if(!$ext)out([],400);
  if(!is_dir(__DIR__.'/uploads'))mkdir(__DIR__.'/uploads',0755);
  $n='uploads/'.bin2hex(random_bytes(12)).'.'.$ext;if(!move_uploaded_file($f['tmp_name'],__DIR__.'/'.$n))out([],500);out(['url'=>$n]);
}
out([],404);
