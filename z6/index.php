<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$filters=['q'=>trim((string)($_GET['q']??'')),'genre'=>trim((string)($_GET['genre']??'')),'owner'=>trim((string)($_GET['owner']??''))];
$songs=song_query($filters);$pub=playlist_rows('p.is_public=1');
page_start('MySpotify – Strona główna','z6');
echo '<section class="m-hero">'.cover(user()['username']).'<div><div class="m-overline">MYSPOTIFY · Z6</div><h1 class="m-big">Witaj, '.e(user()['username']).'</h1><p class="m-sub">Twoja muzyka, playlisty i odtwarzanie w jednym miejscu.</p></div></section>';
echo '<div class="m-actions"><a class="pill primary" href="'.e(url('z6/upload.php')).'">☁ Wgraj utwór</a><a class="pill" href="'.e(url('z6/playlists.php')).'">☷ Playlisty</a><button type="button" class="pill" id="playAll">▶ Odtwórz wszystkie</button></div>';
echo '<section class="m-section"><div class="m-flex"><h3>Katalog utworów</h3><span class="m-sub">Znaleziono: '.count($songs).'</span></div>';
echo '<form class="m-filter" method="get"><input name="q" placeholder="Tytuł, wykonawca lub tekst" value="'.e($filters['q']).'"><select name="genre"><option value="">Wszystkie gatunki</option>';foreach(genres() as $g)echo '<option '.($filters['genre']===$g?'selected':'').' value="'.e($g).'">'.e($g).'</option>';echo '</select><input name="owner" placeholder="Właściciel" value="'.e($filters['owner']).'"><button class="pill primary">Filtruj</button></form>';
if(!$songs)echo '<div class="m-box"><p>Nie ma jeszcze utworów spełniających kryteria.</p><a class="pill primary" href="'.e(url('z6/upload.php')).'">Dodaj pierwszy utwór MP3</a></div>';
echo '<div class="m-cards">';foreach($songs as $s){echo '<div class="m-card">'.cover($s['title']).'<div class="m-card-title">'.e($s['title']).'</div><div class="m-card-sub">'.e($s['artist']).' · '.e($s['genre']).'<br>Dodał: '.e($s['owner']).'</div><div class="m-card-actions">'.play_button($s).'<a class="pill small" href="'.e(url('z6/add_to_playlist.php').'?song='.$s['id']).'">＋ Dodaj do playlisty</a></div></div>';}echo '</div></section>';
echo '<section class="m-section"><div class="m-flex"><h3>Publiczne playlisty</h3><a class="m-sub" href="'.e(url('z6/playlists.php')).'">Zobacz wszystkie →</a></div><div class="m-cards">';foreach(array_slice($pub,0,8) as $p)echo playlist_preview($p);echo '</div></section>';page_end('z6');
