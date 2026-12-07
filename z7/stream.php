<?php
require __DIR__.'/../_app/netflix.php';
nf_guard();$id=(int)($_GET['id']??0);$movie=nf_movie($id);
if(!$movie){http_response_code(404);exit('Brak filmu.');}
$file=dirname(__DIR__).'/storage/video/'.$movie['stored_name'];
if(!is_file($file)){http_response_code(404);exit('Plik MP4 nie istnieje na serwerze.');}
$size=filesize($file);if(!$size){http_response_code(404);exit('Pusty plik.');}
$start=0;$end=$size-1;$status=200;
$range=(string)($_SERVER['HTTP_RANGE']??'');
if($range!==''){
 if(!preg_match('/^bytes=(\d*)-(\d*)$/D',$range,$m)||($m[1]===''&&$m[2]==='')){
  header('Content-Range: bytes */'.$size);http_response_code(416);exit;
 }
 if($m[1]===''){$suffix=(int)$m[2];if($suffix<1){header('Content-Range: bytes */'.$size);http_response_code(416);exit;} $start=max(0,$size-$suffix);}
 else{$start=(int)$m[1];if($m[2]!=='')$end=min($end,(int)$m[2]);}
 if($start>=$size||$start>$end){header('Content-Range: bytes */'.$size);http_response_code(416);exit;}
 $status=206;
}
http_response_code($status);
header('Content-Type: video/mp4');header('X-Content-Type-Options: nosniff');
header('Accept-Ranges: bytes');header('Content-Length: '.($end-$start+1));header('Content-Disposition: inline; filename="film.mp4"');
header('Cache-Control: private, max-age=3600');
if($status===206)header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
if($_SERVER['REQUEST_METHOD']==='HEAD')exit;
$fp=fopen($file,'rb');if(!$fp)exit;
if($start)fseek($fp,$start);
set_time_limit(0);session_write_close();
$remaining=$end-$start+1;
while($remaining>0&&!feof($fp)&&connection_status()===CONNECTION_NORMAL){
 $data=fread($fp,min(262144,$remaining));if($data===false||$data==='')break;
 $bytes=strlen($data);echo $data;$remaining-=$bytes;flush();
}
fclose($fp);
