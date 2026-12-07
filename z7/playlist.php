<?php
require __DIR__.'/../_app/netflix.php';nf_guard();$id=(int)($_GET['id']??$_POST['id']??0);
$p=run('SELECT p.*,u.username owner FROM movie_playlists p JOIN users u ON u.id=p.user_id WHERE p.id=?',[$id])->fetch();
if(!$p||((int)$p['user_id']!==uid()&&!(int)$p['is_public'])){http_response_code(404);exit('Playlista nie istnieje lub jest prywatna.');}
$mine=(int)$p['user_id']===uid();$err='';
if(is_post()){
 verify_csrf();if(!$mine){http_response_code(403);exit('Można edytować tylko własną playlistę.');}
 $action=(string)($_POST['action']??'');
 if($action==='delete'){run('DELETE FROM movie_playlists WHERE id=? AND user_id=?',[$id,uid()]);nf_flash('Usunięto playlistę.');jump('z7/playlists.php');}
 if($action==='public'){run('UPDATE movie_playlists SET is_public=? WHERE id=? AND user_id=?',[(int)!$p['is_public'],$id,uid()]);nf_flash('Zmieniono widoczność playlisty.');jump('z7/playlist.php?id='.$id);}
 if($action==='remove'){run('DELETE FROM movie_playlist_items WHERE playlist_id=? AND movie_id=?',[$id,(int)($_POST['movie_id']??0)]);nf_flash('Usunięto film z playlisty.');jump('z7/playlist.php?id='.$id);}
 if($action==='add'){
  $movieId=(int)($_POST['movie_id']??0);
  if(!nf_movie($movieId))$err='Nie znaleziono filmu.';
  else{run('INSERT IGNORE INTO movie_playlist_items(playlist_id,movie_id) VALUES (?,?)',[$id,$movieId]);nf_flash('Dodano film do playlisty.');jump('z7/playlist.php?id='.$id);}
 }
}
$rows=run('SELECT m.*,u.username owner FROM movie_playlist_items i JOIN movies m ON m.id=i.movie_id JOIN users u ON u.id=m.user_id WHERE i.playlist_id=? ORDER BY i.added_at ASC,i.movie_id ASC',[$id])->fetchAll();
nf_head($p['name'],'playlists');
echo '<main class="nf-container">';nf_heading($p['name'],'Playlista: '.$p['owner'].' · '.count($rows).' filmów · '.((int)$p['is_public']?'publiczna':'prywatna'));
echo '<div class="nf-form-actions"><a class="nf-btn red" href="'.e(count($rows)?url('z7/play.php?playlist='.$id.'&id='.$rows[0]['id']):url('z7/select.php')).'">▶ Odtwórz playlistę</a><a class="nf-btn" href="'.e(url('z7/playlists.php')).'">← Wszystkie playlisty</a></div>';
if($mine){echo '<div class="nf-panel" style="margin-top:23px"><h3>Zarządzaj playlistą</h3>';if($err)echo '<p class="nf-notice err">'.e($err).'</p>';
 echo '<form method="post" class="nf-form-actions" style="align-items:end">'.csrf_field().'<input type="hidden" name="action" value="add"><label class="nf-field" style="flex:1">Dodaj film<select name="movie_id"><option value="">-- wybierz film --</option>';
 foreach(nf_movies() as $movie)echo '<option value="'.(int)$movie['id'].'">'.e($movie['title']).'</option>';
 echo '</select></label><button class="nf-btn red" style="margin-bottom:17px">＋ Dodaj</button></form>';
 echo '<div class="nf-form-actions"><form method="post">'.csrf_field().'<input type="hidden" name="action" value="public"><button class="nf-btn">'.((int)$p['is_public']?'Ustaw jako prywatną':'Udostępnij publicznie').'</button></form><form method="post" onsubmit="return confirm(\'Usunąć playlistę?\')">'.csrf_field().'<input type="hidden" name="action" value="delete"><button class="nf-btn">Usuń playlistę</button></form></div></div>';
}
echo '<h2 style="margin-top:25px">Filmy w playliście</h2><div class="nf-vertical-list">';
foreach($rows as $r){$mid=(int)$r['id'];echo '<div class="nf-list-item"><a href="'.e(url('z7/play.php?playlist='.$id.'&id='.$mid)).'">'.nf_art($r).'</a><div class="nf-list-info"><a href="'.e(url('z7/play.php?playlist='.$id.'&id='.$mid)).'"><strong>'.e($r['title']).'</strong></a><small>'.e($r['director']).' · '.e($r['genre']).'</small></div>';
 if($mine)echo '<form method="post">'.csrf_field().'<input type="hidden" name="action" value="remove"><input type="hidden" name="movie_id" value="'.$mid.'"><button class="nf-btn small">Usuń</button></form>';
 echo '</div>';}
if(!$rows)echo '<div class="nf-empty">Ta playlista jest pusta. Dodaj film z katalogu.</div>';
echo '</div></main>';nf_foot();
