<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$id=(int)($_GET['id']??$_POST['id']??0);$pl=run('SELECT p.*,u.username FROM playlists p JOIN users u ON u.id=p.user_id WHERE p.id=?',[$id])->fetch();
if(!$pl||((int)$pl['user_id']!==uid()&&!(int)$pl['is_public'])){http_response_code(404);exit('Playlista jest prywatna lub nie istnieje.');}
$mine=(int)$pl['user_id']===uid();$err='';
if(is_post()){
 verify_csrf();if(!$mine){http_response_code(403);exit('Nie możesz edytować tej playlisty.');}
 $op=$_POST['op']??'';
 if($op==='delete'){run('DELETE FROM playlists WHERE id=? AND user_id=?',[$id,uid()]);flash('Usunięto playlistę.');jump('z6/playlists.php');}
 if($op==='public'){run('UPDATE playlists SET is_public=? WHERE id=? AND user_id=?',[(int)!$pl['is_public'],$id,uid()]);flash('Zmieniono widoczność playlisty.');jump('z6/playlist.php?id='.$id);}
 if($op==='remove'){run('DELETE FROM playlist_songs WHERE playlist_id=? AND song_id=?',[$id,(int)($_POST['song_id']??0)]);flash('Usunięto utwór z playlisty.');jump('z6/playlist.php?id='.$id);}
 if($op==='add'){
  $sid=(int)($_POST['song_id']??0);
  if(run('SELECT id FROM songs WHERE id=?',[$sid])->fetch()){
   run('INSERT IGNORE INTO playlist_songs (playlist_id,song_id) VALUES (?,?)',[$id,$sid]);flash('Dodano utwór do playlisty.');jump('z6/playlist.php?id='.$id);
  }$err='Nie znaleziono utworu.';
 }
}
$songs=run('SELECT s.*,u.username AS owner FROM playlist_songs ps JOIN songs s ON ps.song_id=s.id JOIN users u ON u.id=s.user_id WHERE ps.playlist_id=? ORDER BY ps.added_at ASC,s.id ASC',[$id])->fetchAll();
$all=song_query();page_start($pl['name'],'z6');
echo '<section class="m-hero">'.cover($pl['name']).'<div><div class="m-overline">PLAYLISTA · '.((int)$pl['is_public']?'PUBLICZNA':'PRYWATNA').'</div><h1 class="m-big">'.e($pl['name']).'</h1><p class="m-sub">'.e($pl['username']).' · '.count($songs).' utworów</p></div></section><div class="m-actions"><button class="pill primary" id="playAll">▶ Odtwórz wszystkie</button><a class="pill" href="'.e(url('z6/playlists.php')).'">← Playlisty</a></div>';
if($mine){echo '<div class="m-box" style="margin:12px 0 25px"><h3>Zarządzaj playlistą</h3>';if($err)echo '<p class="alert err">'.e($err).'</p>';
 echo '<form method="post" class="m-flex">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="op" value="add"><select name="song_id" required style="flex:1"><option value="">Wybierz utwór do dodania</option>';foreach($all as $s)echo '<option value="'.e($s['id']).'">'.e($s['title'].' – '.$s['artist']).'</option>';echo '</select><button class="pill primary">＋ Dodaj</button></form><div class="m-actions"><form method="post">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="op" value="public"><button class="pill">'.((int)$pl['is_public']?'Ustaw jako prywatną':'Udostępnij publicznie').'</button></form><form method="post" onsubmit="return confirm(\'Na pewno usunąć playlistę?\')">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="op" value="delete"><button class="pill">Usuń playlistę</button></form></div></div>';}
echo '<h3>Utwory</h3>';
if(!$songs)echo '<p class="m-sub">Ta playlista jest pusta.</p>';
foreach($songs as $s){echo '<div class="m-catalog-row">'.cover($s['title']).'<div class="track-info"><strong>'.e($s['title']).'</strong><small>'.e($s['artist']).' · '.e($s['genre']).' · '.e($s['owner']).'</small></div><div class="track-actions">'.play_button($s);
 if($mine)echo '<form method="post">'.csrf_field().'<input type="hidden" name="op" value="remove"><input type="hidden" name="id" value="'.$id.'"><input type="hidden" name="song_id" value="'.e($s['id']).'"><button class="pill small">Usuń z playlisty</button></form>';
 echo '</div></div>';}
page_end('z6');
