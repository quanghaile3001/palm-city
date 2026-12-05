<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function fail(int $code,string $message) {http_response_code($code);echo json_encode(['ok'=>false,'error'=>$message]);exit;}
if ($_SERVER['REQUEST_METHOD']!=='POST') fail(405,'POST required');
$private=dirname(__DIR__,2).'/palm-inventory-private';
$key=trim((string)@file_get_contents($private.'/sync-key'));
if(strlen($key)<40)fail(503,'Sync not configured');
$body=file_get_contents('php://input');
if(strlen($body)>500000)fail(413,'Payload too large');
$sig=$_SERVER['HTTP_X_PALM_SIGNATURE']??'';
if(!hash_equals(hash_hmac('sha256',$body,$key),$sig))fail(403,'Invalid signature');
$j=json_decode($body,true);
if(!is_array($j)||($j['schema']??0)!==1||abs(time()*1000-($j['sentAt']??0))>300000)fail(400,'Invalid payload or timestamp');
$d=$j['data']??null;$base=json_decode((string)file_get_contents($private.'/baseline.json'),true);
if(!is_array($d)||count($d['units']??[])!==379||count($d['cols']??[])!==10||count($d['shopItems']??[])!==43)fail(400,'Invalid snapshot dimensions');
$expected=array_column($base['units'],null,3);$seen=[];$available=[];
foreach($d['units'] as $u){
 if(!is_array($u)||count($u)!==9||!isset($expected[$u[3]??''])||isset($seen[$u[3]])||!in_array($u[4],['a','b','s','l'],true))fail(400,'Invalid or duplicate unit');
 $original=$expected[$u[3]];
 foreach([0,1,2,3,5,6] as $i)if((string)$u[$i] !== (string)$original[$i])fail(400,'Unit geometry changed');
 if(!is_string($u[7])||strlen($u[7])>160||!is_bool($u[8]))fail(400,'Invalid label');
 $seen[$u[3]]=$u[4];if($u[4]==='a')$available[$u[3]]=true;
}
$shopBase=array_column($base['shopItems'],null,'id');$shopSeen=[];
foreach($d['shopItems'] as $x){$id=$x['id']??'';if(!isset($shopBase[$id])||isset($shopSeen[$id])||$x['status']!==$seen[$id])fail(400,'Invalid shoplot');foreach(['group','col','row','span','floor']as $k)if($x[$k]!==$shopBase[$id][$k])fail(400,'Shoplot geometry changed');if(!is_bool($x['hide'])||!is_string($x['label'])||strlen($x['label'])>160)fail(400,'Invalid shoplot label');$shopSeen[$id]=true;}
if(!is_array($d['rows']??null))fail(400,'Invalid details');
foreach($d['rows'] as $id=>$row){if(!isset($available[$id])||!is_array($row)||count($row)!==10)fail(400,'Details must belong to available units');foreach($row as $v)if(!is_string($v)||strlen($v)>1500)fail(400,'Invalid detail field');if(strpos($id,'T4-03-')===0||strpos($id,'T4-3A-')===0||strpos($id,'T3-03-')===0)foreach([7,8,9]as $i)if($row[$i]!=='')fail(400,'Shoplots have no foreign prices');}
foreach($d['cols']as $v)if(!is_string($v)||strlen($v)>150)fail(400,'Invalid column');
$fh=fopen($private.'/sync.lock','c');if(!$fh||!flock($fh,LOCK_EX))fail(503,'Busy');
$current=json_decode((string)@file_get_contents($private.'/state.json'),true);
if(($current['sourceTime']??0)>=$j['sentAt']){flock($fh,LOCK_UN);fclose($fh);echo json_encode(['ok'=>true,'unchanged'=>true]);exit;}
$state=['ok'=>true,'units'=>$d['units'],'shopItems'=>$d['shopItems'],'rows'=>$d['rows'],'cols'=>$d['cols'],'bands'=>$base['bands'],'at'=>gmdate('c'),'sourceTime'=>$j['sentAt'],'version'=>hash('sha256',json_encode($d))];
$tmp=tempnam($private,'state-');if(file_put_contents($tmp,json_encode($state,JSON_UNESCAPED_UNICODE),LOCK_EX)===false||!rename($tmp,$private.'/state.json'))fail(500,'Unable to save');
flock($fh,LOCK_UN);fclose($fh);echo json_encode(['ok'=>true,'version'=>$state['version']]);
