<?php
require __DIR__.'/../_app/netflix.php';nf_guard();header('Content-Type: application/json; charset=utf-8');
if(!is_post()){http_response_code(405);echo json_encode(['ok'=>false]);exit;}
verify_csrf();$id=(int)($_POST['id']??0);$s=(float)($_POST['seconds']??0);$d=(float)($_POST['duration']??0);
if(!nf_movie($id)||!is_finite($s)||!is_finite($d)||$s<0||$d<=0||$s>$d+5||$d>999999){http_response_code(422);echo json_encode(['ok'=>false]);exit;}
run('INSERT INTO movie_progress(user_id,movie_id,seconds_watched,duration_seconds) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE seconds_watched=VALUES(seconds_watched),duration_seconds=VALUES(duration_seconds)',[uid(),$id,$s,$d]);
echo json_encode(['ok'=>true]);
