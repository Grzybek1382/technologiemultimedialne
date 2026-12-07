<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');$err='';
if(is_post()){
 verify_csrf();$name=trim((string)($_POST['name']??''));
 if($name===''||strlen($name)>150)$err='Podaj nazwę playlisty (maks. 150 znaków).';
 else{run('INSERT INTO playlists (user_id,name,is_public) VALUES (?,?,?)',[uid(),$name,isset($_POST['public'])?1:0]);flash('Utworzono playlistę: '.$name);jump('z6/playlists.php');}
}
$mine=playlist_rows('p.user_id=?',[uid()]);$other=playlist_rows('p.is_public=1 AND p.user_id<>?',[uid()]);$songs=song_query();
page_start('Twoje playlisty','z6');echo '<h1>Twoje playlisty <span class="m-sub">Twórz, edytuj i udostępniaj zestawy utworów.</span></h1>';
if($songs){echo '<div class="m-box" style="max-width:none;margin-top:28px;padding:14px"><strong style="font-size:12px">DODAJ UTWÓR DO PLAYLISTY</strong> <span class="m-sub">Wybierz utwór — otworzy się wybór playlisty.</span><div style="margin-top:13px;display:flex;gap:6px;flex-wrap:wrap">';foreach($songs as $s)echo '<a class="pill small" href="'.e(url('z6/add_to_playlist.php').'?song='.$s['id']).'">＋ '.e($s['title']).'</a>';echo '</div></div>';}
echo '<h3 style="margin:27px 0 10px">Nowa playlista</h3><div class="m-box" style="max-width:450px;padding:14px">';if($err)echo '<div class="alert err">'.e($err).'</div>';
echo '<form method="post" class="m-flex">'.csrf_field().'<div style="flex:1"><label>NAZWA PLAYLISTY</label><input name="name" required></div><label style="white-space:nowrap;margin-top:20px"><input type="checkbox" name="public"> Publiczna</label><button class="pill primary">＋ Utwórz</button></form></div>';
echo '<section class="m-section"><div class="m-flex"><h3>Moje playlisty</h3><span class="m-sub">'.count($mine).'</span></div><div class="m-cards">';foreach($mine as $pl)echo playlist_preview($pl);echo '</div></section>';
echo '<section class="m-section"><h3>Publiczne playlisty innych użytkowników</h3><div class="m-cards">';foreach($other as $pl)echo playlist_preview($pl);echo '</div></section>';page_end('z6');
