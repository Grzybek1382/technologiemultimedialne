<?php
require __DIR__.'/../_app/netflix.php';nf_guard();if(!is_post()){http_response_code(405);exit('POST required');}verify_csrf();
$id=(int)($_POST['id']??0);$pid=(int)($_POST['playlist']??0);
$pl=run('SELECT id FROM movie_playlists WHERE id=? AND user_id=?',[$pid,uid()])->fetch();
if(!$pl||!nf_movie($id)){nf_flash('Nie udało się znaleźć filmu lub Twojej playlisty.','err');jump('z7/playlists.php');}
run('INSERT IGNORE INTO movie_playlist_items(playlist_id,movie_id) VALUES (?,?)',[$pid,$id]);nf_flash('Film został dodany do playlisty.');jump('z7/playlist.php?id='.$pid);
