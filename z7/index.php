<?php
require __DIR__.'/../_app/netflix.php';nf_guard();
$popular=nf_movies('','','popular',10);$latest=nf_movies('','','recent',24);
$mine=run('SELECT m.*,u.username owner FROM movies m JOIN users u ON m.user_id=u.id WHERE m.user_id=? ORDER BY m.id DESC LIMIT 24',[uid()])->fetchAll();
$favs=run('SELECT m.*,u.username owner FROM movie_favorites f JOIN movies m ON m.id=f.movie_id JOIN users u ON u.id=m.user_id WHERE f.user_id=? ORDER BY f.created_at DESC LIMIT 24',[uid()])->fetchAll();
$hero=$popular[0]??($latest[0]??null);
nf_head('Strona główna','index');
if($hero){echo '<section class="nf-hero">';
 if(!empty($hero['poster_name']))echo '<img class="nf-hero-image" src="'.e(url('z7/poster.php?id='.$hero['id'])).'" alt="">';
 echo '<div class="nf-hero-overlay"></div><div class="nf-hero-content"><div class="nf-hero-tag">▣ FILM DNIA · MYNETFLIX</div><h1>'.e($hero['title']).'</h1><div class="nf-meta"><b class="green">Popularny film</b><span>'.e(date('Y',strtotime($hero['created_at']))).'</span><span class="nf-pill">16+</span><span>'.e($hero['genre']).'</span><span class="nf-pill">HD</span></div><p>'.e($hero['description']?:$hero['director'].' · '.$hero['genre']).'</p><div class="nf-form-actions"><a class="nf-btn white" href="'.e(url('z7/play.php?id='.$hero['id'])).'">▶ Odtwórz</a><a class="nf-btn" href="'.e(url('z7/movie.php?id='.$hero['id'])).'">ⓘ Więcej informacji</a><a class="nf-btn" href="'.e(url('z7/play.php?id='.$hero['id'])).'">☷ Otwórz kolejkę ('.count($latest).')</a></div><div class="nf-form-actions"><form method="post" action="'.e(url('z7/favorite.php')).'">'.csrf_field().'<input type="hidden" name="id" value="'.(int)$hero['id'].'"><button type="submit" class="nf-chip">'.(nf_is_fav((int)$hero['id'])?'✓ Usuń z Mojej listy':'＋ Dodaj do Mojej listy').'</button></form></div></div></section>';
}else echo '<main class="nf-container"><div class="nf-empty"><h1>myNetflix</h1><p>Katalog jest na razie pusty. Wgraj pierwszy własny film MP4, aby pojawił się tu baner, ranking i rekomendacje.</p><a class="nf-btn red" href="'.e(url('z7/upload.php')).'">Wgraj pierwszy film</a></div></main>';
function nf_home_row(string $title,array $rows,string $id,bool $rank=false):void {
 echo '<section class="nf-row-section"><div style="display:flex;align-items:center;justify-content:space-between;gap:10px"><h2>'.e($title).' <small>'.($rank?'Najpopularniejsze tytuły':'').'</small></h2><div><button aria-label="W lewo" class="nf-chip" data-nf-scroll="'.e($id).'" data-direction="-1">‹</button> <button aria-label="W prawo" class="nf-chip" data-nf-scroll="'.e($id).'" data-direction="1">›</button></div></div><div class="nf-scroll" id="'.e($id).'">';
 foreach($rows as $i=>$movie)echo nf_movie_card($movie,$rank?$i+1:0);
 if(!$rows)echo '<div class="nf-empty">Brak filmów do wyświetlenia.</div>';
 echo '</div></section>';
}
nf_home_row('Top 10 dzisiaj',$popular,'top10',true);
nf_home_row('Polecane dla Ciebie',$latest,'recommendations');
nf_home_row('Twoje filmy',$mine,'mine');
if($favs)nf_home_row('Moja lista',$favs,'favorites');
nf_foot();
