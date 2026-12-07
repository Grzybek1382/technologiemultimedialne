<?php
require __DIR__.'/../_app/netflix.php';nf_guard();$id=(int)($_GET['id']??0);$m=nf_movie($id);
if(!$m){http_response_code(404);exit('Nie znaleziono filmu.');}
$mine=(int)$m['user_id']===uid();$pls=nf_playlists('p.user_id=?',[uid()]);
nf_head($m['title'],'select');
echo '<main class="nf-container">';nf_heading($m['title'],'Szczegóły filmu i informacje o twórcy');
echo '<div class="nf-two-col"><div><div class="nf-panel" style="padding:0;overflow:hidden">'.nf_art($m,'nf-cover').'</div><h2>'.e($m['title']).'</h2><div class="nf-watch-meta">Reżyser: '.e($m['director']).' · '.e($m['genre']).' · Dodał: '.e($m['owner']).' · Wyświetlenia: '.(int)$m['views'].'</div><p>'.nl2br(e($m['description']?:'Brak opisu.')).'</p><div class="nf-form-actions"><a class="nf-btn red" href="'.e(url('z7/play.php?id='.$id)).'">▶ Odtwórz</a><form method="post" action="'.e(url('z7/favorite.php')).'">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><button class="nf-btn">'.(nf_is_fav($id)?'✓ Usuń z Mojej listy':'＋ Dodaj do Mojej listy').'</button></form></div>';
if($mine)echo '<form method="post" action="'.e(url('z7/delete.php')).'" onsubmit="return confirm(\'Na pewno usunąć ten film?\')" style="margin-top:15px">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><button class="nf-btn">Usuń mój film</button></form>';
echo '</div><div class="nf-panel" style="height:fit-content"><h3>Dodaj do playlisty</h3><form method="post" action="'.e(url('z7/add_to_playlist.php')).'">'.csrf_field().'<input type="hidden" name="id" value="'.$id.'"><label class="nf-field">Wybierz playlistę<select name="playlist" required><option value="">-- wybierz --</option>';
foreach($pls as $p)echo '<option value="'.(int)$p['id'].'">'.e($p['name']).'</option>';
echo '</select></label><button class="nf-btn red">＋ Dodaj</button> <a class="nf-btn" href="'.e(url('z7/playlists.php')).'">Nowa playlista</a></form></div></div></main>';nf_foot();
