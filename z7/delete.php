<?php
require __DIR__.'/../_app/netflix.php';nf_guard();if(!is_post()){http_response_code(405);exit('POST required');}verify_csrf();
$id=(int)($_POST['id']??0);$m=nf_movie($id);
if(!$m){http_response_code(404);exit('Nie znaleziono filmu.');}
if((int)$m['user_id']!==uid()&&!admin()){http_response_code(403);exit('Brak uprawnień.');}
run('DELETE FROM movies WHERE id=?',[$id]);
@unlink(dirname(__DIR__).'/storage/video/'.$m['stored_name']);
if($m['poster_name'])@unlink(dirname(__DIR__).'/storage/video_posters/'.$m['poster_name']);
nf_flash('Usunięto film.');jump('z7/select.php');
