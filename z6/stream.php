<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$s=run('SELECT * FROM songs WHERE id=?',[(int)($_GET['id']??0)])->fetch();if(!$s){http_response_code(404);exit('Brak utworu.');}
$path=dirname(__DIR__).'/storage/music/'.(int)$s['user_id'].'/'.basename($s['stored_name']);
if(!is_file($path)){http_response_code(404);exit('Brak pliku MP3.');}
$size=filesize($path);$start=0;$end=$size-1;header('Content-Type: audio/mpeg');header('Accept-Ranges: bytes');header('X-Content-Type-Options: nosniff');
if(isset($_SERVER['HTTP_RANGE'])&&preg_match('/bytes=(\d*)-(\d*)/',$_SERVER['HTTP_RANGE'],$m)){
 if($m[1]===''&&$m[2]!==''){$last=min((int)$m[2],$size);$start=max(0,$size-$last);}else{$start=(int)$m[1];$end=($m[2]??'')===''?$end:min($end,(int)$m[2]);}
 if($start>$end||$start>=$size){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
 http_response_code(206);header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
}
header('Content-Length: '.($end-$start+1));$fp=fopen($path,'rb');fseek($fp,$start);$remaining=$end-$start+1;while(!feof($fp)&&$remaining>0&&!connection_aborted()){$chunk=fread($fp,min(65536,$remaining));echo $chunk;$remaining-=strlen($chunk);flush();}fclose($fp);
