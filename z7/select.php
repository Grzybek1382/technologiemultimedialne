<?php
require __DIR__.'/../_app/netflix.php';nf_guard();
$q=trim((string)($_GET['q']??''));$genre=(string)($_GET['genre']??'');$order=(string)($_GET['order']??'recent');
if(strlen($q)>180)$q=substr($q,0,180);
$movies=nf_movies($q,$genre,$order);
nf_head('Katalog filmów','select');
echo '<main class="nf-container">';nf_heading('Katalog filmów','Wszystkie filmy dostępne w portalu · '.count($movies).' wyników');
echo '<form method="get" class="nf-filter"><input name="q" placeholder="Tytuł, reżyser lub fragment opisu" value="'.e($q).'" aria-label="Szukaj filmów"><select name="genre"><option value="">Wszystkie gatunki</option>';
foreach(nf_genres() as $g)echo '<option value="'.e($g).'" '.($genre===$g?'selected':'').'>'.e(ucfirst($g)).'</option>';
echo '</select><select name="order"><option value="recent" '.($order==='recent'?'selected':'').'>Najnowsze</option><option value="popular" '.($order==='popular'?'selected':'').'>Najpopularniejsze</option><option value="oldest" '.($order==='oldest'?'selected':'').'>Najstarsze</option></select><button class="nf-btn red">Szukaj</button></form>';
if(!$movies)echo '<div class="nf-empty">Nie znaleziono filmów. <a href="'.e(url('z7/upload.php')).'">Dodaj film MP4</a>.</div>';
else{echo '<div class="nf-grid">';foreach($movies as $movie)echo nf_movie_card($movie);echo '</div>';}
echo '</main>';nf_foot();
