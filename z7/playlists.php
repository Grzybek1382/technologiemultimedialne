<?php
require __DIR__.'/../_app/netflix.php';nf_guard();$error='';
if(is_post()){
 verify_csrf();$name=trim((string)($_POST['name']??''));$public=!empty($_POST['is_public'])?1:0;
 if($name==='')$error='Podaj nazwę playlisty.';
 elseif(strlen($name)>150)$error='Nazwa jest za długa (maksymalnie 150 bajtów).';
 else{run('INSERT INTO movie_playlists(user_id,name,is_public) VALUES(?,?,?)',[uid(),$name,$public]);nf_flash('Utworzono playlistę.');jump('z7/playlists.php');}
}
$own=nf_playlists('p.user_id=?',[uid()]);$public=nf_playlists('p.is_public=1 AND p.user_id<>?',[uid()]);
$favs=run('SELECT m.*,u.username owner FROM movie_favorites f JOIN movies m ON m.id=f.movie_id JOIN users u ON u.id=m.user_id WHERE f.user_id=? ORDER BY f.created_at DESC LIMIT 60',[uid()])->fetchAll();
nf_head('Playlisty','playlists');
echo '<main class="nf-container">';nf_heading('Playlisty','Twoje zestawy filmów oraz publiczne playlisty innych użytkowników.');
echo '<form class="nf-form-panel" method="post" style="max-width:670px">'.csrf_field().'<h3>⊕ Nowa playlista</h3>';
if($error)echo '<p class="nf-notice err">'.e($error).'</p>';
echo '<div class="nf-form-actions" style="align-items:end"><label class="nf-field" style="min-width:200px;flex:1">Nazwa playlisty<input name="name" required placeholder="np. Ulubione filmy sci-fi"></label><label style="padding:0 7px 17px"><input type="checkbox" name="is_public" value="1"> Publiczna</label><button class="nf-btn red" style="margin-bottom:17px">＋ Utwórz</button></div></form>';
function nf_show_playlist_cards(array $list):void {
 echo '<div class="nf-playlist-grid">';
 foreach($list as $p){echo '<a class="nf-playlist-card" href="'.e(url('z7/playlist.php?id='.$p['id'])).'">'.nf_art(['title'=>$p['name'],'poster_name'=>null,'id'=>0]).'<div class="nf-details"><strong>'.e($p['name']).'</strong><small>'.e($p['owner']).' · '.(int)$p['cnt'].' filmów · '.((int)$p['is_public']?'publiczna':'prywatna').'</small><span class="nf-btn small" style="margin-top:8px">Otwórz</span></div></a>';}
 if(!$list)echo '<p class="nf-help">Brak playlist.</p>';
 echo '</div>';
}
echo '<h2 style="margin-top:30px">Twoje playlisty</h2>';nf_show_playlist_cards($own);
echo '<h2>Publiczne playlisty innych użytkowników</h2>';nf_show_playlist_cards($public);
echo '<h2>Moja lista – ulubione filmy</h2><div class="nf-grid">';
foreach($favs as $f)echo nf_movie_card($f);
if(!$favs)echo '<p class="nf-help">Nie dodałeś jeszcze żadnego filmu do Mojej listy.</p>';
echo '</div></main>';nf_foot();
