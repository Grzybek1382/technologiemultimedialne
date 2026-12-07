<?php
require __DIR__.'/../_app/netflix.php';nf_guard();if(!is_post()){http_response_code(405);exit('POST required');}verify_csrf();
$id=(int)($_POST['id']??0);
if(!nf_movie($id)){http_response_code(404);exit('Nie znaleziono filmu.');}
if(nf_is_fav($id)){run('DELETE FROM movie_favorites WHERE user_id=? AND movie_id=?',[uid(),$id]);nf_flash('Usunięto film z Mojej listy.');}
else{run('INSERT IGNORE INTO movie_favorites(user_id,movie_id) VALUES(?,?)',[uid(),$id]);nf_flash('Dodano film do Mojej listy.');}
header('Location: '.nf_referer());exit;
