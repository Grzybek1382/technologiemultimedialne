<?php
require __DIR__.'/../_app/netflix.php';nf_guard();
$id=(int)($_GET['id']??0);$movie=nf_movie($id);
if(!$movie||!$movie['poster_name']){http_response_code(404);exit;}
$path=dirname(__DIR__).'/storage/video_posters/'.$movie['poster_name'];
if(!is_file($path)){http_response_code(404);exit;}
$extension=strtolower(pathinfo($path,PATHINFO_EXTENSION));
$type=['jpg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp','gif'=>'image/gif'][$extension]??null;
if(!$type){http_response_code(404);exit;}
header('Content-Type: '.$type);header('X-Content-Type-Options: nosniff');
header('Content-Length: '.filesize($path));header('Cache-Control: public, max-age=3600');
readfile($path);
