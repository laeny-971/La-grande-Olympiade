<?php
header('Content-Type: application/json'); header('Cache-Control: no-store');
$room=preg_replace('/[^a-z0-9]/','',$_GET['salle']??''); if(strlen($room)<4||strlen($room)>12){http_response_code(400);exit('{}');}
$f=fopen(sys_get_temp_dir().'/oly_'.md5(__DIR__).'_'.$room.'.json','c+'); flock($f,LOCK_EX);
$d=json_decode(stream_get_contents($f),true)?:['key'=>null,'state'=>null,'at'=>0,'answers'=>[]];
$now=(int)(microtime(true)*1000);
if($_SERVER['REQUEST_METHOD']==='POST'){
  $raw=file_get_contents('php://input',false,null,0,5000); $in=json_decode($raw,true); $v=$in['data']??null; $ok=false;
  if(is_array($v)){
    if(($in['path']??'')==='live/state'){
      $k=(string)($in['key']??'');
      if($k!==''&&($d['key']===null||hash_equals($d['key'],$k))){$d['key']=$k;$d['state']=$v;$d['at']=$now;$ok=true;}
    } else {
      $id=preg_replace('/[^a-z0-9]/','',(string)($v['id']??''));
      if($id!==''&&(isset($d['answers'][$id])||count($d['answers'])<100)){
        $v['id']=$id;$v['n']=substr((string)($v['n']??''),0,40);$v['t']=$now;$d['answers'][$id]=$v;$ok=true;}
    }
  }
  if($ok){ftruncate($f,0);rewind($f);fwrite($f,json_encode($d));} else http_response_code(403);
}
echo json_encode(['now'=>$now,'state'=>$d['state'],'age'=>$now-$d['at'],'answers'=>array_values($d['answers'])]);
