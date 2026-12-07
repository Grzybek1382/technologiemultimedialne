<?php
require __DIR__.'/../_app/music.php';must_login('z6/login.php');
$q=trim((string)($_GET['q']??''));$genre=trim((string)($_GET['genre']??''));$songs=song_query(['q'=>$q,'genre'=>$genre]);
page_start('Katalog utworów','z6');echo '<h1>Katalog utworów <span class="m-sub">Wyszukaj, filtruj i odtwarzaj utwory wszystkich użytkowników.</span></h1>';
echo '<form class="m-filter" method="get" style="margin:24px 0"><input name="q" placeholder="Tytuł, wykonawca lub fragment tekstu" value="'.e($q).'"><select name="genre"><option value="">Wszystkie gatunki</option>';foreach(genres() as $g)echo '<option value="'.e($g).'" '.($genre===$g?'selected':'').'>'.e($g).'</option>';echo '</select><button class="pill primary">⌕ Szukaj</button></form>';
if(!$songs)echo '<p class="m-sub">Brak utworów w katalogu. Wgraj pierwszy plik MP3.</p>';
foreach($songs as $s){echo '<div class="m-catalog-row">'.cover($s['title']).'<div class="track-info"><strong>'.e($s['title']).'</strong><small>'.e($s['artist']).' · '.e($s['genre']).' · '.e($s['owner']).' · '.e($s['created_at']).'</small>';
 if(trim((string)$s['lyrics'])!=='')echo '<details class="lyrics"><summary>▶ Tekst piosenki</summary><pre>'.e($s['lyrics']).'</pre></details>';
 echo '</div><div class="track-actions">'.play_button($s).'<a class="pill small" href="'.e(url('z6/add_to_playlist.php').'?song='.$s['id']).'">＋ Dodaj do playlisty</a>';
 if(admin()||(int)$s['user_id']===uid())echo '<form class="inline" method="post" action="'.e(url('z6/delete_song.php')).'" onsubmit="return confirm(\'Usunąć utwór?\')">'.csrf_field().'<input type="hidden" name="id" value="'.e($s['id']).'"><button class="play-circle" title="Usuń">♜</button></form>';
 echo '</div></div>';}
page_end('z6');
