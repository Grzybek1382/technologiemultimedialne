<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$sid=(int)($_REQUEST['song']??0);$song=run('SELECT * FROM songs WHERE id=?',[$sid])->fetch();if(!$song){http_response_code(404);exit('Nie znaleziono utworu.');}
$pls=run('SELECT * FROM playlists WHERE user_id=? ORDER BY id DESC',[uid()])->fetchAll();$err='';
if(is_post()){
 verify_csrf();$pid=(int)($_POST['playlist_id']??0);
 if(!run('SELECT id FROM playlists WHERE id=? AND user_id=?',[$pid,uid()])->fetch())$err='Wybierz swoją playlistę.';
 else{run('INSERT IGNORE INTO playlist_songs (playlist_id,song_id) VALUES (?,?)',[$pid,$sid]);flash('Dodano utwór '. $song['title'].' do playlisty.');jump('z6/playlist.php?id='.$pid);}
}
page_start('Dodaj utwór do playlisty','z6');echo '<h1>Dodaj do playlisty</h1><div class="m-box" style="margin-top:25px"><h3>'.e($song['title']).' – '.e($song['artist']).'</h3>';
if($err)echo '<div class="alert err">'.e($err).'</div>';
if(!$pls)echo '<p>Nie masz jeszcze playlisty. <a class="pill primary" href="'.e(url('z6/playlists.php')).'">Utwórz playlistę</a></p>';
else{echo '<form method="post">'.csrf_field().'<input type="hidden" name="song" value="'.$sid.'"><div class="m-field"><label>PLAYLISTA</label><select name="playlist_id" required><option value="">-- wybierz playlistę --</option>';foreach($pls as $pl)echo '<option value="'.e($pl['id']).'">'.e($pl['name']).'</option>';echo '</select></div><button class="pill primary">＋ Dodaj do playlisty</button> <a class="pill" href="'.e(url('z6/select.php')).'">Anuluj</a></form>';}
echo '</div>';page_end('z6');
